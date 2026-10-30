<?php

namespace frontend\models;

use common\models\Course;
use common\models\ReviewLog;
use common\models\UserCourse;
use common\models\UserWordProgress;
use DateTimeImmutable;
use DateTimeZone;
use Yii;
use yii\base\Model;
use yii\db\Expression;
use yii\db\Query;

final class DashboardViewModel extends Model
{
    private int $userId;

    /**
     * @param int $userId
     * @param     $config
     */
    public function __construct(int $userId, $config = [])
    {
        $this->userId = $userId;
        parent::__construct($config);
    }

    /**
     * @return array
     */
    public function getViewData(): array
    {
        return [
            'courseStats'       => $this->getCourseStats(),
            'totalLearnedWords' => $this->getTotalLearnedWords(),
            'streakDays'        => $this->getStreakDays(),
        ];
    }

    /**
     * @return array
     */
    private function getCourseStats(): array
    {
        $courseIds = UserCourse::find()
                               ->select('course_id')
                               ->where(['user_id' => $this->userId])
                               ->column();

        if (empty($courseIds)) {
            return [];
        }

        $courses = Course::find()
                         ->where(['id' => $courseIds])
                         ->indexBy('id')
                         ->all();

        $levelRows = UserWordProgress::find()
                                     ->select(['course_id', 'level', 'total' => new Expression('COUNT(*)')])
                                     ->where(['user_id' => $this->userId, 'course_id' => $courseIds])
                                     ->groupBy(['course_id', 'level'])
                                     ->asArray()
                                     ->all();

        $levelsByCourse = [];
        foreach ($levelRows as $row) {
            $levelsByCourse[(int)$row['course_id']][(int)$row['level']] = (int)$row['total'];
        }

        $dueRows = UserWordProgress::find()
                                   ->select(['course_id', 'total' => new Expression('COUNT(*)')])
                                   ->where(['user_id' => $this->userId, 'course_id' => $courseIds])
                                   ->andWhere(['<=', 'next_review_at', time()])
                                   ->groupBy('course_id')
                                   ->asArray()
                                   ->all();

        $dueByCourse = [];
        foreach ($dueRows as $row) {
            $dueByCourse[(int)$row['course_id']] = (int)$row['total'];
        }

        $wordCountRows = (new Query())
            ->select(['course_id', 'total' => new Expression('COUNT(*)')])
            ->from('{{%course_word}}')
            ->where(['course_id' => $courseIds])
            ->groupBy('course_id')
            ->all();

        $wordCountByCourse = [];
        foreach ($wordCountRows as $row) {
            $wordCountByCourse[(int)$row['course_id']] = (int)$row['total'];
        }

        $courseStats = [];
        foreach ($courses as $courseId => $course) {
            $levels = array_fill(1, 5, 0);
            foreach ($levelsByCourse[$courseId] ?? [] as $level => $count) {
                $levels[$level] = $count;
            }

            $courseStats[$courseId] = [
                'course'   => $course,
                'levels'   => $levels,
                'dueCount' => $dueByCourse[$courseId] ?? 0,
                'totalWordCount' => $wordCountByCourse[$courseId] ?? 0,
            ];
        }

        return $courseStats;
    }

    /**
     * @return int
     */
    private function getTotalLearnedWords(): int
    {
        return (int) UserWordProgress::find()
            ->where(['user_id' => $this->userId])
            ->count();
    }

    /**
     * @return int
     * @throws \DateInvalidTimeZoneException
     */
    private function getStreakDays(): int
    {
        $timestamps = ReviewLog::find()
            ->select('reviewed_at')
            ->where(['user_id' => $this->userId])
            ->andWhere(['>=', 'reviewed_at', time() - 370 * 86400])
            ->orderBy(['reviewed_at' => SORT_DESC])
            ->column();

        if (empty($timestamps)) {
            return 0;
        }

        $timezone = new DateTimeZone(Yii::$app->timeZone);
        $activeDays = [];
        foreach ($timestamps as $timestamp) {
            $reviewedAt = (new DateTimeImmutable('@' . (int) $timestamp))->setTimezone($timezone);
            $activeDays[$reviewedAt->format('Y-m-d')] = true;
        }

        $cursor = new DateTimeImmutable('today', $timezone);
        if (!isset($activeDays[$cursor->format('Y-m-d')])) {
            $cursor = $cursor->modify('-1 day');
            if (!isset($activeDays[$cursor->format('Y-m-d')])) {
                return 0;
            }
        }

        $streak = 0;
        while (isset($activeDays[$cursor->format('Y-m-d')])) {
            $streak++;
            $cursor = $cursor->modify('-1 day');
        }

        return $streak;
    }
}
