<?php

namespace frontend\services;

use common\models\Course;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\SkillProgress;
use common\models\UserCourse;
use DomainException;
use RuntimeException;
use Throwable;
use Yii;

/**
 * Handles listening generation, secure speech payloads, scoring, attempts, and progress.
 */
class ListeningPracticeService
{
    /**
     * @param int    $userId
     * @param int    $courseId
     * @param string $level
     * @param string $topic
     * @return SkillActivity
     */
    public function generateActivity($userId, $courseId, $level, $topic)
    {
        if (!in_array($level, SkillActivity::getLevels(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice level.'));
        }

        $course = $this->findEnrolledCourse($userId, $courseId);

        return (new SkillActivityGenerationService())->generate(
            $course,
            SkillActivity::SKILL_LISTENING,
            $level,
            $topic,
            [
                'exercise_mode'      => 'comprehension_and_dictation',
                'speech_style'       => 'natural_conversation',
                'target_speech_rate' => $this->getTargetSpeechRate($level),
            ]
        );
    }

    /**
     * @param int    $userId
     * @param int    $courseId
     * @param int    $activityId
     * @param array  $answers
     * @param string $dictation
     * @param int    $playCount
     * @param float  $playbackRate
     * @param int    $durationSeconds
     * @return array
     */
    public function evaluate(
        $userId,
        $courseId,
        $activityId,
        array $answers,
        $dictation,
        $playCount,
        $playbackRate,
        $durationSeconds = 0
    ) {
        $this->findEnrolledCourse($userId, $courseId);
        $activity   = $this->findListeningActivity($courseId, $activityId);
        $content    = $this->decodeActivityContent($activity);
        $transcript = trim((string)($content['transcript'] ?? ''));
        if ($transcript === '') {
            throw new DomainException(Yii::t('app', 'This listening activity has no valid transcript.'));
        }

        $questions  = $this->normalizeQuestions($content['questions'] ?? []);
        $answers    = $this->normalizeAnswers($questions, $answers);
        $evaluation = $this->evaluateDeterministically(
            $questions,
            $answers,
            $transcript,
            trim((string)$dictation)
        );

        $storedAnswer = [
            'answers'       => $answers,
            'dictation'     => trim((string)$dictation),
            'play_count'    => max(1, min(100, (int)$playCount)),
            'playback_rate' => max(0.5, min(1.5, (float)$playbackRate)),
        ];
        $metadata = [
            'provider'       => 'deterministic',
            'prompt_version' => 'listening-evaluate-v1',
        ];

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $attempt = new SkillAttempt([
                'user_id'          => $userId,
                'course_id'        => $courseId,
                'activity_id'      => (int)$activity->id,
                'skill'            => SkillActivity::SKILL_LISTENING,
                'activity_type'    => $activity->activity_type,
                'level'            => $activity->level,
                'answer_json'      => $this->encodeJson($storedAnswer),
                'score'            => (int)$evaluation['score'],
                'feedback_json'    => $this->encodeJson($evaluation),
                'ai_metadata_json' => $this->encodeJson($metadata),
                'duration_seconds' => max(0, min(SkillAttempt::MAX_DURATION_SECONDS, (int)$durationSeconds)),
                'completed_at'     => time(),
            ]);
            if (!$attempt->save()) {
                Yii::error(['listeningAttemptErrors' => $attempt->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save the listening attempt.'));
            }

            $progressContext = [
                'user_id'       => $userId,
                'course_id'     => $courseId,
                'skill'         => SkillActivity::SKILL_LISTENING,
                'level'         => $activity->level,
                'activity_type' => $activity->activity_type,
            ];
            $progress = SkillProgress::findOne($progressContext);
            if ($progress === null) {
                $progress = new SkillProgress($progressContext);
            }

            $attemptQuery                  = SkillAttempt::find()->where($progressContext);
            $progress->current_activity_id = (int)$activity->id;
            $progress->attempt_count       = (int)$attemptQuery->count();
            $progress->completed_count     = (int)(clone $attemptQuery)
                ->select(['activity_id'])
                ->andWhere(['not', ['completed_at' => null]])
                ->distinct()
                ->count();
            $progress->last_score        = (int)$evaluation['score'];
            $progress->last_practiced_at = time();
            if (!$progress->save()) {
                Yii::error(['listeningProgressErrors' => $progress->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save skill progress. Please try again.'));
            }

            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }

        $evaluation['attemptId'] = (int)$attempt->id;
        $evaluation['progress']  = [
            'attemptCount'   => (int)$progress->attempt_count,
            'completedCount' => (int)$progress->completed_count,
            'lastScore'      => (int)$progress->last_score,
        ];

        return $evaluation;
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param int $activityId
     * @return array|null
     */
    public function getLatestAttemptResult($userId, $courseId, $activityId)
    {
        $attempt = SkillAttempt::find()
            ->where([
                'user_id'     => $userId,
                'course_id'   => $courseId,
                'activity_id' => $activityId,
                'skill'       => SkillActivity::SKILL_LISTENING,
            ])
            ->orderBy(['completed_at' => SORT_DESC, 'id' => SORT_DESC])
            ->one();
        if ($attempt === null || !$attempt->feedback_json) {
            return null;
        }

        $result = json_decode($attempt->feedback_json, true);
        if (!is_array($result) || !isset($result['score'], $result['questions'], $result['dictation'])) {
            return null;
        }

        if (!isset($result['scoreClass'])) {
            $result['scoreClass'] = $this->getScoreClass((int)$result['score']);
        }
        $result['attemptId'] = (int)$attempt->id;

        return $result;
    }

    /**
     * @param array  $questions
     * @param array  $answers
     * @param string $transcript
     * @param string $dictation
     * @return array
     */
    private function evaluateDeterministically(array $questions, array $answers, $transcript, $dictation)
    {
        $questionResults = [];
        $correctCount    = 0;
        foreach ($questions as $question) {
            $submittedAnswer = $answers[$question['id']];
            $isCorrect       = hash_equals($question['answer'], $submittedAnswer);
            if ($isCorrect) {
                $correctCount++;
            }

            $explanation = trim($question['explanation']);
            if ($explanation === '') {
                $explanation = Yii::t('app', 'The correct answer is “{answer}”.', [
                    'answer' => $question['answer'],
                ]);
            }

            $questionResults[] = [
                'id'               => $question['id'],
                'prompt'           => $question['prompt'],
                'submitted_answer' => $submittedAnswer,
                'correct_answer'   => $question['answer'],
                'is_correct'       => $isCorrect,
                'explanation'      => $explanation,
            ];
        }

        $totalCount         = count($questions);
        $comprehensionScore = $totalCount > 0
            ? (int)round(($correctCount / $totalCount) * 100)
            : 0;
        $dictationResult = $this->evaluateDictation($transcript, $dictation);
        $score           = (int)round(($comprehensionScore * 0.6) + ($dictationResult['wordAccuracy'] * 0.4));

        if ($score >= 80) {
            $status  = Yii::t('app', 'Excellent listening');
            $message = Yii::t('app', 'You understood the key details and captured the spoken words well.');
        } elseif ($score >= 50) {
            $status  = Yii::t('app', 'Good effort');
            $message = Yii::t('app', 'Review the missed details, then listen and write the sentence again.');
        } else {
            $status  = Yii::t('app', 'Listen again');
            $message = Yii::t('app', 'Replay at a slower speed and focus on one phrase at a time.');
        }

        return [
            'score'              => $score,
            'scoreClass'         => $this->getScoreClass($score),
            'comprehensionScore' => $comprehensionScore,
            'correctCount'       => $correctCount,
            'totalCount'         => $totalCount,
            'status'             => $status,
            'message'            => $message,
            'questions'          => $questionResults,
            'dictation'          => $dictationResult,
            'transcript'         => $transcript,
        ];
    }

    /**
     * @param string $transcript
     * @param string $dictation
     * @return array
     */
    private function evaluateDictation($transcript, $dictation)
    {
        $expectedWords  = $this->tokenize($transcript);
        $submittedWords = $this->tokenize($dictation);
        $wordDistance   = $this->calculateWordDistance($expectedWords, $submittedWords);
        $wordTotal      = max(1, count($expectedWords));
        $wordAccuracy   = (int)round(max(0, 1 - ($wordDistance / $wordTotal)) * 100);

        return [
            'submittedText' => $dictation,
            'wordAccuracy'  => $wordAccuracy,
            'missedWords'   => $this->getFrequencyDifference($expectedWords, $submittedWords),
            'extraWords'    => $this->getFrequencyDifference($submittedWords, $expectedWords),
        ];
    }

    /**
     * @param string $text
     * @return array
     */
    private function tokenize($text)
    {
        $text = mb_strtolower(trim((string)$text), 'UTF-8');
        $text = preg_replace('/[^\p{L}\p{N}\'’]+/u', ' ', $text);
        if ($text === null || trim($text) === '') {
            return [];
        }

        return preg_split('/\s+/u', trim($text)) ?: [];
    }

    /**
     * @param array $expected
     * @param array $submitted
     * @return int
     */
    private function calculateWordDistance(array $expected, array $submitted)
    {
        $previous = range(0, count($submitted));
        foreach ($expected as $expectedIndex => $expectedWord) {
            $current = [$expectedIndex + 1];
            foreach ($submitted as $submittedIndex => $submittedWord) {
                $cost = $expectedWord === $submittedWord ? 0 : 1;
                $current[] = min(
                    $current[$submittedIndex] + 1,
                    $previous[$submittedIndex + 1] + 1,
                    $previous[$submittedIndex] + $cost
                );
            }
            $previous = $current;
        }

        return (int)$previous[count($submitted)];
    }

    /**
     * @param array $source
     * @param array $comparison
     * @return array
     */
    private function getFrequencyDifference(array $source, array $comparison)
    {
        $counts = array_count_values($comparison);
        $result = [];
        foreach ($source as $word) {
            if (!empty($counts[$word])) {
                $counts[$word]--;
                continue;
            }
            $result[] = $word;
        }

        return array_values(array_unique($result));
    }

    /**
     * @param mixed $questions
     * @return array
     */
    private function normalizeQuestions($questions)
    {
        if (!is_array($questions) || !$questions) {
            throw new DomainException(Yii::t('app', 'This listening activity has no valid questions.'));
        }

        $normalized = [];
        foreach ($questions as $question) {
            if (!is_array($question)) {
                throw new DomainException(Yii::t('app', 'This listening activity contains invalid questions.'));
            }

            $id      = trim((string)($question['id'] ?? ''));
            $prompt  = trim((string)($question['prompt'] ?? ''));
            $answer  = trim((string)($question['answer'] ?? ''));
            $options = array_values(array_filter(
                array_map('strval', (array)($question['options'] ?? [])),
                static function ($option) {
                    return trim($option) !== '';
                }
            ));
            if ($id === ''
                || $prompt === ''
                || count($options) < 2
                || !in_array($answer, $options, true)
                || isset($normalized[$id])
            ) {
                throw new DomainException(Yii::t('app', 'This listening activity contains invalid questions.'));
            }

            $normalized[$id] = [
                'id'          => $id,
                'prompt'      => $prompt,
                'options'     => $options,
                'answer'      => $answer,
                'explanation' => trim((string)($question['explanation'] ?? '')),
            ];
        }

        return array_values($normalized);
    }

    /**
     * @param array $questions
     * @param array $answers
     * @return array
     */
    private function normalizeAnswers(array $questions, array $answers)
    {
        $normalized = [];
        foreach ($questions as $question) {
            if (!array_key_exists($question['id'], $answers)) {
                throw new DomainException(Yii::t('app', 'Please answer every question before submitting.'));
            }

            $answer = trim((string)$answers[$question['id']]);
            if (!in_array($answer, $question['options'], true)) {
                throw new DomainException(Yii::t('app', 'One or more listening answers are invalid.'));
            }
            $normalized[$question['id']] = $answer;
        }

        return $normalized;
    }

    /**
     * @param int $courseId
     * @param int $activityId
     * @return SkillActivity
     */
    private function findListeningActivity($courseId, $activityId)
    {
        $activity = SkillActivity::find()
            ->where([
                'id'     => $activityId,
                'skill'  => SkillActivity::SKILL_LISTENING,
                'status' => SkillActivity::STATUS_ACTIVE,
            ])
            ->andWhere([
                'or',
                ['course_id' => null],
                ['course_id' => $courseId],
            ])
            ->one();
        if ($activity === null) {
            throw new DomainException(Yii::t('app', 'Practice activity not found.'));
        }

        return $activity;
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @return Course
     */
    private function findEnrolledCourse($userId, $courseId)
    {
        $course = Course::find()
            ->alias('course')
            ->innerJoin(
                ['enrollment' => UserCourse::tableName()],
                '[[enrollment]].[[course_id]] = [[course]].[[id]]'
            )
            ->where(['course.id' => $courseId, 'enrollment.user_id' => $userId])
            ->one();
        if ($course === null) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        return $course;
    }

    /**
     * @param SkillActivity $activity
     * @return array
     */
    private function decodeActivityContent(SkillActivity $activity)
    {
        $content = json_decode($activity->content_json, true);
        if (!is_array($content)) {
            throw new DomainException(Yii::t('app', 'Practice activity content is invalid.'));
        }

        return $content;
    }

    /**
     * @param int $score
     * @return string
     */
    private function getScoreClass($score)
    {
        return $score >= 80 ? 'is-strong' : ($score >= 50 ? 'is-medium' : 'is-low');
    }

    /**
     * @param string $level
     * @return float
     */
    private function getTargetSpeechRate($level)
    {
        $rates = [
            'A1' => 0.75,
            'A2' => 0.75,
            'B1' => 1.0,
            'B2' => 1.0,
            'C1' => 1.25,
            'C2' => 1.35,
        ];

        return $rates[$level] ?? 1.0;
    }

    /**
     * @param mixed $value
     * @return string
     */
    private function encodeJson($value)
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException(Yii::t('app', 'Unable to encode listening practice data.'));
        }

        return $json;
    }
}
