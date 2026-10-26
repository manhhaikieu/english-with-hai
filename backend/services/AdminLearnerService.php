<?php

namespace backend\services;

use common\models\AdminAuditLog;
use common\models\LearnerSkillProfile;
use common\models\SkillAttempt;
use common\models\SkillProgress;
use common\models\User;
use common\models\UserCourse;
use DomainException;
use RuntimeException;
use Yii;

class AdminLearnerService
{
    /**
     * @return int[]
     */
    public function getLearnerCounts()
    {
        return [
            'total'    => (int)User::find()->count(),
            'active'   => (int)User::find()->where(['status' => User::STATUS_ACTIVE])->count(),
            'disabled' => (int)User::find()->where(['<>', 'status', User::STATUS_ACTIVE])->count(),
            'admin'    => (int)User::find()->where(['is_admin' => 1])->count(),
            'learner'  => (int)User::find()->where(['is_admin' => 0])->count(),
        ];
    }

    /**
     * @param \common\models\User $user
     * @return array
     */
    public function getLearnerSummary(User $user)
    {
        return [
            'enrollments'   => UserCourse::find()->with(['course'])->where(['user_id' => $user->id])->orderBy(['created_at' => SORT_DESC])->all(),
            'profiles'      => LearnerSkillProfile::find()->with(['course'])->where(['user_id' => $user->id])->orderBy(['updated_at' => SORT_DESC])->all(),
            'attemptCount'  => (int)SkillAttempt::find()->where(['user_id' => $user->id])->count(),
            'progressCount' => (int)SkillProgress::find()->where(['user_id' => $user->id])->count(),
        ];
    }

    /**
     * @param \common\models\User $user
     * @param                     $locked
     * @return void
     * @throws \yii\db\Exception
     */
    public function setLocked(User $user, $locked)
    {
        if ((int)$user->id === (int)Yii::$app->user->id && $locked) {
            throw new DomainException(Yii::t('app', 'You cannot lock your own administrator account.'));
        }
        $previous     = (int)$user->status;
        $user->status = $locked ? User::STATUS_DELETED : User::STATUS_ACTIVE;
        if (!$user->save(false, ['status', 'updated_at'])) {
            throw new RuntimeException(Yii::t('app', 'Unable to update learner status.'));
        }
        AdminAuditLog::recordSafely($locked ? 'user_lock' : 'user_unlock', 'user', $user->id, [
            'previous_status' => $previous,
            'new_status'      => (int)$user->status,
        ]);
    }

    /**
     * @param \common\models\User $user
     * @param                     $active
     * @return void
     * @throws \yii\db\Exception
     */
    public function setActive(User $user, $active)
    {
        if ((int)$user->status === User::STATUS_DELETED) {
            throw new DomainException(Yii::t('app', 'Unblock this account before changing its status.'));
        }
        if ((int)$user->id === (int)Yii::$app->user->id && !$active) {
            throw new DomainException(Yii::t('app', 'You cannot deactivate your own administrator account.'));
        }
        $previous     = (int)$user->status;
        $user->status = $active ? User::STATUS_ACTIVE : User::STATUS_INACTIVE;
        if (!$user->save(false, ['status', 'updated_at'])) {
            throw new RuntimeException(Yii::t('app', 'Unable to update learner status.'));
        }
        AdminAuditLog::recordSafely($active ? 'user_activate' : 'user_deactivate', 'user', $user->id, [
            'previous_status' => $previous,
            'new_status'      => (int)$user->status,
        ]);
    }

    /**
     * @param \common\models\User $user
     * @param                     $isAdmin
     * @return void
     * @throws \yii\db\Exception
     */
    public function setAdmin(User $user, $isAdmin)
    {
        $isAdmin = (bool)$isAdmin;
        if (!$isAdmin && (int)$user->id === (int)Yii::$app->user->id) {
            throw new DomainException(Yii::t('app', 'You cannot revoke your own administrator access.'));
        }
        if (!$isAdmin && (bool)$user->is_admin && User::find()->where([
                'is_admin' => 1,
                'status'   => User::STATUS_ACTIVE,
            ])->count() <= 1) {
            throw new DomainException(Yii::t('app', 'The final active administrator cannot be revoked.'));
        }
        $previous       = (bool)$user->is_admin;
        $user->is_admin = $isAdmin;
        if (!$user->save(false, ['is_admin', 'updated_at'])) {
            throw new RuntimeException(Yii::t('app', 'Unable to update administrator access.'));
        }
        AdminAuditLog::recordSafely($isAdmin ? 'user_admin_grant' : 'user_admin_revoke', 'user', $user->id, [
            'previous_is_admin' => $previous,
            'new_is_admin'      => $isAdmin,
        ]);
    }

    /**
     * @param \common\models\SkillProgress $progress
     * @return \common\models\SkillProgress
     * @throws \yii\db\Exception
     */
    public function rebuildProgress(SkillProgress $progress)
    {
        $context                       = [
            'user_id'       => (int)$progress->user_id,
            'course_id'     => (int)$progress->course_id,
            'skill'         => (string)$progress->skill,
            'level'         => (string)$progress->level,
            'activity_type' => (string)$progress->activity_type,
        ];
        $query                         = SkillAttempt::find()->where($context);
        $latest                        = (clone $query)->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC])->one();
        $previous                      = [
            'attempt_count'       => (int)$progress->attempt_count,
            'completed_count'     => (int)$progress->completed_count,
            'current_activity_id' => $progress->current_activity_id === null ? null : (int)$progress->current_activity_id,
        ];
        $progress->attempt_count       = (int)$query->count();
        $progress->completed_count     = (int)(clone $query)->select('activity_id')->andWhere([
            'not',
            ['completed_at' => null],
        ])->distinct()->count();
        $progress->current_activity_id = $latest === null ? null : (int)$latest->activity_id;
        $progress->last_score          = $latest === null || $latest->score === null ? null : (int)$latest->score;
        $progress->last_practiced_at   = $latest === null ? null : (int)$latest->created_at;
        if (!$progress->save()) {
            throw new RuntimeException(Yii::t('app', 'Unable to rebuild learner progress.'));
        }
        AdminAuditLog::recordSafely('progress_rebuild', 'skill_progress', $progress->id, [
            'user_id'  => (int)$progress->user_id,
            'previous' => $previous,
            'rebuilt'  => [
                'attempt_count'       => (int)$progress->attempt_count,
                'completed_count'     => (int)$progress->completed_count,
                'current_activity_id' => $progress->current_activity_id === null ? null : (int)$progress->current_activity_id,
            ],
        ]);
        return $progress;
    }

    /**
     * @param $value
     * @return array|mixed
     */
    public function sanitizeMetadata($value)
    {
        if (!is_array($value)) {
            return $value;
        }
        $safe = [];
        foreach ($value as $key => $item) {
            if (is_string($key) && preg_match('/(?:^|_)(?:token|access_token|refresh_token|id_token|api_?key|secret|authorization|password|prompt|prompt_text)(?:$|_)/i',
                    $key)) {
                continue;
            }
            $safe[$key] = is_array($item) ? $this->sanitizeMetadata($item) : $item;
        }
        return $safe;
    }

    /**
     * @param $json
     * @param $sanitize
     * @return array|mixed
     */
    public function decodeJson($json, $sanitize = false)
    {
        $decoded = json_decode((string)$json, true);
        $decoded = is_array($decoded) ? $decoded : [];
        return $sanitize ? $this->sanitizeMetadata($decoded) : $decoded;
    }
}
