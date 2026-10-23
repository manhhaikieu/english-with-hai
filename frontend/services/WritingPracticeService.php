<?php

namespace frontend\services;

use common\components\EnglishFrequencyService;
use common\components\WritingEvaluationService;
use common\models\UserCourse;
use common\models\Word;
use common\models\WritingAttempt;
use common\models\WritingProgress;
use DomainException;
use RuntimeException;
use Yii;

/**
 * Provides writing exercises, course progress, and submission evaluation.
 */
class WritingPracticeService
{
    /**
     * @param int $userId
     * @return int|null
     */
    public function findDefaultCourseId($userId)
    {
        $courseId = UserCourse::find()
            ->alias('enrollment')
            ->select('enrollment.course_id')
            ->innerJoin('{{%course_word}} courseWord', 'courseWord.course_id = enrollment.course_id')
            ->innerJoin('{{%word}} word', 'word.id = courseWord.word_id')
            ->where(['enrollment.user_id' => $userId])
            ->andWhere(['not', ['word.example' => null]])
            ->andWhere(['<>', 'word.example', ''])
            ->andWhere(['not', ['word.example_translation' => null]])
            ->andWhere(['<>', 'word.example_translation', ''])
            ->orderBy(['enrollment.course_id' => SORT_ASC])
            ->scalar();

        return $courseId === false ? null : (int)$courseId;
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @return bool
     */
    public function isEnrolled($userId, $courseId)
    {
        return UserCourse::find()
            ->where(['user_id' => $userId, 'course_id' => $courseId])
            ->exists();
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @return array
     */
    public function getCourseData($userId, $courseId)
    {
        $frequencyService = new EnglishFrequencyService();
        $words            = $frequencyService
            ->applyPriority($this->findExerciseQuery($courseId))
            ->all();
        $wordIds          = array_map(static function ($word) {
            return (int)$word->id;
        }, $words);
        $exerciseMetadata = $frequencyService->getMetadataByWordIds($wordIds);
        $levelCounts      = [];
        foreach ($words as $word) {
            $level = $exerciseMetadata[(int)$word->id]['level'];
            $levelCounts[$level]              = ($levelCounts[$level] ?? 0) + 1;
        }

        $completedWordIds = WritingAttempt::find()
            ->select('word_id')
            ->where(['user_id' => $userId, 'course_id' => $courseId])
            ->andWhere(['>=', 'score', WritingAttempt::COMPLETION_SCORE])
            ->distinct()
            ->column();
        $completedWordIds = array_map('intval', $completedWordIds);
        $currentWordId    = WritingProgress::find()
            ->select('current_word_id')
            ->where(['user_id' => $userId, 'course_id' => $courseId])
            ->scalar();
        $currentWordId = $currentWordId === false ? null : (int)$currentWordId;

        return [
            'words'            => $words,
            'exerciseMetadata' => $exerciseMetadata,
            'levelCounts'      => $levelCounts,
            'completedWordIds' => $completedWordIds,
            'initialIndex'     => WritingProgress::resolveInitialIndex(
                $wordIds,
                $completedWordIds,
                $currentWordId
            ),
            'attemptCount'     => (int)WritingAttempt::find()
                ->where(['user_id' => $userId, 'course_id' => $courseId])
                ->count(),
        ];
    }

    /**
     * @param int    $userId
     * @param int    $courseId
     * @param int    $wordId
     * @param string $answer
     * @return array
     */
    public function evaluate($userId, $courseId, $wordId, $answer)
    {
        if (!$this->isEnrolled($userId, $courseId)) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        $word = $this->findExerciseQuery($courseId)
            ->andWhere(['word.id' => $wordId])
            ->one();
        if (!$word) {
            throw new DomainException(Yii::t('app', 'Writing exercise not found.'));
        }

        $metadata = (new EnglishFrequencyService())->getMetadataByWordIds([(int)$word->id]);
        $level    = $metadata[(int)$word->id]['level'] ?? null;
        $feedback = (new WritingEvaluationService())->evaluate(
            (string)$word->example_translation,
            (string)$word->example,
            $answer,
            (string)$word->word,
            $level
        );
        $attempt  = new WritingAttempt([
            'user_id'           => $userId,
            'course_id'         => $courseId,
            'word_id'           => $wordId,
            'answer'            => $answer,
            'score'             => $feedback['score'],
            'status'            => $feedback['status'],
            'strengths'         => json_encode($feedback['strengths'], JSON_UNESCAPED_UNICODE),
            'improvements'      => json_encode($feedback['improvements'], JSON_UNESCAPED_UNICODE),
            'evaluation_source' => $feedback['evaluationSource'],
            'subscores'         => $feedback['subscores']
                ? json_encode($feedback['subscores'], JSON_UNESCAPED_UNICODE)
                : null,
            'ai_provider'       => $feedback['provider'],
            'ai_model'          => $feedback['model'],
            'prompt_version'    => $feedback['promptVersion'],
            'latency_ms'        => $feedback['latencyMs'],
            'request_id'        => $feedback['requestId'],
        ]);

        $transaction = WritingAttempt::getDb()->beginTransaction();
        try {
            if (!$attempt->save()) {
                Yii::error(['writingAttemptErrors' => $attempt->getErrors()], __METHOD__);
                throw new RuntimeException(Yii::t('app', 'Unable to save your writing result. Please try again.'));
            }

            $this->persistPosition($userId, $courseId, $wordId);
            $transaction->commit();
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            throw $exception;
        }

        return [
            'score'           => $feedback['score'],
            'status'          => $feedback['status'],
            'statusLabel'     => WritingAttempt::getStatusLabel($feedback['status']),
            'strengths'       => $feedback['strengths'],
            'improvements'    => $feedback['improvements'],
            'completed'       => $feedback['score'] >= WritingAttempt::COMPLETION_SCORE,
        ];
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param int $wordId
     * @return void
     */
    public function savePosition($userId, $courseId, $wordId)
    {
        if (!$this->isEnrolled($userId, $courseId)) {
            throw new DomainException(Yii::t('app', 'You must enroll in the course before learning.'));
        }

        if (!$this->findExerciseQuery($courseId)->andWhere(['word.id' => $wordId])->exists()) {
            throw new DomainException(Yii::t('app', 'Writing exercise not found.'));
        }

        $this->persistPosition($userId, $courseId, $wordId);
    }

    /**
     * @param int $userId
     * @param int $courseId
     * @param int $wordId
     * @return void
     */
    private function persistPosition($userId, $courseId, $wordId)
    {
        $progress = WritingProgress::findOne([
            'user_id'   => $userId,
            'course_id' => $courseId,
        ]);
        if ($progress === null) {
            $progress = new WritingProgress([
                'user_id'   => $userId,
                'course_id' => $courseId,
            ]);
        }

        $progress->current_word_id = $wordId;
        if (!$progress->save()) {
            Yii::error(['writingProgressErrors' => $progress->getErrors()], __METHOD__);
            throw new RuntimeException(Yii::t('app', 'Unable to save writing progress. Please try again.'));
        }
    }

    /**
     * @param int $courseId
     * @return \yii\db\ActiveQuery
     */
    private function findExerciseQuery($courseId)
    {
        return Word::find()
            ->alias('word')
            ->innerJoin(['courseWord' => '{{%course_word}}'], '[[courseWord]].[[word_id]] = [[word]].[[id]]')
            ->where(['courseWord.course_id' => $courseId])
            ->andWhere(['not', ['word.example' => null]])
            ->andWhere(['<>', 'word.example', ''])
            ->andWhere(['not', ['word.example_translation' => null]])
            ->andWhere(['<>', 'word.example_translation', '']);
    }
}
