<?php

namespace frontend\services;

use common\components\AiApiClient;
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
 * Handles reading generation, objective scoring, attempts, and progress.
 */
class ReadingPracticeService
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
            SkillActivity::SKILL_READING,
            $level,
            $topic
        );
    }

    /**
     * @param int   $userId
     * @param int   $courseId
     * @param int   $activityId
     * @param array $answers
     * @param int   $durationSeconds
     * @return array
     */
    public function evaluate($userId, $courseId, $activityId, array $answers, $durationSeconds = 0)
    {
        $this->findEnrolledCourse($userId, $courseId);
        $activity  = $this->findReadingActivity($courseId, $activityId);
        $content   = $this->decodeActivityContent($activity);
        $questions = $this->normalizeQuestions($content['questions'] ?? []);
        $answers   = $this->normalizeAnswers($questions, $answers);

        $metadata = null;
        try {
            $apiResult  = $this->evaluateThroughApi($activity, $content, $questions, $answers);
            $evaluation = $apiResult['evaluation'];
            $metadata   = $apiResult['metadata'];
        } catch (Throwable $exception) {
            Yii::warning([
                'message'    => 'Reading API evaluation failed; deterministic fallback was used.',
                'activityId' => (int)$activity->id,
                'error'      => $exception->getMessage(),
            ], __METHOD__);
            $evaluation = $this->evaluateDeterministically($questions, $answers);
        }

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $attempt = new SkillAttempt([
                'user_id'          => $userId,
                'course_id'        => $courseId,
                'activity_id'      => (int)$activity->id,
                'skill'            => SkillActivity::SKILL_READING,
                'activity_type'    => $activity->activity_type,
                'level'            => $activity->level,
                'answer_json'      => $this->encodeJson($answers),
                'score'            => (int)$evaluation['score'],
                'feedback_json'    => $this->encodeJson($evaluation),
                'ai_metadata_json' => $metadata === null ? null : $this->encodeJson($metadata),
                'duration_seconds' => max(0, min(SkillAttempt::MAX_DURATION_SECONDS, (int)$durationSeconds)),
                'completed_at'     => time(),
            ]);
            if (!$attempt->save()) {
                Yii::error(['readingAttemptErrors' => $attempt->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save the reading attempt.'));
            }

            $progressContext = [
                'user_id'       => $userId,
                'course_id'     => $courseId,
                'skill'         => SkillActivity::SKILL_READING,
                'level'         => $activity->level,
                'activity_type' => $activity->activity_type,
            ];
            $progress        = SkillProgress::findOne($progressContext);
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
            $progress->last_score          = (int)$evaluation['score'];
            $progress->last_practiced_at   = time();
            if (!$progress->save()) {
                Yii::error(['readingProgressErrors' => $progress->getErrors()], __METHOD__);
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
                                   'skill'       => SkillActivity::SKILL_READING,
                               ])
                               ->orderBy(['completed_at' => SORT_DESC, 'id' => SORT_DESC])
                               ->one();
        if ($attempt === null || !$attempt->feedback_json) {
            return null;
        }

        $result = json_decode($attempt->feedback_json, true);
        if (!is_array($result) || !isset($result['score'], $result['questions'])) {
            return null;
        }

        if (!isset($result['scoreClass'])) {
            $score                = (int)$result['score'];
            $result['scoreClass'] = $score >= 80
                ? 'is-strong'
                : ($score >= 50 ? 'is-medium' : 'is-low');
        }
        $result['attemptId'] = (int)$attempt->id;
        return $result;
    }

    /**
     * @param SkillActivity $activity
     * @param array         $content
     * @param array         $questions
     * @param array         $answers
     * @return array
     */
    private function evaluateThroughApi(
        SkillActivity $activity,
        array         $content,
        array         $questions,
        array         $answers
    ) {
        /** @var AiApiClient $client */
        $client = Yii::$app->get('aiApi');
        $result = $client->post('/api/v1/reading/evaluate', [
            'activity_id' => (int)$activity->id,
            'skill'       => SkillActivity::SKILL_READING,
            'answer'      => $answers,
            'locale'      => Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN',
            'passage'     => (string)($content['passage'] ?? ''),
            'questions'   => $questions,
        ]);

        $data = $result['data'] ?? null;
        if (!is_array($data)
            || !isset($data['score'], $data['correct_count'], $data['total_count'])
            || !is_array($data['questions'] ?? null)
        ) {
            throw new RuntimeException(Yii::t('app', 'The AI service returned an invalid reading evaluation.'));
        }

        return [
            'evaluation' => $this->normalizeEvaluation($data),
            'metadata'   => $result['metadata'] ?? null,
        ];
    }

    /**
     * @param array $questions
     * @param array $answers
     * @return array
     */
    private function evaluateDeterministically(array $questions, array $answers)
    {
        $results      = [];
        $correctCount = 0;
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

            $results[] = [
                'id'               => $question['id'],
                'prompt'           => $question['prompt'],
                'submitted_answer' => $submittedAnswer,
                'correct_answer'   => $question['answer'],
                'is_correct'       => $isCorrect,
                'explanation'      => $explanation,
            ];
        }

        $totalCount = count($questions);
        $score      = $totalCount > 0 ? (int)round(($correctCount / $totalCount) * 100) : 0;

        return $this->normalizeEvaluation([
            'score'         => $score,
            'correct_count' => $correctCount,
            'total_count'   => $totalCount,
            'questions'     => $results,
        ]);
    }

    /**
     * @param array $data
     * @return array
     */
    private function normalizeEvaluation(array $data)
    {
        $score = max(0, min(100, (int)$data['score']));
        if ($score >= 80) {
            $status  = Yii::t('app', 'Excellent reading');
            $message = Yii::t('app', 'You understood the passage very well.');
        } elseif ($score >= 50) {
            $status  = Yii::t('app', 'Good effort');
            $message = Yii::t('app', 'Review the explanations and try the missed questions again.');
        } else {
            $status  = Yii::t('app', 'Try again');
            $message = Yii::t('app', 'Read the passage once more and focus on the key details.');
        }

        return [
            'score'        => $score,
            'scoreClass'   => $score >= 80 ? 'is-strong' : ($score >= 50 ? 'is-medium' : 'is-low'),
            'correctCount' => max(0, (int)$data['correct_count']),
            'totalCount'   => max(0, (int)$data['total_count']),
            'status'       => $status,
            'message'      => $message,
            'questions'    => array_values($data['questions']),
        ];
    }

    /**
     * @param array $questions
     * @return array
     */
    private function normalizeQuestions($questions)
    {
        if (!is_array($questions) || !$questions) {
            throw new DomainException(Yii::t('app', 'This reading activity has no valid questions.'));
        }

        $normalized = [];
        foreach ($questions as $question) {
            if (!is_array($question)) {
                throw new DomainException(Yii::t('app', 'This reading activity contains invalid questions.'));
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
                throw new DomainException(Yii::t('app', 'This reading activity contains invalid questions.'));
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
                throw new DomainException(Yii::t('app', 'One or more reading answers are invalid.'));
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
    private function findReadingActivity($courseId, $activityId)
    {
        $activity = SkillActivity::find()
                                 ->where([
                                     'id'     => $activityId,
                                     'skill'  => SkillActivity::SKILL_READING,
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
                        ->innerJoin(['enrollment' => UserCourse::tableName()],
                            '[[enrollment]].[[course_id]] = [[course]].[[id]]')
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
     * @param mixed $value
     * @return string
     */
    private function encodeJson($value)
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException(Yii::t('app', 'Unable to encode reading practice data.'));
        }

        return $json;
    }
}
