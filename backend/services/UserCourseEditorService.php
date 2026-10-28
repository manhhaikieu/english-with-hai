<?php

namespace backend\services;

use common\models\Course;
use common\models\User;
use common\models\UserCourse;

/** Supplies read-only choices and enrollment markers for the editor. */
class UserCourseEditorService
{
    /**
     * @param int $currentEnrollmentId
     * @return array
     */
    public function getEditorData(int $currentEnrollmentId): array
    {
        $learners = User::find()
                        ->where([
                            'status'   => [User::STATUS_ACTIVE, User::STATUS_INACTIVE],
                            'is_admin' => false,
                        ])
                        ->orderBy(['username' => SORT_ASC, 'id' => SORT_ASC])
                        ->all();
        $courses  = Course::find()->orderBy(['title' => SORT_ASC, 'id' => SORT_ASC])->all();
        $rows     = UserCourse::find()
                              ->select(['user_id', 'course_id'])
                              ->where(['<>', 'id', $currentEnrollmentId])
                              ->asArray()
                              ->all();

        $enrolledCourseIdsByUser = [];
        foreach ($rows as $row) {
            $enrolledCourseIdsByUser[(int)$row['user_id']][] = (int)$row['course_id'];
        }

        return compact('learners', 'courses', 'enrolledCourseIdsByUser');
    }
}
