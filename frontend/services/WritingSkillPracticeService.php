<?php

namespace frontend\services;

use common\components\WritingEvaluationService;
use common\models\Course;
use common\models\LearnerError;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\SkillProgress;
use common\models\UserCourse;
use common\models\WritingAttempt;
use DomainException;
use RuntimeException;
use Throwable;
use Yii;

/**
 * Handles unified sentence and paragraph Writing practice.
 */
class WritingSkillPracticeService
{
    /**
     * @param $userId
     * @param $courseId
     * @param $level
     * @param $topic
     * @param $activityType
     * @return \common\models\SkillActivity
     */
    public function generateActivity($userId, $courseId, $level, $topic, $activityType)
    {
        if (!in_array($level, SkillActivity::getLevels(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice level.'));
        }
        if (!in_array($activityType, SkillActivity::getWritingActivityTypes(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported writing mode.'));
        }
        $course = $this->findEnrolledCourse($userId, $courseId);
        $constraints = $activityType === SkillActivity::TYPE_WRITING_PARAGRAPH
            ? [
                'writing_mode'   => SkillActivity::TYPE_WRITING_PARAGRAPH,
                'word_limit_min' => SkillActivity::getWritingParagraphLimits($level)[0],
                'word_limit_max' => SkillActivity::getWritingParagraphLimits($level)[1],
            ]
            : ['writing_mode' => SkillActivity::TYPE_WRITING_SENTENCE];

        return (new SkillActivityGenerationService())->generate(
            $course,
            SkillActivity::SKILL_WRITING,
            $level,
            $topic,
            $constraints,
            $activityType
        );
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $activityId
     * @param $answer
     * @param $durationSeconds
     * @return array
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function evaluate($userId, $courseId, $activityId, $answer, $durationSeconds = 0)
    {
        $this->findEnrolledCourse($userId, $courseId);
        $activity = $this->findWritingActivity($courseId, $activityId);
        $content  = $this->decodeContent($activity);
        $reference = trim((string)($content['reference_answer'] ?? ''));
        if ($reference === '') {
            throw new DomainException(Yii::t('app', 'This writing activity has no valid evaluation reference.'));
        }

        $answer = trim((string)$answer);
        $sourceText = trim((string)($content['source_text'] ?? $content['prompt'] ?? ''));
        $focusWords = array_values(array_filter(array_map('strval', (array)($content['focus_words'] ?? []))));
        $feedback = (new WritingEvaluationService())->evaluate(
            $sourceText,
            $reference,
            $answer,
            $focusWords[0] ?? null,
            (string)$activity->level,
            [
                'activity_type'  => (string)$activity->activity_type,
                'prompt'         => (string)($content['prompt'] ?? ''),
                'word_limit_min' => $content['word_limit_min'] ?? null,
                'word_limit_max' => $content['word_limit_max'] ?? null,
            ]
        );
        $evaluation = $this->normalizeEvaluation($feedback, $activity, $content, $answer);

        $metadata = [
            'provider'       => $feedback['provider'] ?? null,
            'model'          => $feedback['model'] ?? null,
            'prompt_version' => $feedback['promptVersion'] ?? null,
            'latency_ms'     => $feedback['latencyMs'] ?? null,
            'request_id'     => $feedback['requestId'] ?? null,
            'source'         => $feedback['evaluationSource'] ?? WritingAttempt::SOURCE_LOCAL_FALLBACK,
        ];

        $transaction = Yii::$app->db->beginTransaction();
        try {
            $attempt = new SkillAttempt([
                'user_id'          => $userId,
                'course_id'        => $courseId,
                'activity_id'      => (int)$activity->id,
                'skill'            => SkillActivity::SKILL_WRITING,
                'activity_type'    => (string)$activity->activity_type,
                'level'            => (string)$activity->level,
                'answer_json'      => $this->encodeJson(['text' => $answer]),
                'score'            => (int)$evaluation['score'],
                'feedback_json'    => $this->encodeJson($evaluation),
                'ai_metadata_json' => $this->encodeJson($metadata),
                'duration_seconds' => max(
                    0,
                    min(SkillAttempt::MAX_DURATION_SECONDS, (int)$durationSeconds)
                ),
                'completed_at'     => time(),
            ]);
            if (!$attempt->save()) {
                Yii::error(['writingSkillAttemptErrors' => $attempt->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save the writing attempt.'));
            }

            $this->storeLearnerErrors($userId, $courseId, $activity, $attempt, $evaluation['errors']);
            $progress = $this->updateProgress($userId, $courseId, $activity, $evaluation['score']);
            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }

        $evaluation['attemptId'] = (int)$attempt->id;
        $evaluation['progress'] = [
            'attemptCount'   => (int)$progress->attempt_count,
            'completedCount' => (int)$progress->completed_count,
            'lastScore'      => (int)$progress->last_score,
        ];

        return $evaluation;
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $activityId
     * @param $hintLevel
     * @param $draft
     * @return array
     */
    public function getHint($userId, $courseId, $activityId, $hintLevel, $draft = '')
    {
        $this->findEnrolledCourse($userId, $courseId);
        $activity = $this->findWritingActivity($courseId, $activityId);
        return (new WritingHintService())->build(
            $activity,
            $this->decodeContent($activity),
            $hintLevel,
            $draft
        );
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $activityId
     * @return mixed|null
     */
    public function getLatestAttemptResult($userId, $courseId, $activityId)
    {
        $attempt = SkillAttempt::find()
                               ->where([
                                   'user_id'     => $userId,
                                   'course_id'   => $courseId,
                                   'activity_id' => $activityId,
                                   'skill'       => SkillActivity::SKILL_WRITING,
                               ])
                               ->orderBy(['completed_at' => SORT_DESC, 'id' => SORT_DESC])
                               ->one();
        if ($attempt === null || !$attempt->feedback_json) {
            return null;
        }
        $result = json_decode($attempt->feedback_json, true);
        if (!is_array($result) || !isset($result['score'], $result['rubric'])) {
            return null;
        }
        $answer              = json_decode($attempt->answer_json, true);
        $result['answer']    = is_array($answer) ? (string)($answer['text'] ?? '') : '';
        $result['attemptId'] = (int)$attempt->id;
        return $result;
    }

    /**
     * @param array                        $feedback
     * @param \common\models\SkillActivity $activity
     * @param array                        $content
     * @param                              $answer
     * @return array
     */
    private function normalizeEvaluation(array $feedback, SkillActivity $activity, array $content, $answer)
    {
        $score           = max(
            SkillAttempt::MIN_SCORE,
            min(SkillAttempt::MAX_SCORE, (int)($feedback['score'] ?? SkillAttempt::MIN_SCORE))
        );
        $strengthDetails = $this->normalizeDetails($feedback['strengthDetails'] ?? [], false);
        if (!$strengthDetails) {
            foreach ((array)($feedback['strengths'] ?? []) as $message) {
                $strengthDetails[] = [
                    'category' => WritingEvaluationService::CATEGORY_MEANING,
                    'message'  => (string)$message,
                ];
            }
        }
        $improvementDetails = $this->normalizeDetails($feedback['improvementDetails'] ?? [], true);
        if (!$improvementDetails) {
            foreach ((array)($feedback['improvements'] ?? []) as $message) {
                $improvementDetails[] = [
                    'category'    => WritingEvaluationService::CATEGORY_GRAMMAR,
                    'code'        => WritingEvaluationService::CATEGORY_GRAMMAR . '.general',
                    'message'     => (string)$message,
                    'span'        => '',
                    'replacement' => '',
                ];
            }
        }
        $subscores = is_array($feedback['subscores'] ?? null) ? $feedback['subscores'] : [];
        $rubric    = [];
        foreach ([
                     WritingEvaluationService::CATEGORY_MEANING     => Yii::t('app', 'Meaning'),
                     WritingEvaluationService::CATEGORY_GRAMMAR     => Yii::t('app', 'Grammar'),
                     WritingEvaluationService::CATEGORY_VOCABULARY  => Yii::t('app', 'Vocabulary'),
                     WritingEvaluationService::CATEGORY_NATURALNESS => Yii::t('app', 'Naturalness'),
                     WritingEvaluationService::CATEGORY_COHERENCE   => Yii::t('app', 'Coherence'),
                     WritingEvaluationService::CATEGORY_MECHANICS   => Yii::t('app', 'Mechanics'),
                 ] as $key => $label) {
            if (array_key_exists($key, $subscores)) {
                $rubric[] = ['key' => $key, 'label' => $label, 'score' => (int)$subscores[$key]];
            }
        }
        if (!$rubric) {
            $rubric[] = ['key' => 'overall', 'label' => Yii::t('app', 'Overall writing'), 'score' => $score];
        }

        $wordCount = $this->countWords($answer);
        $minimum   = isset($content['word_limit_min']) ? (int)$content['word_limit_min'] : null;
        $maximum   = isset($content['word_limit_max']) ? (int)$content['word_limit_max'] : null;
        if ($activity->activity_type === SkillActivity::TYPE_WRITING_PARAGRAPH
            && $minimum
            && $wordCount < $minimum
        ) {
            $improvementDetails[] = [
                'category'    => WritingEvaluationService::CATEGORY_COHERENCE,
                'code'        => WritingEvaluationService::ERROR_WORD_COUNT_SHORT,
                'message'     => Yii::t('app',
                    'Develop the paragraph further; it currently has {count} words and the target starts at {min}.', [
                        'count' => $wordCount,
                        'min'   => $minimum,
                    ]),
                'span'        => '',
                'replacement' => '',
            ];
            $score                = min($score, WritingAttempt::SHORT_PARAGRAPH_SCORE_CAP);
        }

        if ($score >= WritingAttempt::PERFECT_SCORE && !$improvementDetails) {
            $status  = Yii::t('app', 'Excellent writing');
            $message = Yii::t('app', 'Your response is accurate, clear, and natural.');
        } elseif ($score >= WritingAttempt::COMPLETION_SCORE) {
            $status  = Yii::t('app', 'Good writing');
            $message = Yii::t('app', 'You communicated the main idea well. Review the focused suggestions below.');
        } else {
            $status  = Yii::t('app', 'Keep improving');
            $message = Yii::t('app', 'Use the feedback below, revise your response, and try again.');
        }

        return [
            'score'            => $score,
            'scoreClass'       => $score >= WritingAttempt::SCORE_CLASS_STRONG_MIN
                ? 'is-strong'
                : ($score >= WritingAttempt::SCORE_CLASS_MEDIUM_MIN ? 'is-medium' : 'is-low'),
            'status'           => $status,
            'message'          => $message,
            'strengths'        => array_slice(
                $strengthDetails,
                0,
                WritingEvaluationService::MAX_STRENGTHS
            ),
            'improvements'     => array_slice(
                $improvementDetails,
                0,
                WritingEvaluationService::MAX_IMPROVEMENTS
            ),
            'errors'           => array_slice(
                $improvementDetails,
                0,
                WritingEvaluationService::MAX_IMPROVEMENTS
            ),
            'rubric'           => $rubric,
            'wordCount'        => $wordCount,
            'wordLimitMin'     => $minimum,
            'wordLimitMax'     => $maximum,
            'evaluationSource' => (string)($feedback['evaluationSource']
                                           ?? WritingAttempt::SOURCE_LOCAL_FALLBACK),
        ];
    }

    /**
     * @param $items
     * @param $withCode
     * @return array
     */
    private function normalizeDetails($items, $withCode)
    {
        $result = [];
        foreach ((array)$items as $item) {
            if (!is_array($item) || trim((string)($item['message'] ?? '')) === '') {
                continue;
            }
            $category = trim((string)($item['category'] ?? WritingEvaluationService::CATEGORY_GRAMMAR))
                ?: WritingEvaluationService::CATEGORY_GRAMMAR;
            $detail = [
                'category' => $category,
                'message' => trim((string)$item['message']),
            ];
            if ($withCode) {
                $detail['code'] = trim((string)($item['code'] ?? '')) ?: $category . '.general';
                $detail['span'] = trim((string)($item['span'] ?? ''));
                $detail['replacement'] = trim((string)($item['replacement'] ?? ''));
            }
            $result[] = $detail;
        }
        return $result;
    }

    /**
     * @param                              $userId
     * @param                              $courseId
     * @param \common\models\SkillActivity $activity
     * @param \common\models\SkillAttempt  $attempt
     * @param array                        $errors
     * @return void
     * @throws \yii\db\Exception
     */
    private function storeLearnerErrors(
        $userId,
        $courseId,
        SkillActivity $activity,
        SkillAttempt $attempt,
        array $errors
    ) {
        foreach ($errors as $error) {
            $code    = trim((string)($error['code'] ?? ''));
            $message = trim((string)($error['message'] ?? ''));
            if ($code === '' || $message === '') {
                continue;
            }
            $context = [
                'user_id'    => $userId,
                'course_id'  => $courseId,
                'skill'      => SkillActivity::SKILL_WRITING,
                'level'      => (string)$activity->level,
                'error_code' => mb_substr($code, 0, 64, 'UTF-8'),
            ];
            $model   = LearnerError::findOne($context);
            $now     = time();
            if ($model === null) {
                $model = new LearnerError($context + [
                        'occurrence_count' => 0,
                        'first_seen_at'    => $now,
                    ]);
            }
            $model->category         = mb_substr(
                (string)($error['category'] ?? WritingEvaluationService::CATEGORY_GRAMMAR),
                0,
                64,
                'UTF-8'
            );
            $model->message          = $message;
            $model->sample_text      = (string)($error['span'] ?? '');
            $model->correction       = (string)($error['replacement'] ?? '');
            $model->occurrence_count = (int)$model->occurrence_count + 1;
            $model->last_attempt_id  = (int)$attempt->id;
            $model->last_seen_at     = $now;
            if (!$model->save()) {
                Yii::error(['learnerErrorErrors' => $model->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save learner error history.'));
            }
        }
    }

    /**
     * @param                              $userId
     * @param                              $courseId
     * @param \common\models\SkillActivity $activity
     * @param                              $score
     * @return \common\models\SkillProgress
     * @throws \yii\db\Exception
     */
    private function updateProgress($userId, $courseId, SkillActivity $activity, $score)
    {
        $context                       = [
            'user_id'       => $userId,
            'course_id'     => $courseId,
            'skill'         => SkillActivity::SKILL_WRITING,
            'level'         => (string)$activity->level,
            'activity_type' => (string)$activity->activity_type,
        ];
        $progress                      = SkillProgress::findOne($context) ?: new SkillProgress($context);
        $query                         = SkillAttempt::find()->where($context);
        $progress->current_activity_id = (int)$activity->id;
        $progress->attempt_count       = (int)$query->count();
        $progress->completed_count     = (int)(clone $query)
            ->select(['activity_id'])
            ->andWhere(['not', ['completed_at' => null]])
            ->distinct()
            ->count();
        $progress->last_score          = (int)$score;
        $progress->last_practiced_at   = time();
        if (!$progress->save()) {
            Yii::error(['writingSkillProgressErrors' => $progress->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save skill progress. Please try again.'));
        }
        return $progress;
    }

    /**
     * @param $courseId
     * @param $activityId
     * @return array|\common\models\SkillActivity|\yii\db\ActiveRecord|\yii\db\T
     */
    private function findWritingActivity($courseId, $activityId)
    {
        $activity = SkillActivity::find()
                                 ->where([
                                     'id'     => $activityId,
                                     'skill'  => SkillActivity::SKILL_WRITING,
                                     'status' => SkillActivity::STATUS_ACTIVE,
                                 ])
                                 ->andWhere(['or', ['course_id' => null], ['course_id' => $courseId]])
                                 ->one();
        if ($activity === null) {
            throw new DomainException(Yii::t('app', 'Writing activity not found.'));
        }
        return $activity;
    }

    /**
     * @param $userId
     * @param $courseId
     * @return array|\common\models\Course|\yii\db\ActiveRecord|\yii\db\T
     */
    private function findEnrolledCourse($userId, $courseId)
    {
        $course = Course::find()
            ->alias('course')
            ->innerJoin(['enrollment' => UserCourse::tableName()], '[[enrollment]].[[course_id]] = [[course]].[[id]]')
            ->where(['course.id' => $courseId, 'enrollment.user_id' => $userId])
            ->one();
        if ($course === null) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }
        return $course;
    }

    /**
     * @param \common\models\SkillActivity $activity
     * @return array
     */
    private function decodeContent(SkillActivity $activity)
    {
        $content = json_decode($activity->content_json, true);
        if (!is_array($content)) {
            throw new DomainException(Yii::t('app', 'Practice activity content is invalid.'));
        }
        return $content;
    }

    /**
     * @param $text
     * @return int
     */
    private function countWords($text)
    {
        preg_match_all("/[a-z]+(?:'[a-z]+)?|\\d+(?:\\.\\d+)?/iu", (string)$text, $matches);
        return count($matches[0]);
    }

    /**
     * @param $value
     * @return string
     */
    private function encodeJson($value)
    {
        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($json === false) {
            throw new RuntimeException(Yii::t('app', 'Unable to encode writing practice data.'));
        }
        return $json;
    }
}
