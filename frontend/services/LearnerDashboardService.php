<?php

namespace frontend\services;

use common\models\Course;
use common\models\LearnerError;
use common\models\LearnerSkillProfile;
use common\models\ReviewItem;
use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\SkillPreference;
use common\models\UserCourse;
use DomainException;
use RuntimeException;
use Throwable;
use Yii;
use yii\data\ActiveDataProvider;

class LearnerDashboardService
{
    private const RECENT_ATTEMPT_LIMIT    = 5;
    private const HISTORY_PAGE_SIZE       = 5;
    private const WEAK_SCORE_THRESHOLD    = 75;
    private const REVIEW_INTERVAL_SECONDS = 604800;

    /**
     * @param $userId
     * @param $courseId
     * @param $level
     * @return array
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function getDashboardData($userId, $courseId, $level = null)
    {
        $course = $this->findEnrolledCourse($userId, $courseId);
        if ($level !== null && !in_array($level, SkillActivity::getLevels(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice level.'));
        }
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $profiles = $this->refreshProfiles($userId, $courseId);
            $this->refreshReviewQueue($userId, $courseId, $profiles);
            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }

        $profileQuery = LearnerSkillProfile::find()
                                           ->where(['user_id' => $userId, 'course_id' => $courseId]);
        $reviewQuery  = ReviewItem::find()
                                  ->with(['activity'])
                                  ->where([
                                      'user_id'   => $userId,
                                      'course_id' => $courseId,
                                      'status'    => ReviewItem::STATUS_PENDING,
                                  ])
                                  ->andWhere(['<=', 'due_at', time()]);
        $errorQuery   = LearnerError::find()
                                    ->where(['user_id' => $userId, 'course_id' => $courseId]);
        if ($level !== null) {
            $profileQuery->andWhere(['level' => $level]);
            $reviewQuery->andWhere(['level' => $level]);
            $errorQuery->andWhere(['level' => $level]);
        }

        $profiles    = $profileQuery
            ->orderBy(['average_score' => SORT_ASC, 'skill' => SORT_ASC, 'level' => SORT_ASC])
            ->all();
        $reviewItems = $reviewQuery
            ->orderBy(['priority' => SORT_DESC, 'due_at' => SORT_ASC, 'id' => SORT_ASC])
            ->limit(6)
            ->all();
        $errors      = $errorQuery
            ->orderBy(['occurrence_count' => SORT_DESC, 'last_seen_at' => SORT_DESC])
            ->limit(5)
            ->all();

        return [
            'course'         => $course,
            'summary'        => $this->buildSummary($userId, $courseId, $level),
            'profiles'       => array_map([$this, 'formatProfile'], $profiles),
            'reviewItems'    => $reviewItems,
            'frequentErrors' => array_map([$this, 'formatError'], $errors),
            'recommendation' => $this->buildRecommendation($userId, $courseId, $profiles, $reviewItems, $level),
        ];
    }

    /**
     * @param $course
     * @param $message
     * @return array
     */
    public function getEmptyDashboardData($course = null, $message = null)
    {
        return [
            'course'         => $course,
            'summary'        => ['attemptCount'   => 0,
                                 'completedCount' => 0,
                                 'averageScore'   => null,
                                 'practiceDays'   => 0,
            ],
            'profiles'       => [],
            'reviewItems'    => [],
            'frequentErrors' => [],
            'recommendation' => null,
            'errorMessage'   => $message,
        ];
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $skill
     * @param $level
     * @return array
     */
    public function getHistoryData($userId, $courseId, $skill = null, $level = null)
    {
        $course = $this->findEnrolledCourse($userId, $courseId);
        if ($skill !== null && $skill !== '' && !in_array($skill, SkillActivity::getSkills(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice skill.'));
        }
        if ($level !== null && $level !== '' && !in_array($level, SkillActivity::getLevels(), true)) {
            throw new DomainException(Yii::t('app', 'Unsupported practice level.'));
        }

        $query = SkillAttempt::find()
                             ->with(['activity'])
                             ->where(['user_id' => $userId, 'course_id' => $courseId]);
        if ($skill) {
            $query->andWhere(['skill' => $skill]);
        }
        if ($level) {
            $query->andWhere(['level' => $level]);
        }
        $query->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);

        return [
            'course'       => $course,
            'courses'      => $this->findEnrolledCourses($userId),
            'skill'        => (string)$skill,
            'level'        => (string)$level,
            'skillOptions' => $this->getSkillOptions(),
            'levelOptions' => array_combine(SkillActivity::getLevels(), SkillActivity::getLevels()),
            'dataProvider' => new ActiveDataProvider([
                'query'      => $query,
                'pagination' => ['pageSize' => self::HISTORY_PAGE_SIZE],
            ]),
        ];
    }

    /**
     * @param $userId
     * @param $attemptId
     * @return array
     */
    public function getAttemptDetail($userId, $attemptId)
    {
        $attempt = SkillAttempt::find()
                               ->with(['activity', 'course', 'speakingAudio'])
                               ->where(['id' => $attemptId, 'user_id' => $userId])
                               ->one();
        if ($attempt === null) {
            throw new DomainException(Yii::t('app', 'Practice attempt not found.'));
        }
        $this->findEnrolledCourse($userId, (int)$attempt->course_id);

        return [
            'attempt'         => $attempt,
            'answer'          => $this->decodeJson((string)$attempt->answer_json),
            'feedback'        => $this->decodeJson((string)$attempt->feedback_json),
            'metadata'        => $this->decodeJson((string)$attempt->ai_metadata_json),
            'activityContent' => $attempt->activity === null
                ? []
                : $this->decodeJson((string)$attempt->activity->content_json),
            'skillLabel'      => $this->getSkillLabel((string)$attempt->skill),
        ];
    }

    /**
     * @param $userId
     * @param $reviewItemId
     * @return \common\models\ReviewItem
     * @throws \yii\db\Exception
     */
    public function completeReviewItem($userId, $reviewItemId)
    {
        $item = ReviewItem::findOne(['id' => $reviewItemId, 'user_id' => $userId]);
        if ($item === null) {
            throw new DomainException(Yii::t('app', 'Review item not found.'));
        }
        $this->findEnrolledCourse($userId, (int)$item->course_id);
        $item->status       = ReviewItem::STATUS_COMPLETED;
        $item->completed_at = time();
        $item->due_at       = time() + self::REVIEW_INTERVAL_SECONDS;
        if (!$item->save()) {
            throw new RuntimeException(Yii::t('app', 'Unable to update the review queue.'));
        }
        return $item;
    }

    /**
     * Pure calculation kept public so personalization rules can be regression tested.
     */
    public function calculateMetrics(array $attempts)
    {
        usort($attempts, static function ($left, $right) {
            return (int)($right['created_at'] ?? 0) <=> (int)($left['created_at'] ?? 0);
        });
        $scores         = [];
        $recentScores   = [];
        $completedCount = 0;
        $lastScore      = null;
        foreach ($attempts as $attempt) {
            if (($attempt['completed_at'] ?? null) !== null) {
                $completedCount++;
            }
            if (($attempt['score'] ?? null) === null) {
                continue;
            }
            $score    = max(0, min(100, (int)$attempt['score']));
            $scores[] = $score;
            if ($lastScore === null) {
                $lastScore = $score;
            }
            if (count($recentScores) < self::RECENT_ATTEMPT_LIMIT) {
                $recentScores[] = $score;
            }
        }
        $average       = $scores ? round(array_sum($scores) / count($scores), 2) : null;
        $recentAverage = $recentScores ? round(array_sum($recentScores) / count($recentScores), 2) : null;

        return [
            'attempt_count'        => count($attempts),
            'scored_attempt_count' => count($scores),
            'completed_count'      => $completedCount,
            'average_score'        => $average,
            'recent_average_score' => $recentAverage,
            'best_score'           => $scores ? max($scores) : null,
            'last_score'           => $lastScore,
            'trend'                => $average === null || $recentAverage === null ? null : round($recentAverage - $average,
                2),
            'proficiency_state'    => $this->resolveProficiencyState($average),
            'last_attempt_at'      => $attempts ? (int)($attempts[0]['created_at'] ?? 0) : null,
        ];
    }

    /**
     * @param $userId
     * @param $courseId
     * @return array
     * @throws \yii\db\Exception
     */
    private function refreshProfiles($userId, $courseId)
    {
        $rows    = SkillAttempt::find()
                               ->select(['skill', 'level', 'score', 'completed_at', 'created_at'])
                               ->where(['user_id' => $userId, 'course_id' => $courseId])
                               ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                               ->asArray()
                               ->all();
        $grouped = [];
        foreach ($rows as $row) {
            $grouped[$row['skill']][$row['level']][] = $row;
        }

        $profiles = [];
        foreach ($grouped as $skill => $levels) {
            foreach ($levels as $level => $attempts) {
                $context = ['user_id' => $userId, 'course_id' => $courseId, 'skill' => $skill, 'level' => $level];
                $profile = LearnerSkillProfile::findOne($context);
                if ($profile === null) {
                    $profile = new LearnerSkillProfile($context);
                }
                $profile->setAttributes($this->calculateMetrics($attempts));
                if (!$profile->save()) {
                    Yii::error(['learnerProfileErrors' => $profile->getErrors()], __METHOD__);
                    throw new RuntimeException(Yii::t('app', 'Unable to refresh your learning profile.'));
                }
                $profiles[] = $profile;
            }
        }
        return $profiles;
    }

    /**
     * @param       $userId
     * @param       $courseId
     * @param array $profiles
     * @return void
     * @throws \yii\db\Exception
     */
    private function refreshReviewQueue($userId, $courseId, array $profiles)
    {
        $now = time();
        ReviewItem::updateAll(
            ['status' => ReviewItem::STATUS_PENDING],
            [
                'and',
                ['user_id' => $userId, 'course_id' => $courseId, 'status' => ReviewItem::STATUS_COMPLETED],
                ['<=', 'due_at', $now],
            ]
        );

        $activeWeakKeys = [];
        foreach ($profiles as $profile) {
            if ($profile->average_score === null || (float)$profile->average_score >= self::WEAK_SCORE_THRESHOLD) {
                continue;
            }
            $sourceKey        = 'skill:' . $profile->skill . ':' . $profile->level;
            $activeWeakKeys[] = $sourceKey;
            $this->upsertReviewItem([
                'user_id'         => $userId,
                'course_id'       => $courseId,
                'skill'           => (string)$profile->skill,
                'level'           => (string)$profile->level,
                'source_type'     => ReviewItem::SOURCE_WEAK_SKILL,
                'source_id'       => (int)$profile->id,
                'source_key'      => $sourceKey,
                'activity_id'     => $this->findReviewActivityId($courseId, (string)$profile->skill,
                    (string)$profile->level),
                'last_attempt_id' => $this->findLatestAttemptId($userId, $courseId, (string)$profile->skill,
                    (string)$profile->level),
                'title'           => Yii::t('app', 'Strengthen {skill} at {level}', [
                    'skill' => $this->getSkillLabel((string)$profile->skill),
                    'level' => (string)$profile->level,
                ]),
                'reason'          => Yii::t('app',
                    'Your average is {score}/100. A short focused practice will help balance your skills.', [
                        'score' => (int)round((float)$profile->average_score),
                    ]),
                'priority'        => min(100,
                    60 + (self::WEAK_SCORE_THRESHOLD - (int)round((float)$profile->average_score))),
                'due_at'          => $now,
            ]);
        }

        $staleWeakQuery = ReviewItem::find()->where([
            'user_id'     => $userId,
            'course_id'   => $courseId,
            'source_type' => ReviewItem::SOURCE_WEAK_SKILL,
            'status'      => ReviewItem::STATUS_PENDING,
        ]);
        if ($activeWeakKeys) {
            $staleWeakQuery->andWhere(['not in', 'source_key', $activeWeakKeys]);
        }
        foreach ($staleWeakQuery->all() as $item) {
            $item->status       = ReviewItem::STATUS_COMPLETED;
            $item->completed_at = $now;
            $item->due_at       = $now + self::REVIEW_INTERVAL_SECONDS;
            $item->save(false);
        }

        $errors = LearnerError::find()
                              ->where(['user_id' => $userId, 'course_id' => $courseId])
                              ->all();
        foreach ($errors as $error) {
            $this->upsertReviewItem([
                'user_id'           => $userId,
                'course_id'         => $courseId,
                'skill'             => (string)$error->skill,
                'level'             => (string)$error->level,
                'source_type'       => ReviewItem::SOURCE_ERROR,
                'source_id'         => (int)$error->id,
                'source_key'        => 'error:' . (int)$error->id,
                'activity_id'       => $this->findReviewActivityId($courseId, (string)$error->skill,
                    (string)$error->level),
                'last_attempt_id'   => $error->last_attempt_id === null ? null : (int)$error->last_attempt_id,
                'title'             => Yii::t('app', 'Review: {category}', [
                    'category' => $this->getErrorLabel((string)$error->error_code, (string)$error->category),
                ]),
                'reason'            => Yii::t('app', '{message} This has appeared {count} time(s).', [
                    'message' => (string)$error->message,
                    'count'   => (int)$error->occurrence_count,
                ]),
                'priority'          => min(100, 55 + ((int)$error->occurrence_count * 8)),
                'due_at'            => $now,
                'source_updated_at' => (int)$error->last_seen_at,
            ]);
        }
    }

    /**
     * @param array $attributes
     * @return void
     * @throws \yii\db\Exception
     */
    private function upsertReviewItem(array $attributes)
    {
        $item            = ReviewItem::findOne([
            'user_id'    => $attributes['user_id'],
            'course_id'  => $attributes['course_id'],
            'source_key' => $attributes['source_key'],
        ]);
        $sourceUpdatedAt = (int)($attributes['source_updated_at'] ?? 0);
        unset($attributes['source_updated_at']);
        if ($item === null) {
            $item         = new ReviewItem();
            $item->status = ReviewItem::STATUS_PENDING;
        } elseif ($item->status === ReviewItem::STATUS_COMPLETED
                  && $sourceUpdatedAt > 0
                  && $sourceUpdatedAt > (int)$item->completed_at
        ) {
            $item->status       = ReviewItem::STATUS_PENDING;
            $item->completed_at = null;
        }

        $preserveSchedule = $item->status === ReviewItem::STATUS_COMPLETED && (int)$item->due_at > time();
        $dueAt            = $attributes['due_at'];
        unset($attributes['due_at']);
        $item->setAttributes($attributes);
        if (!$preserveSchedule) {
            $item->due_at = $dueAt;
        }
        if (!$item->save()) {
            Yii::error(['reviewItemErrors' => $item->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to update the review queue.'));
        }
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $level
     * @return array
     */
    private function buildSummary($userId, $courseId, $level = null)
    {
        $query = SkillAttempt::find()->where(['user_id' => $userId, 'course_id' => $courseId]);
        if ($level !== null) {
            $query->andWhere(['level' => $level]);
        }
        $average      = (clone $query)->andWhere(['not', ['score' => null]])->average('score');
        $practiceDays = (clone $query)
            ->select(new \yii\db\Expression('DATE(FROM_UNIXTIME([[created_at]]))'))
            ->distinct()
            ->count();
        return [
            'attemptCount'   => (int)(clone $query)->count(),
            'completedCount' => (int)(clone $query)->andWhere(['not', ['completed_at' => null]])->count(),
            'averageScore'   => $average === null ? null : (int)round((float)$average),
            'practiceDays'   => (int)$practiceDays,
        ];
    }

    /**
     * @param       $userId
     * @param       $courseId
     * @param array $profiles
     * @param array $reviewItems
     * @param       $selectedLevel
     * @return array
     */
    private function buildRecommendation($userId, $courseId, array $profiles, array $reviewItems, $selectedLevel = null)
    {
        if ($reviewItems) {
            $item = $reviewItems[0];
            $highlightText = '';
            if ($item->source_type === ReviewItem::SOURCE_ERROR && $item->source_id !== null) {
                $error = LearnerError::findOne([
                    'id'        => (int)$item->source_id,
                    'user_id'   => $userId,
                    'course_id' => $courseId,
                ]);
                if ($error !== null) {
                    $highlightText = $this->formatError($error)['sampleText'];
                }
            }
            return [
                'skill'         => (string)$item->skill,
                'level'         => (string)$item->level,
                'title'         => (string)$item->title,
                'reason'        => (string)$item->reason,
                'highlightText' => $highlightText,
                'activityId'    => $item->activity_id === null ? null : (int)$item->activity_id,
                'source'        => 'review_queue',
            ];
        }

        $attemptsBySkill = array_fill_keys(SkillActivity::getSkills(), 0);
        foreach ($profiles as $profile) {
            $attemptsBySkill[$profile->skill] += (int)$profile->attempt_count;
        }
        asort($attemptsBySkill);
        $skill      = (string)array_key_first($attemptsBySkill);
        $preference = SkillPreference::findOne(['user_id' => $userId, 'course_id' => $courseId, 'skill' => $skill]);
        $level      = $selectedLevel ?? ($preference === null ? 'A1' : (string)$preference->level);
        return [
            'skill'         => $skill,
            'level'         => $level,
            'title'         => Yii::t('app', 'Start with {skill} today', ['skill' => $this->getSkillLabel($skill)]),
            'reason'        => Yii::t('app', 'This is your least-practiced skill in the selected course.'),
            'highlightText' => '',
            'activityId'    => $this->findReviewActivityId($courseId, $skill, $level),
            'source'        => 'least_practiced',
        ];
    }

    /**
     * @param \common\models\LearnerSkillProfile $profile
     * @return array
     */
    private function formatProfile(LearnerSkillProfile $profile)
    {
        return [
            'id'                 => (int)$profile->id,
            'skill'              => (string)$profile->skill,
            'skillLabel'         => $this->getSkillLabel((string)$profile->skill),
            'level'              => (string)$profile->level,
            'attemptCount'       => (int)$profile->attempt_count,
            'completedCount'     => (int)$profile->completed_count,
            'averageScore'       => $profile->average_score === null ? null : (int)round((float)$profile->average_score),
            'recentAverageScore' => $profile->recent_average_score === null ? null : (int)round((float)$profile->recent_average_score),
            'bestScore'          => $profile->best_score === null ? null : (int)$profile->best_score,
            'lastScore'          => $profile->last_score === null ? null : (int)$profile->last_score,
            'trend'              => $profile->trend === null ? null : (float)$profile->trend,
            'state'              => (string)$profile->proficiency_state,
            'stateLabel'         => $this->getStateLabel((string)$profile->proficiency_state),
            'lastAttemptAt'      => $profile->last_attempt_at === null ? null : (int)$profile->last_attempt_at,
        ];
    }

    /**
     * @param \common\models\LearnerError $error
     * @return array
     */
    private function formatError(LearnerError $error)
    {
        $sampleText = trim((string)$error->sample_text);
        if ($sampleText === '') {
            $sampleText = $this->extractFocusText((string)$error->message, (string)$error->category);
        }
        return [
            'id'              => (int)$error->id,
            'skill'           => (string)$error->skill,
            'level'           => (string)$error->level,
            'code'            => (string)$error->error_code,
            'categoryLabel'   => $this->getErrorCategoryLabel((string)$error->category),
            'label'           => $this->getErrorLabel((string)$error->error_code, (string)$error->category),
            'message'         => (string)$error->message,
            'sampleText'      => $sampleText,
            'correction'      => trim((string)$error->correction),
            'occurrenceCount' => (int)$error->occurrence_count,
        ];
    }

    /**
     * @param $message
     * @param $category
     * @return string
     */
    private function extractFocusText($message, $category)
    {
        if ($category !== 'vocabulary') {
            return '';
        }
        if (!preg_match('/:\s*([^.!?\n]+)/u', (string)$message, $matches)) {
            return '';
        }
        return trim((string)$matches[1], " \t\n\r\0\x0B\"'“”‘’");
    }

    /**
     * @param $errorCode
     * @param $category
     * @return mixed|string
     */
    private function getErrorLabel($errorCode, $category)
    {
        $labels = [
            'mechanics.capitalization'       => Yii::t('app', 'Sentence capitalization'),
            'mechanics.punctuation'          => Yii::t('app', 'Ending punctuation'),
            'mechanics.spelling'             => Yii::t('app', 'Spelling'),
            'grammar.repeated_word'          => Yii::t('app', 'Repeated word'),
            'grammar.subject_verb_agreement' => Yii::t('app', 'Subject–verb agreement'),
            'coherence.word_order'           => Yii::t('app', 'Word order'),
            'coherence.word_count_short'     => Yii::t('app', 'Writing length'),
        ];
        if (isset($labels[$errorCode])) {
            return $labels[$errorCode];
        }

        $parts = explode('.', $errorCode, 2);
        $issue = $parts[1] ?? '';
        if ($issue === '' || $issue === 'general') {
            return $this->getErrorCategoryLabel($category);
        }
        return ucwords(str_replace('_', ' ', $issue));
    }

    /**
     * @param $category
     * @return mixed|string
     */
    private function getErrorCategoryLabel($category)
    {
        $labels = [
            'meaning'     => Yii::t('app', 'Meaning'),
            'grammar'     => Yii::t('app', 'Grammar'),
            'vocabulary'  => Yii::t('app', 'Vocabulary'),
            'naturalness' => Yii::t('app', 'Naturalness'),
            'coherence'   => Yii::t('app', 'Coherence'),
            'mechanics'   => Yii::t('app', 'Writing mechanics'),
        ];
        return $labels[$category] ?? ucfirst($category);
    }

    /**
     * @param $average
     * @return string
     */
    private function resolveProficiencyState($average)
    {
        if ($average === null) {
            return LearnerSkillProfile::STATE_NEW;
        }
        if ($average < 60) {
            return LearnerSkillProfile::STATE_FOCUS;
        }
        if ($average < 80) {
            return LearnerSkillProfile::STATE_BUILDING;
        }
        return LearnerSkillProfile::STATE_STRONG;
    }

    /**
     * @param $courseId
     * @param $skill
     * @param $level
     * @return int|null
     */
    private function findReviewActivityId($courseId, $skill, $level)
    {
        $id = SkillActivity::find()
                           ->select('id')
                           ->where(['skill' => $skill, 'level' => $level, 'status' => SkillActivity::STATUS_ACTIVE])
                           ->andWhere(['or', ['course_id' => $courseId], ['course_id' => null]])
                           ->orderBy(['course_id' => SORT_DESC, 'id' => SORT_ASC])
                           ->scalar();
        return $id === false ? null : (int)$id;
    }

    /**
     * @param $userId
     * @param $courseId
     * @param $skill
     * @param $level
     * @return int|null
     */
    private function findLatestAttemptId($userId, $courseId, $skill, $level)
    {
        $id = SkillAttempt::find()
                          ->select('id')
                          ->where(['user_id'   => $userId,
                                   'course_id' => $courseId,
                                   'skill'     => $skill,
                                   'level'     => $level,
                          ])
                          ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])
                          ->scalar();
        return $id === false ? null : (int)$id;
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
     * @param $userId
     * @return array|array[]|\common\models\Course[]|\yii\db\ActiveRecord[]|\yii\db\T[]
     */
    private function findEnrolledCourses($userId)
    {
        return Course::find()
                     ->alias('course')
                     ->innerJoin(['enrollment' => UserCourse::tableName()],
                         '[[enrollment]].[[course_id]] = [[course]].[[id]]')
                     ->where(['enrollment.user_id' => $userId])
                     ->orderBy(['course.id' => SORT_ASC])
                     ->all();
    }

    /**
     * @param $json
     * @return array
     */
    private function decodeJson($json)
    {
        if ($json === '') {
            return [];
        }
        $decoded = json_decode($json, true);
        return is_array($decoded) ? $decoded : [];
    }

    /**
     * @return array
     */
    private function getSkillOptions()
    {
        $options = [];
        foreach (SkillActivity::getSkills() as $skill) {
            $options[$skill] = $this->getSkillLabel($skill);
        }
        return $options;
    }

    /**
     * @param $skill
     * @return mixed|string
     */
    private function getSkillLabel($skill)
    {
        $labels = [
            SkillActivity::SKILL_READING   => Yii::t('app', 'Reading'),
            SkillActivity::SKILL_LISTENING => Yii::t('app', 'Listening'),
            SkillActivity::SKILL_WRITING   => Yii::t('app', 'Writing'),
            SkillActivity::SKILL_SPEAKING  => Yii::t('app', 'Speaking'),
        ];
        return $labels[$skill] ?? ucfirst($skill);
    }

    /**
     * @param $state
     * @return mixed
     */
    private function getStateLabel($state)
    {
        $labels = [
            LearnerSkillProfile::STATE_NEW      => Yii::t('app', 'New'),
            LearnerSkillProfile::STATE_FOCUS    => Yii::t('app', 'Needs focus'),
            LearnerSkillProfile::STATE_BUILDING => Yii::t('app', 'Building'),
            LearnerSkillProfile::STATE_STRONG   => Yii::t('app', 'Strong'),
        ];
        return $labels[$state] ?? $state;
    }
}
