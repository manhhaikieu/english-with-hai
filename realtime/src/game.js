export const ROUND_DURATION_MS = 20_000;
export function scoreAnswer(correct) { return correct ? 1 : 0; }
export function normalizeGuess(value) { return String(value || '').normalize('NFKC').trim().toLocaleLowerCase('en-US').replace(/\s+/g, ' '); }
export function ratingWindow(waitedMs) { return Math.min(400, 100 + Math.floor(Math.max(0, waitedMs) / 10_000) * 100); }
export function hintForWord(word, hintNumber) {
  const chars = Array.from(String(word));
  const positions = chars.map((char, index) => /[a-z]/i.test(char) ? index : -1).filter((index) => index >= 0);
  const selected = [];
  const count = Math.min(3, hintNumber, positions.length);
  for (let index = 0; index < count; index += 1) {
    const position = positions[Math.floor(index * positions.length / Math.min(3, positions.length))];
    selected.push({position, letter: chars[position]});
  }
  return selected;
}
export function pronunciationForRound(round) {
  const audio = String(round.audio || '').trim();
  if (/^https?:\/\//i.test(audio) || /^\//.test(audio)) {
    return {type: 'audio', src: audio};
  }
  const language = audio.startsWith('speech:') ? audio.slice(7) : 'en-US';
  return {type: 'speech', text: String(round.word || ''), lang: language || 'en-US'};
}
export function publicRound(matchId, round, startedAt) {
  return {matchId, roundNumber: round.roundNumber, definition: round.definition, maskedExample: round.maskedExample,
    exampleTranslation: round.exampleTranslation, wordLength: round.wordLength,
    wordPattern: Array.from(round.word).map((char) => /[a-z]/i.test(char) ? null : char), startedAt, durationMs: ROUND_DURATION_MS};
}
