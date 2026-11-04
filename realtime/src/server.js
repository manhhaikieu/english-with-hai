import crypto from 'node:crypto';
import http from 'node:http';
import express from 'express';
import {createClient} from 'redis';
import {Server} from 'socket.io';
import {hintForWord, normalizeGuess, pronunciationForRound, publicRound, ratingWindow, ROUND_DURATION_MS, scoreAnswer} from './game.js';
import {createMemoryStore} from './memory-store.js';

const port = Number(process.env.PORT || 3001);
const redisUrl = process.env.REDIS_URL || 'redis://redis:6379';
const yiiBaseUrl = (process.env.YII_INTERNAL_BASE_URL || 'http://frontend').replace(/\/$/, '');
const prepareUrl = process.env.YII_PREPARE_URL || `${yiiBaseUrl}/index.php?r=vocab-battle/internal-prepare`;
const finalizeUrl = process.env.YII_FINALIZE_URL || `${yiiBaseUrl}/index.php?r=vocab-battle/internal-finalize`;
const internalSecret = String(process.env.VOCAB_BATTLE_INTERNAL_SECRET || '').trim();
const configuredOrigin = process.env.VOCAB_BATTLE_ALLOWED_ORIGIN;
const allowedOrigin = !configuredOrigin || configuredOrigin === '*' || configuredOrigin === 'true' ? true : configuredOrigin;

if (internalSecret.length < 16) {
  throw new Error('VOCAB_BATTLE_INTERNAL_SECRET must contain at least 16 characters.');
}

const app = express();
const server = http.createServer(app);
const io = new Server(server, {
  cors: {origin: allowedOrigin, credentials: true},
  transports: ['websocket']
});
const redis = redisUrl === 'memory://' ? createMemoryStore() : createClient({url: redisUrl});
const userSockets = new Map();
const roundTimers = new Map();
const disconnectTimers = new Map();

redis.on('error', (error) => console.error(JSON.stringify({event: 'redis_error', message: error.message})));

app.get('/health/live', (_request, response) => response.json({status: 'ok'}));
app.get('/health/ready', async (_request, response) => {
  try {
    await redis.ping();
    response.json({status: 'ready'});
  } catch (error) {
    response.status(503).json({status: 'unavailable'});
  }
});

function base64UrlDecode(value) {
  return Buffer.from(value.replace(/-/g, '+').replace(/_/g, '/'), 'base64');
}

function verifyToken(token) {
  const parts = String(token || '').split('.');
  if (parts.length !== 2) throw new Error('Invalid battle token.');
  const expected = crypto.createHmac('sha256', internalSecret).update(parts[0]).digest();
  const signature = base64UrlDecode(parts[1]);
  if (signature.length !== expected.length || !crypto.timingSafeEqual(signature, expected)) {
    throw new Error('Invalid battle token signature.');
  }
  const payload = JSON.parse(base64UrlDecode(parts[0]).toString('utf8'));
  if (!payload.userId || Number(payload.exp) < Math.floor(Date.now() / 1000)) {
    throw new Error('Battle token has expired.');
  }
  return payload;
}

io.use((socket, next) => {
  try {
    socket.data.player = verifyToken(socket.handshake.auth?.token);
    next();
  } catch (error) {
    next(error);
  }
});

io.on('connection', async (socket) => {
  const player = socket.data.player;
  const userId = Number(player.userId);
  userSockets.set(userId, socket.id);
  socket.join(`user:${userId}`);
  clearDisconnectTimer(userId);
  notifyPresence(player, 'online');
  for (const friendUserId of (player.friendIds || []).map(Number)) {
    if (userSockets.has(friendUserId)) {
      socket.emit('friend:presence', {userId:friendUserId,status:await redis.get(`battle:user-match:${friendUserId}`) ? 'in-match' : 'online'});
    }
  }
  await restoreMatch(socket, userId);

  socket.on('queue:join', async (payload = {}) => {
    try {
      const level = validLevel(payload.level);
      if (await redis.get(`battle:user-match:${userId}`)) throw new Error('You are already in another match.');
      await leaveQueues(userId);
      const joinedAt = Date.now();
      await redis.multi()
        .zAdd(`battle:queue:${level}`, {score: joinedAt, value: String(userId)})
        .set(`battle:queue-player:${userId}`, JSON.stringify({...player, level, joinedAt}), {EX: 300})
        .exec();
      socket.emit('queue:status', {message: 'Finding a suitable opponent…'});
      await tryMatch(level, userId);
      scheduleMatchmaking(level, userId);
    } catch (error) {
      battleError(socket, error);
    }
  });

  socket.on('queue:leave', () => leaveQueues(userId));

  socket.on('room:create', async (payload = {}) => {
    try {
      const level = validLevel(payload.level);
      if (await redis.get(`battle:user-match:${userId}`)) throw new Error('You are already in another match.');
      const code = await uniqueRoomCode();
      await redis.set(`battle:room:${code}`, JSON.stringify({creatorId: userId, level, createdAt: Date.now()}), {EX: 600});
      socket.emit('room:created', {code, level, expiresIn: 600});
    } catch (error) {
      battleError(socket, error);
    }
  });

  socket.on('room:join', async (payload = {}) => {
    try {
      const code = String(payload.code || '').trim().toUpperCase();
      if (!/^[A-Z0-9]{6}$/.test(code)) throw new Error('Invalid room code.');
      const raw = await redis.get(`battle:room:${code}`);
      if (!raw) throw new Error('The room does not exist or has expired.');
      const room = JSON.parse(raw);
      if (Number(room.creatorId) === userId) throw new Error('You already own this room.');
      if (!userSockets.has(Number(room.creatorId))) throw new Error('The room owner is currently offline.');
      await redis.del(`battle:room:${code}`);
      await createMatch([Number(room.creatorId), userId], room.level, 'private');
    } catch (error) {
      battleError(socket, error);
    }
  });

  socket.on('battle:invite', async (payload = {}) => {
    try {
      const targetUserId = Number(payload.friendUserId);
      const level = validLevel(payload.level);
      if (!(player.directOpponentIds || player.friendIds || []).map(Number).includes(targetUserId)) throw new Error('You can only challenge friends or recent opponents.');
      if (!userSockets.has(targetUserId)) throw new Error('This friend is currently offline.');
      if (await redis.get(`battle:user-match:${targetUserId}`)) throw new Error('This friend is already in another match.');
      const inviteId = crypto.randomUUID();
      await redis.set(`battle:invite:${inviteId}`, JSON.stringify({fromUserId:userId,toUserId:targetUserId,level}), {EX:60});
      io.to(`user:${targetUserId}`).emit('battle:invite', {inviteId, level, from:{userId,username:player.username,rating:player.rating}});
      socket.emit('battle:invite:sent', {friendUserId:targetUserId});
    } catch (error) { battleError(socket, error); }
  });

  socket.on('battle:invite:accept', async (payload = {}) => {
    try {
      const key = `battle:invite:${String(payload.inviteId || '')}`;
      const raw = await redis.get(key);
      if (!raw) throw new Error('The challenge invitation has expired.');
      const invite = JSON.parse(raw);
      if (Number(invite.toUserId) !== userId || !userSockets.has(Number(invite.fromUserId))) throw new Error('Unable to accept this challenge invitation.');
      await redis.del(key);
      await createMatch([Number(invite.fromUserId), userId], invite.level, 'friend');
    } catch (error) { battleError(socket, error); }
  });

  socket.on('answer:submit', async (payload = {}) => {
    try {
      const activeMatchId = await redis.get(`battle:user-match:${userId}`);
      if (!activeMatchId || activeMatchId !== String(payload.matchId || '')) throw new Error('The match is no longer active.');
      const state = await loadState(activeMatchId);
      if (!state || state.status !== 'active') throw new Error('The match is no longer active.');
      const round = state.rounds[state.currentRoundIndex];
      if (!round || Number(payload.roundNumber) !== Number(round.roundNumber)) throw new Error('This question has expired.');
      state.answers[round.roundNumber] ||= {};
      state.answers[round.roundNumber][userId] ||= {userId, selectedWordId:null, responseMs:ROUND_DURATION_MS, correct:false, score:0, wrongCount:0, guesses:[]};
      const answer = state.answers[round.roundNumber][userId];
      if (answer.correct || state.roundWinners?.[round.roundNumber]) return;
      const guess = String(payload.guess || '').trim().slice(0, 60);
      if (!guess) throw new Error('Enter a word to guess.');
      const responseMs = Math.max(0, Math.min(ROUND_DURATION_MS, Date.now() - state.roundStartedAt));
      const correct = normalizeGuess(guess) === normalizeGuess(round.word);
      answer.guesses.push(guess);
      if (correct) {
        answer.selectedWordId = Number(round.wordId); answer.responseMs = responseMs; answer.correct = true; answer.score = scoreAnswer(true);
        state.roundWinners ||= {}; state.roundWinners[round.roundNumber] = userId;
      } else { answer.wrongCount += 1; }
      await saveState(state);
      io.to(`match:${state.matchId}`).emit('round:guess', {roundNumber:round.roundNumber,userId,guess,correct});
      if (correct) await finishRound(state.matchId);
    } catch (error) {
      battleError(socket, error);
    }
  });

  socket.on('match:forfeit', async (_payload = {}, acknowledge = () => {}) => {
    try {
      const activeMatchId = await redis.get(`battle:user-match:${userId}`);
      if (!activeMatchId) throw new Error('The match is no longer active.');
      await forfeitMatch(activeMatchId, userId);
      acknowledge({ok: true});
    } catch (error) {
      acknowledge({ok: false, message: error.message || 'Unable to leave the match.'});
      battleError(socket, error);
    }
  });

  socket.on('disconnect', async () => {
    if (userSockets.get(userId) === socket.id) userSockets.delete(userId);
    await leaveQueues(userId);
    notifyPresence(player, 'offline');
    const matchId = await redis.get(`battle:user-match:${userId}`);
    if (!matchId) return;
    io.to(`match:${matchId}`).emit('player:disconnected', {userId, graceSeconds: 20});
    const timerId = setTimeout(async () => {
      disconnectTimers.delete(userId);
      if (!userSockets.has(userId)) await forfeitMatch(matchId, userId);
    }, 20_000);
    disconnectTimers.set(userId, timerId);
  });
});

async function tryMatch(level, joiningUserId) {
  const entries = await redis.zRangeWithScores(`battle:queue:${level}`, 0, -1);
  const joiningRaw = await redis.get(`battle:queue-player:${joiningUserId}`);
  if (!joiningRaw) return;
  const joining = JSON.parse(joiningRaw);
  for (const entry of entries) {
    const candidateId = Number(entry.value);
    if (candidateId === joiningUserId || !userSockets.has(candidateId)) continue;
    const candidateRaw = await redis.get(`battle:queue-player:${candidateId}`);
    if (!candidateRaw) continue;
    const candidate = JSON.parse(candidateRaw);
    const tolerance = Math.max(ratingWindow(Date.now() - joining.joinedAt), ratingWindow(Date.now() - candidate.joinedAt));
    if (Math.abs(Number(joining.rating) - Number(candidate.rating)) > tolerance) continue;
    await redis.multi()
      .zRem(`battle:queue:${level}`, [String(joiningUserId), String(candidateId)])
      .del(`battle:queue-player:${joiningUserId}`)
      .del(`battle:queue-player:${candidateId}`)
      .exec();
    await createMatch([candidateId, joiningUserId], level, 'random');
    return;
  }
}

function scheduleMatchmaking(level, userId) {
  setTimeout(async () => {
    if (!(await redis.get(`battle:queue-player:${userId}`))) return;
    await tryMatch(level, userId);
    scheduleMatchmaking(level, userId);
  }, 10_000);
}

async function createMatch(userIds, level, mode) {
  const response = await callYii(prepareUrl, {userIds, level, mode});
  const prepared = response.data;
  const state = {
    ...prepared,
    status: 'active',
    currentRoundIndex: -1,
    roundStartedAt: 0,
    answers: {},
    roundWinners: {},
    submittedAnswers: []
  };
  await saveState(state);
  for (const player of prepared.players) {
    await redis.set(`battle:user-match:${player.userId}`, prepared.matchId, {EX: 3600});
    const playerSocket = userSockets.get(Number(player.userId));
    if (playerSocket) io.sockets.sockets.get(playerSocket)?.join(`match:${prepared.matchId}`);
    notifyPresence({...player, friendIds: io.sockets.sockets.get(playerSocket)?.data.player.friendIds || []}, 'in-match');
  }
  io.to(`match:${prepared.matchId}`).emit('match:found', {
    matchId: prepared.matchId,
    level: prepared.level,
    mode: prepared.mode,
    rated: prepared.rated,
    players: prepared.players
  });
  setTimeout(() => startRound(prepared.matchId), 900);
}

async function startRound(matchId) {
  const state = await loadState(matchId);
  if (!state || state.status !== 'active') return;
  state.currentRoundIndex += 1;
  const round = state.rounds[state.currentRoundIndex];
  if (!round) return completeMatch(matchId);
  state.roundStartedAt = Date.now();
  state.answers[round.roundNumber] ||= {};
  await saveState(state);
  io.to(`match:${matchId}`).emit('round:started', publicRound(matchId, round, state.roundStartedAt));
  clearRoundTimer(matchId);
  const timers = [1, 2, 3].map((hintNumber) => setTimeout(() => {
    const hintPayload = {roundNumber:round.roundNumber,hints:hintForWord(round.word,hintNumber),hintNumber};
    if (hintNumber === 3) hintPayload.pronunciation = pronunciationForRound(round);
    io.to(`match:${matchId}`).emit('round:hint', hintPayload);
  }, hintNumber * 5000));
  timers.push(setTimeout(() => finishRound(matchId), ROUND_DURATION_MS + 50));
  roundTimers.set(matchId, timers);
}

async function finishRound(matchId) {
  clearRoundTimer(matchId);
  const state = await loadState(matchId);
  if (!state || state.status !== 'active') return;
  const round = state.rounds[state.currentRoundIndex];
  if (!round) return;
  state.answers[round.roundNumber] ||= {};
  for (const player of state.players) {
    if (!state.answers[round.roundNumber][player.userId]) {
      state.answers[round.roundNumber][player.userId] = {
        userId: player.userId,
        selectedWordId: null,
        responseMs: ROUND_DURATION_MS,
        correct: false,
        score: 0,
        wrongCount: 0,
        guesses: []
      };
    }
  }
  for (const answer of Object.values(state.answers[round.roundNumber])) {
    if (!state.submittedAnswers.some((item) => item.userId === answer.userId && item.roundNumber === round.roundNumber)) {
      state.submittedAnswers.push({...answer, roundNumber: round.roundNumber});
    }
  }
  await saveState(state);
  io.to(`match:${matchId}`).emit('round:result', {
    matchId,
    roundNumber: round.roundNumber,
    correctWord: round.word,
    winnerUserId: state.roundWinners[round.roundNumber] || null,
    answers: state.answers[round.roundNumber],
    scores: Object.fromEntries(state.players.map((player) => [player.userId, Object.values(state.roundWinners).filter((id) => Number(id) === Number(player.userId)).length]))
  });
  if (state.currentRoundIndex >= state.rounds.length - 1) {
    setTimeout(() => completeMatch(matchId), 1400);
  } else {
    setTimeout(() => startRound(matchId), 1400);
  }
}

async function completeMatch(matchId, forfeitUserId = null, cancelled = false) {
  clearRoundTimer(matchId);
  const state = await loadState(matchId);
  if (!state || state.status !== 'active') return;
  state.status = 'finalizing';
  await saveState(state);
  try {
    const response = await callYiiWithRetry(finalizeUrl, {
      matchId,
      answers: state.submittedAnswers,
      forfeitUserId,
      cancelled
    });
    io.to(`match:${matchId}`).emit('match:completed', response.data);
    await cleanupMatch(state);
  } catch (error) {
    state.status = 'active';
    await saveState(state);
    io.to(`match:${matchId}`).emit('battle:error', {message: 'Unable to save the match result. The system will retry.'});
    setTimeout(() => completeMatch(matchId, forfeitUserId, cancelled), 5000);
  }
}

async function forfeitMatch(matchId, userId) {
  const state = await loadState(matchId);
  if (!state || state.status !== 'active') return;
  await completeMatch(matchId, userId, false);
}

async function restoreMatch(socket, userId) {
  const matchId = await redis.get(`battle:user-match:${userId}`);
  if (!matchId) return;
  const state = await loadState(matchId);
  if (!state || state.status === 'completed') {
    await redis.del(`battle:user-match:${userId}`);
    return;
  }
  socket.join(`match:${matchId}`);
  socket.emit('match:found', {
    matchId: state.matchId,
    level: state.level,
    mode: state.mode,
    rated: state.rated,
    players: state.players
  });
  const round = state.rounds[state.currentRoundIndex];
  if (round && Date.now() - state.roundStartedAt < ROUND_DURATION_MS) {
    socket.emit('round:started', publicRound(matchId, round, state.roundStartedAt));
  }
  io.to(`match:${matchId}`).emit('player:reconnected', {userId});
}

async function cleanupMatch(state) {
  const keys = [`battle:match:${state.matchId}`];
  for (const player of state.players) keys.push(`battle:user-match:${player.userId}`);
  await redis.del(keys);
  for (const player of state.players) {
    const activeSocket = io.sockets.sockets.get(userSockets.get(Number(player.userId)));
    if (activeSocket) notifyPresence(activeSocket.data.player, 'online');
  }
}

async function leaveQueues(userId) {
  for (const level of ['A1', 'A2', 'B1', 'B2', 'C1', 'C2']) {
    await redis.zRem(`battle:queue:${level}`, String(userId));
  }
  await redis.del(`battle:queue-player:${userId}`);
}

async function saveState(state) {
  await redis.set(`battle:match:${state.matchId}`, JSON.stringify(state), {EX: 3600});
}

async function loadState(matchId) {
  const raw = await redis.get(`battle:match:${matchId}`);
  return raw ? JSON.parse(raw) : null;
}

function validLevel(value) {
  const level = String(value || '').toUpperCase();
  if (!['A1', 'A2', 'B1', 'B2', 'C1', 'C2'].includes(level)) throw new Error('Invalid level.');
  return level;
}

async function uniqueRoomCode() {
  const alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
  for (let attempt = 0; attempt < 10; attempt += 1) {
    let code = '';
    for (let index = 0; index < 6; index += 1) code += alphabet[crypto.randomInt(alphabet.length)];
    if (!(await redis.exists(`battle:room:${code}`))) return code;
  }
  throw new Error('Unable to create a room code. Please try again.');
}

async function callYii(url, body) {
  const response = await fetch(url, {
    method: 'POST',
    headers: {'Content-Type': 'application/json', Authorization: `Bearer ${internalSecret}`},
    body: JSON.stringify(body),
    signal: AbortSignal.timeout(10_000)
  });
  const payload = await response.json().catch(() => ({}));
  if (!response.ok || !payload.success) throw new Error(payload.message || 'Yii battle API request failed.');
  return payload;
}

async function callYiiWithRetry(url, body) {
  let lastError;
  for (let attempt = 0; attempt < 3; attempt += 1) {
    try {
      return await callYii(url, body);
    } catch (error) {
      lastError = error;
      await new Promise((resolve) => setTimeout(resolve, 300 * (2 ** attempt)));
    }
  }
  throw lastError;
}

function clearRoundTimer(matchId) {
  if (roundTimers.has(matchId)) {
    const timers = roundTimers.get(matchId);
    (Array.isArray(timers) ? timers : [timers]).forEach((timer) => clearTimeout(timer));
  }
  roundTimers.delete(matchId);
}

function clearDisconnectTimer(userId) {
  if (disconnectTimers.has(userId)) clearTimeout(disconnectTimers.get(userId));
  disconnectTimers.delete(userId);
}

function battleError(socket, error) {
  socket.emit('battle:error', {message: error.message || 'Unable to process the challenge request.'});
}

function notifyPresence(player, status) {
  for (const friendUserId of (player.friendIds || []).map(Number)) {
    io.to(`user:${friendUserId}`).emit('friend:presence', {userId:Number(player.userId),status});
  }
}

await redis.connect();
server.listen(port, () => console.log(JSON.stringify({event: 'realtime_started', port})));
