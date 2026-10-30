<?php

namespace frontend\services;

use common\components\SrsService;
use common\models\GrammarAttempt;
use common\models\GrammarAttemptAnswer;
use common\models\GrammarLesson;
use common\models\GrammarLessonProgress;
use common\models\GrammarQuestion;
use common\models\GrammarTopic;
use common\models\GrammarTopicProgress;
use DomainException;
use RuntimeException;
use Throwable;
use Yii;

class GrammarLearningService
{
    /**
     * @param int|null $userId
     * @param string   $q
     * @param string   $group
     * @param string   $status
     * @param string   $scope
     * @return array
     */
    public function getCatalog(
        ?int   $userId,
        string $q = '',
        string $group = '',
        string $status = '',
        string $scope = 'full'
    ): array {
        $topics     = GrammarTopic::find()
                                  ->with([
                                      'lessons' => static function ($query) {
                                          $query->andWhere([
                                              'status'          => GrammarLesson::STATUS_PUBLISHED,
                                              'approval_status' => GrammarLesson::APPROVAL_APPROVED,
                                          ]);
                                      },
                                  ])
                                  ->where(['status' => GrammarTopic::STATUS_PUBLISHED])
                                  ->orderBy(['category_vi' => SORT_ASC, 'sort_order' => SORT_ASC, 'id' => SORT_ASC])
                                  ->all();
        $groupOrder = array_flip([
            'Nền tảng',
            'Các thì',
            'Câu hỏi và phủ định',
            'Động từ khuyết thiếu',
            'Danh từ và so sánh',
            'Câu phức',
        ]);
        usort($topics, static function (GrammarTopic $a, GrammarTopic $b) use ($groupOrder) {
            $groupCompare = ($groupOrder[$a->category_vi] ?? 99) <=> ($groupOrder[$b->category_vi] ?? 99);
            return $groupCompare !== 0 ? $groupCompare : (((int)$a->sort_order <=> (int)$b->sort_order) ?: ((int)$a->id <=> (int)$b->id));
        });
        $groupOptions = [];
        foreach ($topics as $topic) {
            $groupOptions[$topic->category_vi] = $topic->getLocalizedCategory();
        }

        $needle = self::normalizeSearchText($q);
        $scope  = in_array($scope, ['core', 'full'], true) ? $scope : 'full';
        $topics = array_values(array_filter($topics, static function (GrammarTopic $topic) use ($needle, $group) {
            if ($group !== '' && $topic->category_vi !== $group) {
                return false;
            }
            if ($needle !== '') {
                $haystack = implode(' ', [
                    $topic->name_vi,
                    $topic->name_en,
                    $topic->example,
                    $topic->category_vi,
                    $topic->category_en,
                    $topic->summary_vi,
                    $topic->summary_en,
                ]);
                return strpos(self::normalizeSearchText($haystack), $needle) !== false;
            }
            return true;
        }));

        $progress = [];
        if ($userId !== null && $topics) {
            $progress = GrammarTopicProgress::find()
                                            ->where([
                                                'user_id'  => $userId,
                                                'topic_id' => array_map(static function (GrammarTopic $topic) {
                                                    return $topic->id;
                                                }, $topics),
                                            ])
                                            ->orderBy(['updated_at' => SORT_DESC, 'id' => SORT_DESC])
                                            ->indexBy('topic_id')
                                            ->all();
        }
        $scopeCounts = [];
        foreach (['core', 'full'] as $scopeValue) {
            $scopeCounts[$scopeValue] = ['all' => 0, 'learning' => 0, 'review' => 0, 'new' => 0, 'mastered' => 0];
            foreach ($topics as $topic) {
                if ($scopeValue === 'core' && $topic->is_extended) {
                    continue;
                }
                $scopeCounts[$scopeValue]['all']++;
                $effective = isset($progress[$topic->id]) ? $progress[$topic->id]->getEffectiveStatus() : GrammarTopicProgress::STATUS_NEW;
                if ($effective === GrammarTopicProgress::STATUS_STRONG || $effective === GrammarTopicProgress::STATUS_MASTERED) {
                    $scopeCounts[$scopeValue]['mastered']++;
                } elseif (isset($scopeCounts[$scopeValue][$effective])) {
                    $scopeCounts[$scopeValue][$effective]++;
                }
            }
        }
        $counts         = $scopeCounts[$scope];
        $filteredTopics = $status === '' || $status === 'all' ? $topics : array_values(array_filter($topics,
            static function (GrammarTopic $topic) use ($status, $progress) {
                $effective = isset($progress[$topic->id]) ? $progress[$topic->id]->getEffectiveStatus() : GrammarTopicProgress::STATUS_NEW;
                return $status === 'mastered'
                    ? in_array($effective, [GrammarTopicProgress::STATUS_MASTERED, GrammarTopicProgress::STATUS_STRONG],
                        true)
                    : $effective === $status;
            }));
        $groups         = [];
        foreach ($filteredTopics as $topic) {
            $groups[$topic->category_vi][] = $topic;
        }
        $resumeProgress = null;
        $reviewProgress = null;
        foreach ($progress as $item) {
            if ($scope === 'core' && $item->topic !== null && $item->topic->is_extended) {
                continue;
            }
            $effectiveStatus = $item->getEffectiveStatus();
            if ($resumeProgress === null && $effectiveStatus === GrammarTopicProgress::STATUS_LEARNING) {
                $resumeProgress = $item;
            }
            if ($reviewProgress === null && $effectiveStatus === GrammarTopicProgress::STATUS_REVIEW) {
                $reviewProgress = $item;
            }
            if ($resumeProgress !== null && $reviewProgress !== null) {
                break;
            }
        }

        return [
            'topics'         => $filteredTopics,
            'groups'         => $groups,
            'progress'       => $progress,
            'counts'         => $counts,
            'scopeCounts'    => $scopeCounts,
            'stats'          => [
                'mastered' => $counts['mastered'],
                'total'    => $counts['all'],
                'learning' => $counts['learning'],
                'review'   => $counts['review'],
            ],
            'groupOptions'   => $groupOptions,
            'q'              => trim($q),
            'group'          => $group,
            'status'         => $status,
            'scope'          => $scope,
            'resumeProgress' => $resumeProgress,
            'reviewProgress' => $reviewProgress,
        ];
    }

    /**
     * @param string $value
     * @return string
     */
    public static function normalizeSearchText(string $value): string
    {
        $value = str_replace(['Đ', 'đ'], 'd', mb_strtolower(trim($value), 'UTF-8'));
        if (class_exists('Normalizer')) {
            $value = \Normalizer::normalize($value, \Normalizer::FORM_D) ?: $value;
            $value = preg_replace('/\p{Mn}+/u', '', $value) ?? $value;
        } else {
            $converted = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
            $value     = $converted === false ? $value : $converted;
        }
        return preg_replace('/\s+/u', ' ', $value) ?? $value;
    }

    public function getTopic(int $userId, string $slug): array
    {
        $topic = GrammarTopic::find()
                             ->with([
                                 'lessons' => static function ($query) {
                                     $query->andWhere([
                                         'status'          => GrammarLesson::STATUS_PUBLISHED,
                                         'approval_status' => GrammarLesson::APPROVAL_APPROVED,
                                     ]);
                                 },
                                 'prerequisite',
                             ])
                             ->where(['slug' => $slug, 'status' => GrammarTopic::STATUS_PUBLISHED])
                             ->one();
        if ($topic === null) {
            throw new DomainException(Yii::t('app', 'Grammar topic not found.'));
        }
        $lessonIds      = array_map(static function (GrammarLesson $lesson) {
            return $lesson->id;
        }, $topic->lessons);
        $lessonProgress = $lessonIds ? GrammarLessonProgress::find()
                                                            ->where(['user_id' => $userId, 'lesson_id' => $lessonIds])
                                                            ->indexBy('lesson_id')->all() : [];
        $topicProgress  = GrammarTopicProgress::findOne(['user_id' => $userId, 'topic_id' => $topic->id]);
        $relatedTopics  = GrammarTopic::find()
                                      ->where([
                                          'status'      => GrammarTopic::STATUS_PUBLISHED,
                                          'category_vi' => $topic->category_vi,
                                      ])
                                      ->andWhere(['<>', 'id', $topic->id])
                                      ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                                      ->limit(3)
                                      ->all();
        return compact('topic', 'lessonProgress', 'topicProgress', 'relatedTopics');
    }

    /**
     * @param int      $userId
     * @param int      $lessonId
     * @param int|null $requestedStep
     * @return array
     * @throws \yii\db\Exception
     */
    public function getLesson(int $userId, int $lessonId, ?int $requestedStep = null): array
    {
        $lesson = GrammarLesson::find()->with('topic')->where([
            'id'              => $lessonId,
            'status'          => GrammarLesson::STATUS_PUBLISHED,
            'approval_status' => GrammarLesson::APPROVAL_APPROVED,
        ])->one();
        if ($lesson === null || $lesson->topic === null || $lesson->topic->status !== GrammarTopic::STATUS_PUBLISHED) {
            throw new DomainException(Yii::t('app', 'Grammar lesson not found.'));
        }
        $progress = GrammarLessonProgress::findOne(['user_id' => $userId, 'lesson_id' => $lesson->id]);
        if ($progress === null) {
            $progress = new GrammarLessonProgress([
                'user_id'        => $userId,
                'lesson_id'      => $lesson->id,
                'current_step'   => 0,
                'last_viewed_at' => time(),
            ]);
            if (!$progress->save()) {
                throw new RuntimeException(Yii::t('app', 'Unable to start this grammar lesson.'));
            }
        } else {
            $progress->last_viewed_at = time();
            $progress->save(false, ['last_viewed_at', 'updated_at']);
        }
        $step = $requestedStep === null ? (int)$progress->current_step : max(0, min(5, $requestedStep));
        return ['lesson' => $lesson, 'progress' => $progress, 'step' => $step, 'content' => $lesson->getContent()];
    }

    /**
     * @param int  $userId
     * @param int  $lessonId
     * @param int  $step
     * @param bool $complete
     * @return \common\models\GrammarLessonProgress
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function saveLessonStep(int $userId, int $lessonId, int $step, bool $complete): GrammarLessonProgress
    {
        $lesson = GrammarLesson::findOne([
            'id'              => $lessonId,
            'status'          => GrammarLesson::STATUS_PUBLISHED,
            'approval_status' => GrammarLesson::APPROVAL_APPROVED,
        ]);
        if ($lesson === null) {
            throw new DomainException(Yii::t('app', 'Grammar lesson not found.'));
        }
        $progress                 = GrammarLessonProgress::findOne(['user_id' => $userId, 'lesson_id' => $lessonId])
            ?: new GrammarLessonProgress(['user_id' => $userId, 'lesson_id' => $lessonId]);
        $progress->current_step   = max(0, min(5, $step));
        $progress->last_viewed_at = time();
        if ($complete) {
            $progress->completed_at = time();
            $progress->current_step = 5;
        }
        $transaction = Yii::$app->db->beginTransaction();
        try {
            if (!$progress->save()) {
                throw new RuntimeException(Yii::t('app', 'Unable to save grammar lesson progress.'));
            }
            $this->refreshTopicLessonProgress($userId, (int)$lesson->topic_id);
            $transaction->commit();
        } catch (Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }
        return $progress;
    }

    /**
     * @param int      $userId
     * @param string   $topicSlug
     * @param string   $mode
     * @param int|null $retryAttemptId
     * @return array
     */
    public function getPractice(
        int    $userId,
        string $topicSlug,
        string $mode = GrammarAttempt::MODE_PRACTICE,
        ?int   $retryAttemptId = null
    ): array {
        $topicData = $this->getTopic($userId, $topicSlug);
        /** @var GrammarTopic $topic */
        $topic = $topicData['topic'];
        if ($retryAttemptId !== null) {
            $attempt = $this->getAttempt($userId, $retryAttemptId);
            if ((int)$attempt->topic_id !== (int)$topic->id) {
                throw new DomainException(Yii::t('app', 'Grammar attempt not found.'));
            }
            $questionIds = [];
            foreach ($attempt->answers as $answer) {
                if (!$answer->is_correct && $answer->question !== null) {
                    $questionIds[] = (int)$answer->question_id;
                }
            }
            $questionIds = array_values(array_unique($questionIds));
            if (!$questionIds) {
                throw new DomainException(Yii::t('app', 'This grammar attempt has no incorrect answers.'));
            }
            $questionMap = GrammarQuestion::find()->where([
                'id'              => $questionIds,
                'topic_id'        => $topic->id,
                'status'          => GrammarQuestion::STATUS_ACTIVE,
                'approval_status' => GrammarQuestion::APPROVAL_APPROVED,
            ])->indexBy('id')->all();
            $questions   = [];
            foreach ($questionIds as $questionId) {
                if (isset($questionMap[$questionId])) {
                    $questions[] = $questionMap[$questionId];
                }
            }
            if (count($questions) !== count($questionIds)) {
                throw new DomainException(Yii::t('app', 'The incorrect grammar questions are no longer available.'));
            }
            $mode = GrammarAttempt::MODE_REVIEW;
            return compact('topic', 'questions', 'mode');
        }
        $scope     = $mode === GrammarAttempt::MODE_TOPIC_TEST
            ? GrammarQuestion::SCOPE_TOPIC_TEST
            : ($mode === GrammarAttempt::MODE_REVIEW ? GrammarQuestion::SCOPE_REVIEW : GrammarQuestion::SCOPE_PRACTICE);
        $questions = GrammarQuestion::find()->where([
            'topic_id'        => $topic->id,
            'scope'           => [$scope, GrammarQuestion::SCOPE_PRACTICE],
            'status'          => GrammarQuestion::STATUS_ACTIVE,
            'approval_status' => GrammarQuestion::APPROVAL_APPROVED,
        ])->orderBy([
            'attempt_count' => SORT_ASC,
            'id'            => SORT_ASC,
        ])->limit($mode === GrammarAttempt::MODE_TOPIC_TEST ? 10 : 5)->all();
        if (!$questions) {
            throw new DomainException(Yii::t('app', 'This grammar topic does not have enough approved questions yet.'));
        }
        return compact('topic', 'questions', 'mode');
    }

    /**
     * @param int    $userId
     * @param string $topicSlug
     * @param array  $answers
     * @param string $mode
     * @param int    $durationSeconds
     * @param array  $expectedQuestionIds
     * @return \common\models\GrammarAttempt
     * @throws \Throwable
     * @throws \yii\db\Exception
     */
    public function submitPractice(
        int    $userId,
        string $topicSlug,
        array  $answers,
        string $mode,
        int    $durationSeconds,
        array  $expectedQuestionIds
    ): GrammarAttempt {
        $mode  = in_array($mode,
            [GrammarAttempt::MODE_PRACTICE, GrammarAttempt::MODE_TOPIC_TEST, GrammarAttempt::MODE_REVIEW], true)
            ? $mode
            : GrammarAttempt::MODE_PRACTICE;
        $topic = GrammarTopic::findOne(['slug' => $topicSlug, 'status' => GrammarTopic::STATUS_PUBLISHED]);
        if ($topic === null) {
            throw new DomainException(Yii::t('app', 'Grammar topic not found.'));
        }
        $questionIds         = array_values(array_unique(array_map('intval', array_keys($answers))));
        $expectedQuestionIds = array_values(array_unique(array_map('intval', $expectedQuestionIds)));
        sort($expectedQuestionIds);
        sort($questionIds);
        if ($questionIds !== $expectedQuestionIds) {
            throw new DomainException(Yii::t('app', 'Please answer every question in this grammar practice.'));
        }
        $questions = GrammarQuestion::find()->where([
            'id'              => $questionIds,
            'topic_id'        => $topic->id,
            'status'          => GrammarQuestion::STATUS_ACTIVE,
            'approval_status' => GrammarQuestion::APPROVAL_APPROVED,
        ])->indexBy('id')->all();
        if (!$questions || count($questions) !== count($questionIds)) {
            throw new DomainException(Yii::t('app', 'The submitted grammar questions are invalid.'));
        }
        $evaluator = new GrammarAnswerEvaluator();
        $results   = [];
        $correct   = 0;
        foreach ($questions as $question) {
            $answer    = $answers[$question->id] ?? '';
            $isCorrect = $evaluator->evaluate($question, $answer);
            $correct   += $isCorrect ? 1 : 0;
            $results[] = compact('question', 'answer', 'isCorrect');
        }
        $score       = (int)round(($correct / count($questions)) * 100);
        $transaction = Yii::$app->db->beginTransaction();
        try {
            $attempt = new GrammarAttempt([
                'user_id'          => $userId,
                'topic_id'         => $topic->id,
                'mode'             => $mode,
                'total_questions'  => count($questions),
                'correct_answers'  => $correct,
                'score'            => $score,
                'duration_seconds' => max(0, min(86400, $durationSeconds)),
                'completed_at'     => time(),
            ]);
            if (!$attempt->save()) {
                throw new RuntimeException(Yii::t('app', 'Unable to save grammar attempt.'));
            }
            foreach ($results as $result) {
                /** @var GrammarQuestion $question */
                $question    = $result['question'];
                $answerModel = new GrammarAttemptAnswer([
                    'attempt_id'  => $attempt->id,
                    'question_id' => $question->id,
                    'answer_json' => json_encode($result['answer'], JSON_UNESCAPED_UNICODE),
                    'is_correct'  => $result['isCorrect'],
                    'feedback'    => $question->getLocalizedExplanation(),
                    'created_at'  => time(),
                ]);
                if (!$answerModel->save()) {
                    throw new RuntimeException(Yii::t('app', 'Unable to save grammar answer.'));
                }
                $question->updateCounters(['attempt_count' => 1, 'correct_count' => $result['isCorrect'] ? 1 : 0]);
            }
            $this->updateTopicMastery($userId, $topic, $score);
            $transaction->commit();
            return $attempt;
        } catch (Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }
    }

    /**
     * @param int $userId
     * @param int $attemptId
     * @return \common\models\GrammarAttempt
     */
    public function getAttempt(int $userId, int $attemptId): GrammarAttempt
    {
        $attempt = GrammarAttempt::find()->with(['topic', 'answers.question'])->where([
            'id'      => $attemptId,
            'user_id' => $userId,
        ])->one();
        if ($attempt === null) {
            throw new DomainException(Yii::t('app', 'Grammar attempt not found.'));
        }
        return $attempt;
    }

    /**
     * @param int $userId
     * @param int $attemptId
     * @return array
     */
    public function getResultData(int $userId, int $attemptId): array
    {
        $attempt            = $this->getAttempt($userId, $attemptId);
        $lessons            = GrammarLesson::find()->where([
            'topic_id'        => $attempt->topic_id,
            'status'          => GrammarLesson::STATUS_PUBLISHED,
            'approval_status' => GrammarLesson::APPROVAL_APPROVED,
        ])->orderBy(['position' => SORT_ASC])->all();
        $completedLessonIds = GrammarLessonProgress::find()->select('lesson_id')->where([
            'user_id'   => $userId,
            'lesson_id' => array_map(static function (GrammarLesson $lesson) {
                return $lesson->id;
            }, $lessons),
        ])->andWhere(['not', ['completed_at' => null]])->column();
        $nextLesson         = null;
        foreach ($lessons as $lesson) {
            if (!in_array((string)$lesson->id, array_map('strval', $completedLessonIds), true)) {
                $nextLesson = $lesson;
                break;
            }
        }
        $nextTopic     = GrammarTopic::find()
                                     ->where([
                                         'status'      => GrammarTopic::STATUS_PUBLISHED,
                                         'category_vi' => $attempt->topic->category_vi,
                                     ])
                                     ->andWhere(['>', 'sort_order', $attempt->topic->sort_order])
                                     ->orderBy(['sort_order' => SORT_ASC, 'id' => SORT_ASC])
                                     ->one();
        $topicProgress = GrammarTopicProgress::findOne(['user_id' => $userId, 'topic_id' => $attempt->topic_id]);
        return compact('attempt', 'nextLesson', 'nextTopic', 'topicProgress');
    }

    /**
     * @param int $userId
     * @param int $topicId
     * @return void
     * @throws \yii\db\Exception
     */
    private function refreshTopicLessonProgress(int $userId, int $topicId): void
    {
        $lessonIds                   = GrammarLesson::find()->select('id')->where([
            'topic_id'        => $topicId,
            'status'          => GrammarLesson::STATUS_PUBLISHED,
            'approval_status' => GrammarLesson::APPROVAL_APPROVED,
        ])->column();
        $completed                   = $lessonIds ? GrammarLessonProgress::find()->where([
            'user_id'   => $userId,
            'lesson_id' => $lessonIds,
        ])->andWhere(['not', ['completed_at' => null]])->count() : 0;
        $progress                    = GrammarTopicProgress::findOne([
            'user_id'  => $userId,
            'topic_id' => $topicId,
        ]) ?: new GrammarTopicProgress(['user_id' => $userId, 'topic_id' => $topicId]);
        $progress->completed_lessons = (int)$completed;
        if ($progress->status === GrammarTopicProgress::STATUS_NEW) {
            $progress->status = GrammarTopicProgress::STATUS_LEARNING;
        }
        if (!$progress->save()) {
            throw new RuntimeException(Yii::t('app', 'Unable to update grammar topic progress.'));
        }
    }

    /**
     * @param int                         $userId
     * @param \common\models\GrammarTopic $topic
     * @param int                         $score
     * @return void
     * @throws \yii\db\Exception
     */
    private function updateTopicMastery(int $userId, GrammarTopic $topic, int $score): void
    {
        $progress                    = GrammarTopicProgress::findOne([
            'user_id'  => $userId,
            'topic_id' => $topic->id,
        ]) ?: new GrammarTopicProgress(['user_id' => $userId, 'topic_id' => $topic->id]);
        $lessonIds                   = GrammarLesson::find()->select('id')->where([
            'topic_id'        => $topic->id,
            'status'          => GrammarLesson::STATUS_PUBLISHED,
            'approval_status' => GrammarLesson::APPROVAL_APPROVED,
        ])->column();
        $completedLessons            = $lessonIds ? (int)GrammarLessonProgress::find()
                                                                              ->where([
                                                                                  'user_id'   => $userId,
                                                                                  'lesson_id' => $lessonIds,
                                                                              ])
                                                                              ->andWhere([
                                                                                  'not',
                                                                                  ['completed_at' => null],
                                                                              ])
                                                                              ->count() : 0;
        $progress->completed_lessons = $completedLessons;
        $hasCompletedTopic           = $lessonIds && $completedLessons === count($lessonIds);
        $isCorrect                   = $score >= 80;
        $reviewedAt                  = time();
        $currentStability            = (float)$progress->memory_stability;
        if ($currentStability <= 0) {
            $currentStability = SrsService::INITIAL_STABILITY_DAYS;
        }
        $srs                         = Yii::$app->srs->calculateNextReview(
            max(1, (int)$progress->mastery_level),
            $currentStability,
            $isCorrect,
            null,
            (int)$progress->correct_streak,
            $reviewedAt,
            (int)$progress->lapse_count
        );
        $progress->last_score        = $score;
        $progress->best_score        = max((int)$progress->best_score, $score);
        $progress->mastery_level     = $srs['level'];
        $progress->memory_stability  = $srs['memory_stability'];
        $progress->interval_days     = $srs['interval_days'];
        $progress->correct_streak    = $srs['correct_streak'];
        $progress->last_practiced_at = $reviewedAt;
        $progress->next_review_at    = $srs['next_review_at'];
        if (!$isCorrect) {
            $progress->lapse_count = (int)$progress->lapse_count + 1;
            $progress->status      = GrammarTopicProgress::STATUS_REVIEW;
        } elseif (!$hasCompletedTopic) {
            $progress->status = GrammarTopicProgress::STATUS_LEARNING;
        } elseif ($progress->correct_streak >= 3) {
            $progress->status = GrammarTopicProgress::STATUS_STRONG;
        } else {
            $progress->status = GrammarTopicProgress::STATUS_MASTERED;
        }
        if (!$progress->save()) {
            throw new RuntimeException(Yii::t('app', 'Unable to update grammar mastery.'));
        }
    }
}
