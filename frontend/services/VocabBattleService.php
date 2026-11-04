<?php

namespace frontend\services;

use common\models\Course;
use common\models\User;
use common\models\VocabBattleAnswer;
use common\models\VocabBattleMatch;
use common\models\VocabBattleMistake;
use common\models\VocabBattleParticipant;
use common\models\VocabBattleProfile;
use common\models\VocabBattleRound;
use common\models\WordFrequency;
use DomainException;
use RuntimeException;
use Yii;
use yii\db\Query;

class VocabBattleService
{
    public const ROUND_COUNT       = 10;
    public const ROUND_DURATION_MS = 20000;
    public const MIN_LEVEL_WORDS   = 40;

    /**
     * @param $userId
     * @return array
     */
    public function getLobbyData($userId)
    {
        $profile    = $this->profile((int)$userId);
        $friendData = (new VocabBattleFriendService())->getPageData((int)$userId);

        return [
            'profile'             => $profile,
            'levels'              => $this->getLevelAvailability(),
            'leaderboard'         => $this->getWeeklyLeaderboard((int)$userId, 10),
            'allTimeLeaderboard'  => $this->getAllTimeLeaderboard((int)$userId, 10),
            'recentMatches'       => $this->getRecentMatches((int)$userId, 5),
            'friends'             => $friendData['friends'],
            'incomingFriendCount' => count($friendData['incoming']),
            'pendingMistakes'     => (int)VocabBattleMistake::find()->where([
                'user_id' => (int)$userId,
                'status'  => VocabBattleMistake::STATUS_PENDING,
            ])->count(),
        ];
    }

    /**
     * @return array
     */
    public function getLevelAvailability()
    {
        $result = [];
        foreach (WordFrequency::getLevels() as $level) {
            $count    = count($this->eligibleWords($level));
            $result[] = [
                'level'     => $level,
                'count'     => $count,
                'available' => $count >= self::MIN_LEVEL_WORDS,
            ];
        }
        return $result;
    }

    /**
     * @param $userId
     * @param $limit
     * @return array
     */
    public function getRecentOpponentIds($userId, $limit = 5)
    {
        return array_map('intval', (new Query())
            ->select(['user_id' => 'them.user_id', 'last_played' => 'MAX(m.completed_at)'])
            ->from(['me' => VocabBattleParticipant::tableName()])
            ->innerJoin(['them' => VocabBattleParticipant::tableName()],
                'them.match_id = me.match_id AND them.user_id <> me.user_id')
            ->innerJoin(['m' => VocabBattleMatch::tableName()], 'm.id = me.match_id')
            ->where(['me.user_id' => (int)$userId, 'm.status' => VocabBattleMatch::STATUS_COMPLETED])
            ->groupBy(['them.user_id'])
            ->orderBy(['last_played' => SORT_DESC])->limit((int)$limit)->column());
    }

    /**
     * @param array $userIds
     * @param       $level
     * @param       $mode
     * @return array
     * @throws \Throwable
     * @throws \yii\base\Exception
     * @throws \yii\db\Exception
     */
    public function prepareMatch(array $userIds, $level, $mode)
    {
        $userIds = array_values(array_unique(array_map('intval', $userIds)));
        $level   = strtoupper(trim((string)$level));
        $mode    = (string)$mode;
        if (count($userIds) !== 2 || $userIds[0] <= 0 || $userIds[1] <= 0) {
            throw new DomainException('A battle requires two different players.');
        }
        if (!in_array($level, WordFrequency::getLevels(), true)) {
            throw new DomainException('Unsupported vocabulary level.');
        }
        if (!in_array($mode,
            [VocabBattleMatch::MODE_RANDOM, VocabBattleMatch::MODE_PRIVATE, VocabBattleMatch::MODE_FRIEND], true)) {
            throw new DomainException('Unsupported battle mode.');
        }
        if ((int)User::find()->where(['id' => $userIds, 'status' => User::STATUS_ACTIVE])->count() !== 2) {
            throw new DomainException('One or more players are unavailable.');
        }

        $pool = $this->eligibleWords($level);
        if (count($pool) < self::MIN_LEVEL_WORDS) {
            throw new DomainException('This level does not have enough reviewed vocabulary yet.');
        }
        shuffle($pool);
        $targets = array_slice($pool, 0, self::ROUND_COUNT);
        $rounds  = [];
        foreach ($targets as $index => $target) {
            $rounds[] = [
                'roundNumber'        => $index + 1,
                'wordId'             => (int)$target['id'],
                'word'               => (string)$target['word'],
                'definition'         => (string)$target['definition'],
                'example'            => (string)$target['example'],
                'maskedExample'      => $this->maskWord((string)$target['example'], (string)$target['word']),
                'exampleTranslation' => (string)$target['example_translation'],
                'audio'              => (string)$target['audio'],
                'wordLength'         => mb_strlen((string)$target['word'], 'UTF-8'),
            ];
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $match             = new VocabBattleMatch();
            $match->public_id  = Yii::$app->security->generateRandomString(24);
            $match->mode       = $mode;
            $match->level      = $level;
            $match->status     = VocabBattleMatch::STATUS_ACTIVE;
            $match->rated      = in_array($mode, [VocabBattleMatch::MODE_RANDOM, VocabBattleMatch::MODE_FRIEND], true);
            $match->started_at = time();
            if (!$match->save(false)) {
                throw new RuntimeException('Unable to create battle.');
            }

            $players = [];
            foreach ($userIds as $seat => $userId) {
                $profile                    = $this->profile($userId);
                $participant                = new VocabBattleParticipant();
                $participant->match_id      = $match->id;
                $participant->user_id       = $userId;
                $participant->seat          = $seat + 1;
                $participant->rating_before = (int)$profile->rating;
                $participant->rating_after  = (int)$profile->rating;
                $participant->save(false);
                $user      = User::findOne($userId);
                $players[] = [
                    'userId'   => $userId,
                    'username' => (string)$user->username,
                    'avatar'   => (string)$user->avatar,
                    'rating'   => (int)$profile->rating,
                    'seat'     => $seat + 1,
                ];
            }
            foreach ($rounds as $roundData) {
                $round               = new VocabBattleRound();
                $round->match_id     = $match->id;
                $round->round_number = $roundData['roundNumber'];
                $round->word_id      = $roundData['wordId'];
                $round->options_json = json_encode([
                    'definition'         => $roundData['definition'],
                    'example'            => $roundData['example'],
                    'maskedExample'      => $roundData['maskedExample'],
                    'exampleTranslation' => $roundData['exampleTranslation'],
                    'audio'              => $roundData['audio'],
                    'wordLength'         => $roundData['wordLength'],
                ], JSON_UNESCAPED_UNICODE);
                $round->created_at   = time();
                $round->save(false);
            }
            $transaction->commit();
            return [
                'matchId'         => (string)$match->public_id,
                'level'           => $level,
                'mode'            => $mode,
                'rated'           => (bool)$match->rated,
                'roundDurationMs' => self::ROUND_DURATION_MS,
                'players'         => $players,
                'rounds'          => $rounds,
            ];
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }
    }

    /**
     * @param       $publicId
     * @param array $submittedAnswers
     * @param       $forfeitUserId
     * @param       $cancelled
     * @return array
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function finalizeMatch($publicId, array $submittedAnswers, $forfeitUserId = null, $cancelled = false)
    {
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $matchId = Yii::$app->db->createCommand(
                'SELECT [[id]] FROM {{%vocab_battle_match}} WHERE [[public_id]] = :public_id FOR UPDATE',
                [':public_id' => (string)$publicId]
            )->queryScalar();
            $match   = $matchId === false ? null : VocabBattleMatch::findOne((int)$matchId);
            if (!$match) {
                throw new DomainException('Battle not found.');
            }
            if ($match->status === VocabBattleMatch::STATUS_COMPLETED || $match->status === VocabBattleMatch::STATUS_CANCELLED) {
                $transaction->commit();
                return $this->buildMatchResult($match);
            }
            $participants = VocabBattleParticipant::find()->where(['match_id' => $match->id])
                                                  ->orderBy(['seat' => SORT_ASC])->indexBy('user_id')->all();
            $rounds       = VocabBattleRound::find()->where(['match_id' => $match->id])->indexBy('round_number')->all();
            if (count($participants) !== 2 || count($rounds) !== self::ROUND_COUNT) {
                throw new RuntimeException('Battle data is incomplete.');
            }
            if ($cancelled) {
                $match->status       = VocabBattleMatch::STATUS_CANCELLED;
                $match->completed_at = time();
                $match->save(false);
                $transaction->commit();
                return $this->buildMatchResult($match);
            }
            $forfeitUserId = $forfeitUserId === null ? null : (int)$forfeitUserId;

            $answersByPlayerRound = [];
            foreach ($submittedAnswers as $answer) {
                $userId      = (int)($answer['userId'] ?? 0);
                $roundNumber = (int)($answer['roundNumber'] ?? 0);
                if (!isset($participants[$userId], $rounds[$roundNumber])) {
                    continue;
                }
                $answersByPlayerRound[$userId][$roundNumber] = [
                    'selectedWordId' => isset($answer['selectedWordId']) ? (int)$answer['selectedWordId'] : null,
                    'responseMs'     => max(0,
                        min(self::ROUND_DURATION_MS, (int)($answer['responseMs'] ?? self::ROUND_DURATION_MS))),
                    'wrongCount'     => max(0, (int)($answer['wrongCount'] ?? 0)),
                    'guesses'        => is_array($answer['guesses'] ?? null) ? array_slice($answer['guesses'], 0,
                        20) : [],
                ];
            }

            foreach ($participants as $userId => $participant) {
                $score           = 0;
                $correctCount    = 0;
                $totalResponseMs = 0;
                foreach ($rounds as $roundNumber => $round) {
                    $wasSubmitted             = isset($answersByPlayerRound[$userId][$roundNumber]);
                    $payload                  = $wasSubmitted ? $answersByPlayerRound[$userId][$roundNumber] : [
                        'selectedWordId' => null,
                        'responseMs'     => self::ROUND_DURATION_MS,
                        'wrongCount'     => 0,
                        'guesses'        => [],
                    ];
                    $isCorrect                = $payload['selectedWordId'] === (int)$round->word_id;
                    $answerScore              = self::scoreAnswer($isCorrect, $payload['responseMs']);
                    $answer                   = new VocabBattleAnswer();
                    $answer->round_id         = $round->id;
                    $answer->user_id          = $userId;
                    $answer->selected_word_id = $payload['selectedWordId'];
                    $answer->is_correct       = $isCorrect;
                    $answer->wrong_count      = $payload['wrongCount'];
                    $answer->guesses_json     = json_encode($payload['guesses'], JSON_UNESCAPED_UNICODE);
                    $answer->response_ms      = $payload['responseMs'];
                    $answer->score            = $answerScore;
                    $answer->created_at       = time();
                    $answer->save(false);
                    $score += $answerScore;
                    if ($isCorrect) {
                        $correctCount++;
                        $totalResponseMs += $payload['responseMs'];
                    } elseif ($wasSubmitted || $forfeitUserId === null) {
                        $this->recordMistake((int)$userId, (int)$round->word_id);
                    }
                }
                $participant->score         = $score;
                $participant->correct_count = $correctCount;
                $participant->response_ms   = $totalResponseMs;
            }

            $players = array_values($participants);
            if ($forfeitUserId && isset($participants[$forfeitUserId])) {
                $winner         = $players[0]->user_id === $forfeitUserId ? $players[1] : $players[0];
                $loser          = $participants[$forfeitUserId];
                $winner->result = 'win';
                $loser->result  = 'loss';
            } else {
                [$winner, $loser] = $this->resolveWinner($players[0], $players[1]);
                if ($winner === null) {
                    $players[0]->result = 'draw';
                    $players[1]->result = 'draw';
                } else {
                    $winner->result = 'win';
                    $loser->result  = 'loss';
                }
            }
            $match->winner_user_id = isset($winner) && $winner !== null ? $winner->user_id : null;

            if ($match->rated) {
                $ratingA = (int)$players[0]->rating_before;
                $ratingB = (int)$players[1]->rating_before;
                $scoreA  = $players[0]->result === 'win' ? 1.0 : ($players[0]->result === 'draw' ? 0.5 : 0.0);
                [$newA, $newB] = self::eloRatings($ratingA, $ratingB, $scoreA);
                $players[0]->rating_after = $newA;
                $players[1]->rating_after = $newB;
                foreach ($players as $participant) {
                    $participant->weekly_points = $participant->result === 'win' ? 3 : ($participant->result === 'draw' ? 1 : 0);
                    $this->applyProfileResult($participant);
                }
            }
            foreach ($players as $participant) {
                $participant->save(false);
            }
            $match->status       = VocabBattleMatch::STATUS_COMPLETED;
            $match->completed_at = time();
            $match->save(false);
            $transaction->commit();
            return $this->buildMatchResult($match);
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }
    }

    /**
     * @param $isCorrect
     * @param $responseMs
     * @return int
     */
    public static function scoreAnswer($isCorrect, $responseMs)
    {
        if (!$isCorrect) {
            return 0;
        }
        return 1;
    }

    /**
     * @param $ratingA
     * @param $ratingB
     * @param $scoreA
     * @return array
     */
    public static function eloRatings($ratingA, $ratingB, $scoreA)
    {
        $expectedA = 1 / (1 + pow(10, (((int)$ratingB - (int)$ratingA) / 400)));
        $delta     = (int)round(32 * ((float)$scoreA - $expectedA));
        return [max(100, (int)$ratingA + $delta), max(100, (int)$ratingB - $delta)];
    }

    /**
     * @param $userId
     * @param $limit
     * @return array|array[]|\common\models\VocabBattleMistake[]|\yii\db\ActiveRecord[]|\yii\db\T[]
     */
    public function getReviewQueue($userId, $limit = 20)
    {
        return VocabBattleMistake::find()->with('word')->where([
            'user_id' => (int)$userId,
            'status'  => VocabBattleMistake::STATUS_PENDING,
        ])->orderBy(['wrong_count' => SORT_DESC, 'last_wrong_at' => SORT_DESC])->limit((int)$limit)->all();
    }

    /**
     * @param $publicId
     * @param $userId
     * @return array
     */
    public function getMatchResultForUser($publicId, $userId)
    {
        $match = VocabBattleMatch::find()->where(['public_id' => (string)$publicId])->one();
        if (!$match || $match->status !== VocabBattleMatch::STATUS_COMPLETED) {
            throw new DomainException(Yii::t('app', 'The match result does not exist.'));
        }
        $participants = VocabBattleParticipant::find()->with('user')
                                              ->where(['match_id' => $match->id])->orderBy(['seat' => SORT_ASC])->all();
        $byUser       = [];
        foreach ($participants as $participant) {
            $byUser[(int)$participant->user_id] = $participant;
        }
        if (!isset($byUser[(int)$userId])) {
            throw new DomainException(Yii::t('app', 'You are not a participant in this match.'));
        }
        $mine     = $byUser[(int)$userId];
        $opponent = null;
        foreach ($participants as $participant) {
            if ((int)$participant->user_id !== (int)$userId) {
                $opponent = $participant;
                break;
            }
        }
        $roundModels = VocabBattleRound::find()->with(['word', 'answers'])
                                       ->where(['match_id' => $match->id])->orderBy(['round_number' => SORT_ASC])->all();
        $rounds      = [];
        $missed      = [];
        $wrongTotals = [(int)$mine->user_id => 0, (int)$opponent->user_id => 0];
        foreach ($roundModels as $round) {
            $answers = [];
            foreach ($round->answers as $answer) {
                $answers[(int)$answer->user_id]     = [
                    'correct'    => (bool)$answer->is_correct,
                    'responseMs' => (int)$answer->response_ms,
                    'wrongCount' => (int)$answer->wrong_count,
                    'guesses'    => json_decode((string)$answer->guesses_json, true) ?: [],
                ];
                $wrongTotals[(int)$answer->user_id] = ($wrongTotals[(int)$answer->user_id] ?? 0) + (int)$answer->wrong_count;
            }
            if (empty($answers[(int)$mine->user_id]['correct'])) {
                $missed[] = ['word' => (string)$round->word->word, 'definition' => (string)$round->word->definition];
            }
            $rounds[] = [
                'number'     => (int)$round->round_number,
                'word'       => (string)$round->word->word,
                'definition' => (string)$round->word->definition,
                'answers'    => $answers,
            ];
        }
        $average = static function ($participant) {
            return (int)$participant->correct_count > 0
                ? (int)round((int)$participant->response_ms / (int)$participant->correct_count)
                : 0;
        };
        return [
            'match'              => $match,
            'mine'               => $mine,
            'opponent'           => $opponent,
            'rounds'             => $rounds,
            'missed'             => $missed,
            'myAverageMs'        => $average($mine),
            'opponentAverageMs'  => $average($opponent),
            'myWrongCount'       => $wrongTotals[(int)$mine->user_id],
            'opponentWrongCount' => $wrongTotals[(int)$opponent->user_id],
            'areFriends'         => (new VocabBattleFriendService())->areFriends((int)$mine->user_id,
                (int)$opponent->user_id),
        ];
    }

    /**
     * @param $userId
     * @param $mistakeId
     * @param $selectedWordId
     * @return bool
     * @throws \yii\db\Exception
     */
    public function completeMistakeReview($userId, $mistakeId, $selectedWordId)
    {
        $mistake = VocabBattleMistake::findOne([
            'id'      => (int)$mistakeId,
            'user_id' => (int)$userId,
            'status'  => VocabBattleMistake::STATUS_PENDING,
        ]);
        if (!$mistake) {
            throw new DomainException('Review word not found.');
        }
        $correct = (int)$selectedWordId === (int)$mistake->word_id;
        if ($correct) {
            $mistake->status      = VocabBattleMistake::STATUS_REVIEWED;
            $mistake->reviewed_at = time();
        } else {
            $mistake->wrong_count   = (int)$mistake->wrong_count + 1;
            $mistake->last_wrong_at = time();
        }
        $mistake->save(false);
        return $correct;
    }

    /**
     * @param $level
     * @return array|mixed
     */
    private function eligibleWords($level)
    {
        $courseKey = implode('-', array_map('intval', Yii::$app->params['vocabBattle']['courseIds'] ?? []));
        $cacheKey  = 'vocab-battle-pool:v2:' . $courseKey . ':' . $level;
        return Yii::$app->cache->getOrSet($cacheKey, function () use ($level) {
            $query             = (new Query())
                ->select(['w.id', 'w.word', 'w.definition', 'w.example', 'w.example_translation', 'w.audio'])
                ->from(['w' => '{{%word}}'])
                ->innerJoin(['cw' => '{{%course_word}}'], 'cw.word_id = w.id')
                ->innerJoin(['c' => '{{%course}}'], 'c.id = cw.course_id')
                ->innerJoin(['wf' => '{{%word_frequency}}'], 'wf.word_id = w.id')
                ->where(['wf.source' => WordFrequency::SOURCE_SPOKEN_TV, 'wf.frequency_level' => $level]);
            $approvedCourseIds = array_values(array_filter(array_map('intval',
                Yii::$app->params['vocabBattle']['courseIds'] ?? [])));
            if ($approvedCourseIds) {
                $query->andWhere(['c.id' => $approvedCourseIds]);
            } else {
                $query->andWhere(['c.access_mode' => Course::ACCESS_FREE]);
            }
            $rows            = $query
                ->groupBy(['w.id', 'w.word', 'w.definition', 'w.example', 'w.example_translation', 'w.audio'])
                ->orderBy(['w.id' => SORT_ASC])
                ->all();
            $seenDefinitions = [];
            $valid           = [];
            foreach ($rows as $row) {
                $word          = trim((string)$row['word']);
                $definition    = trim(preg_replace('/\s+/u', ' ', (string)$row['definition']));
                $definitionKey = mb_strtolower(rtrim($definition, ".;:!? \t\n\r\0\x0B"), 'UTF-8');
                if ($word === '' || $definition === '' || mb_strlen($word, 'UTF-8') > 60
                    || mb_strlen($definition, 'UTF-8') > 220 || isset($seenDefinitions[$definitionKey])
                    || !preg_match("/^[a-z][a-z '\\-]*$/i", $word)) {
                    continue;
                }
                $seenDefinitions[$definitionKey] = true;
                $row['definition']               = $definition;
                $valid[]                         = $row;
            }
            return $valid;
        }, 900);
    }

    /**
     * @param $userId
     * @return \common\models\VocabBattleProfile
     * @throws \yii\db\Exception
     */
    private function profile($userId)
    {
        $profile = VocabBattleProfile::findOne((int)$userId);
        if ($profile) {
            return $profile;
        }
        $profile = new VocabBattleProfile([
            'user_id' => (int)$userId,
            'rating'  => 1000,
        ]);
        if (!$profile->save()) {
            throw new RuntimeException('Unable to create battle profile.');
        }
        $profile->refresh();
        return $profile;
    }

    /**
     * @param \common\models\VocabBattleParticipant $a
     * @param \common\models\VocabBattleParticipant $b
     * @return \common\models\VocabBattleParticipant[]|null[]
     */
    private function resolveWinner(VocabBattleParticipant $a, VocabBattleParticipant $b)
    {
        if ((int)$a->score !== (int)$b->score) {
            return (int)$a->score > (int)$b->score ? [$a, $b] : [$b, $a];
        }
        return [null, null];
    }

    /**
     * @param $example
     * @param $word
     * @return array|string|string[]|null
     */
    private function maskWord($example, $word)
    {
        $example = trim((string)$example);
        if ($example === '') {
            return '';
        }
        return preg_replace('/' . preg_quote((string)$word, '/') . '/iu',
            str_repeat('*', mb_strlen((string)$word, 'UTF-8')), $example);
    }

    /**
     * @param \common\models\VocabBattleParticipant $participant
     * @return void
     * @throws \yii\db\Exception
     */
    private function applyProfileResult(VocabBattleParticipant $participant)
    {
        $profile                = $this->profile((int)$participant->user_id);
        $profile->rating        = (int)$participant->rating_after;
        $profile->rated_matches = (int)$profile->rated_matches + 1;
        if ($participant->result === 'win') {
            $profile->wins           = (int)$profile->wins + 1;
            $profile->current_streak = (int)$profile->current_streak + 1;
            $profile->best_streak    = max((int)$profile->best_streak, (int)$profile->current_streak);
        } elseif ($participant->result === 'draw') {
            $profile->draws          = (int)$profile->draws + 1;
            $profile->current_streak = 0;
        } else {
            $profile->losses         = (int)$profile->losses + 1;
            $profile->current_streak = 0;
        }
        $profile->save(false);
    }

    /**
     * @param $userId
     * @param $wordId
     * @return void
     * @throws \yii\db\Exception
     */
    private function recordMistake($userId, $wordId)
    {
        $mistake = VocabBattleMistake::findOne(['user_id' => $userId, 'word_id' => $wordId]);
        if (!$mistake) {
            $mistake = new VocabBattleMistake(['user_id' => $userId, 'word_id' => $wordId, 'wrong_count' => 0]);
        }
        $mistake->wrong_count   = (int)$mistake->wrong_count + 1;
        $mistake->status        = VocabBattleMistake::STATUS_PENDING;
        $mistake->last_wrong_at = time();
        $mistake->reviewed_at   = null;
        $mistake->save(false);
    }

    /**
     * @param $currentUserId
     * @param $limit
     * @return array
     * @throws \Exception
     */
    private function getWeeklyLeaderboard($currentUserId, $limit)
    {
        $start = new \DateTimeImmutable('monday this week 00:00:00', new \DateTimeZone('Asia/Ho_Chi_Minh'));
        $rows  = (new Query())
            ->select([
                'p.user_id',
                'u.username',
                'u.avatar',
                'points' => 'SUM(p.weekly_points)',
                'wins'   => 'SUM(CASE WHEN p.result = "win" THEN 1 ELSE 0 END)',
                'rating' => 'MAX(bp.rating)',
            ])
            ->from(['p' => VocabBattleParticipant::tableName()])
            ->innerJoin(['m' => VocabBattleMatch::tableName()], 'm.id = p.match_id')
            ->innerJoin(['u' => User::tableName()], 'u.id = p.user_id')
            ->innerJoin(['bp' => VocabBattleProfile::tableName()], 'bp.user_id = p.user_id')
            ->where(['m.status' => VocabBattleMatch::STATUS_COMPLETED, 'm.rated' => 1])
            ->andWhere(['>=', 'm.completed_at', $start->getTimestamp()])
            ->groupBy(['p.user_id', 'u.username', 'u.avatar'])
            ->orderBy(['points' => SORT_DESC, 'wins' => SORT_DESC, 'rating' => SORT_DESC])
            ->limit(max(10, (int)$limit))->all();
        return $this->rankRows($rows, $currentUserId, 'points');
    }

    /**
     * @param $currentUserId
     * @param $limit
     * @return array
     */
    private function getAllTimeLeaderboard($currentUserId, $limit)
    {
        $rows = (new Query())
            ->select(['bp.user_id', 'u.username', 'u.avatar', 'bp.rating', 'bp.wins'])
            ->from(['bp' => VocabBattleProfile::tableName()])
            ->innerJoin(['u' => User::tableName()], 'u.id = bp.user_id')
            ->orderBy(['bp.rating' => SORT_DESC, 'bp.wins' => SORT_DESC, 'bp.user_id' => SORT_ASC])
            ->limit(max(10, (int)$limit))->all();
        return $this->rankRows($rows, $currentUserId, 'rating');
    }

    /**
     * @param array $rows
     * @param       $currentUserId
     * @param       $scoreKey
     * @return array
     */
    private function rankRows(array $rows, $currentUserId, $scoreKey)
    {
        foreach ($rows as $index => &$row) {
            $row['rank']          = $index + 1;
            $row['score']         = (int)($row[$scoreKey] ?? 0);
            $row['isCurrentUser'] = (int)$row['user_id'] === (int)$currentUserId;
        }
        unset($row);
        return $rows;
    }

    /**
     * @param $userId
     * @param $limit
     * @return array|array[]|\common\models\VocabBattleParticipant[]|\yii\db\ActiveRecord[]|\yii\db\T[]
     */
    private function getRecentMatches($userId, $limit)
    {
        return VocabBattleParticipant::find()->alias('p')->with(['match', 'match.participants.user'])
                                     ->innerJoin(['m' => VocabBattleMatch::tableName()], 'm.id = p.match_id')
                                     ->where(['p.user_id' => $userId, 'm.status' => VocabBattleMatch::STATUS_COMPLETED])
                                     ->orderBy(['m.completed_at' => SORT_DESC])->limit((int)$limit)->all();
    }

    /**
     * @param \common\models\VocabBattleMatch $match
     * @return array
     */
    private function buildMatchResult(VocabBattleMatch $match)
    {
        $participants = VocabBattleParticipant::find()->with('user')->where(['match_id' => $match->id])->orderBy(['seat' => SORT_ASC])->all();
        return [
            'matchId'      => (string)$match->public_id,
            'status'       => (string)$match->status,
            'winnerUserId' => $match->winner_user_id === null ? null : (int)$match->winner_user_id,
            'players'      => array_map(static function (VocabBattleParticipant $participant) {
                return [
                    'userId'       => (int)$participant->user_id,
                    'username'     => $participant->user ? (string)$participant->user->username : '',
                    'score'        => (int)$participant->score,
                    'correctCount' => (int)$participant->correct_count,
                    'result'       => (string)$participant->result,
                    'ratingBefore' => (int)$participant->rating_before,
                    'ratingAfter'  => (int)$participant->rating_after,
                ];
            }, $participants),
        ];
    }
}
