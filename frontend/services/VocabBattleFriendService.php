<?php

namespace frontend\services;

use common\models\User;
use common\models\UserFriendship;
use common\models\VocabBattleParticipant;
use common\models\VocabBattleProfile;
use DomainException;
use Yii;
use yii\db\Query;

class VocabBattleFriendService
{
    /**
     * @param $userId
     * @return array
     */
    public function getPageData($userId)
    {
        $userId    = (int)$userId;
        $relations = UserFriendship::find()
                                   ->where(['or', ['user_low_id' => $userId], ['user_high_id' => $userId]])
                                   ->orderBy(['updated_at' => SORT_DESC])->all();
        $friends   = [];
        $incoming  = [];
        $outgoing  = [];
        foreach ($relations as $relation) {
            $other = $this->userSummary($relation->otherUserId($userId), $userId);
            if (!$other) {
                continue;
            }
            $other['relationId'] = (int)$relation->id;
            if ($relation->status === UserFriendship::STATUS_ACCEPTED) {
                $friends[] = $other;
            } elseif ((int)$relation->requested_by === $userId) {
                $outgoing[] = $other;
            } else {
                $incoming[] = $other;
            }
        }
        $current = User::findOne($userId);
        return [
            'friends'   => $friends,
            'incoming'  => $incoming,
            'outgoing'  => $outgoing,
            'friendIds' => array_map(static function ($friend) {
                return (int)$friend['id'];
            }, $friends),
            'nickname'  => $current ? (string)$current->username : '',
        ];
    }

    /**
     * @param $userId
     * @return array
     */
    public function friendshipCounts($userId)
    {
        $data = $this->getPageData($userId);
        return ['friends' => count($data['friends']), 'incoming' => count($data['incoming'])];
    }

    /**
     * @param $userId
     * @param $nickname
     * @return array|null
     */
    public function searchByNickname($userId, $nickname)
    {
        $nickname = trim((string)$nickname);
        if ($nickname === '') {
            return null;
        }
        $user = User::find()->where(['username' => $nickname, 'status' => User::STATUS_ACTIVE])->one();
        if (!$user || (int)$user->id === (int)$userId) {
            return null;
        }
        $result = $this->userSummary((int)$user->id, (int)$userId);
        [$low, $high] = UserFriendship::pair($userId, $user->id);
        $relation                 = UserFriendship::findOne(['user_low_id' => $low, 'user_high_id' => $high]);
        $result['relationStatus'] = $relation ? (string)$relation->status : null;
        $result['requestedByMe']  = $relation && (int)$relation->requested_by === (int)$userId;
        return $result;
    }

    /**
     * @param $userId
     * @param $action
     * @param $targetUserId
     * @param $relationId
     * @return \common\models\UserFriendship|null
     * @throws \Throwable
     * @throws \yii\db\Exception
     * @throws \yii\db\StaleObjectException
     */
    public function act($userId, $action, $targetUserId = null, $relationId = null)
    {
        $userId = (int)$userId;
        if ($action === 'send') {
            return $this->send($userId, (int)$targetUserId);
        }
        $relation = UserFriendship::findOne((int)$relationId);
        if (!$relation || !in_array($userId, [(int)$relation->user_low_id, (int)$relation->user_high_id], true)) {
            throw new DomainException(Yii::t('app', 'The friend request does not exist.'));
        }
        if ($action === 'accept') {
            if ((int)$relation->requested_by === $userId || $relation->status !== UserFriendship::STATUS_PENDING) {
                throw new DomainException(Yii::t('app', 'You cannot accept this friend request.'));
            }
            $relation->status = UserFriendship::STATUS_ACCEPTED;
            $relation->save(false);
            return $relation;
        }
        if ($action === 'decline' || $action === 'cancel' || $action === 'remove') {
            if ($action === 'decline' && ($relation->status !== UserFriendship::STATUS_PENDING || (int)$relation->requested_by === $userId)) {
                throw new DomainException(Yii::t('app', 'You cannot decline this friend request.'));
            }
            if ($action === 'cancel' && ($relation->status !== UserFriendship::STATUS_PENDING || (int)$relation->requested_by !== $userId)) {
                throw new DomainException(Yii::t('app', 'You cannot cancel this friend request.'));
            }
            if ($action === 'remove' && $relation->status !== UserFriendship::STATUS_ACCEPTED) {
                throw new DomainException(Yii::t('app', 'The friendship is invalid.'));
            }
            $relation->delete();
            return null;
        }
        throw new DomainException(Yii::t('app', 'Invalid friend action.'));
    }

    /**
     * @param $firstUserId
     * @param $secondUserId
     * @return bool
     */
    public function areFriends($firstUserId, $secondUserId)
    {
        [$low, $high] = UserFriendship::pair($firstUserId, $secondUserId);
        return UserFriendship::find()->where([
            'user_low_id'  => $low,
            'user_high_id' => $high,
            'status'       => UserFriendship::STATUS_ACCEPTED,
        ])->exists();
    }

    /**
     * @param $userId
     * @param $targetUserId
     * @return \common\models\UserFriendship
     * @throws \yii\db\Exception
     */
    private function send($userId, $targetUserId)
    {
        if ($userId <= 0 || $targetUserId <= 0 || $userId === $targetUserId
            || !User::find()->where(['id' => $targetUserId, 'status' => User::STATUS_ACTIVE])->exists()) {
            throw new DomainException(Yii::t('app', 'User not found.'));
        }
        [$low, $high] = UserFriendship::pair($userId, $targetUserId);
        $existing = UserFriendship::findOne(['user_low_id' => $low, 'user_high_id' => $high]);
        if ($existing) {
            throw new DomainException($existing->status === UserFriendship::STATUS_ACCEPTED
                ? Yii::t('app', 'You are already friends.') : Yii::t('app', 'A friend request has already been sent.'));
        }
        $relation = new UserFriendship([
            'user_low_id'  => $low,
            'user_high_id' => $high,
            'requested_by' => $userId,
            'status'       => UserFriendship::STATUS_PENDING,
        ]);
        $relation->save(false);
        return $relation;
    }

    /**
     * @param $otherUserId
     * @param $currentUserId
     * @return array|null
     */
    private function userSummary($otherUserId, $currentUserId)
    {
        $user = User::findOne((int)$otherUserId);
        if (!$user) {
            return null;
        }
        $profile    = VocabBattleProfile::findOne((int)$otherUserId);
        $headToHead = (new Query())
            ->select(['result' => 'me.result', 'total' => 'COUNT(*)'])
            ->from(['me' => VocabBattleParticipant::tableName()])
            ->innerJoin(['them' => VocabBattleParticipant::tableName()],
                'them.match_id = me.match_id AND them.user_id = :other', [':other' => (int)$otherUserId])
            ->where(['me.user_id' => (int)$currentUserId])
            ->groupBy(['me.result'])->indexBy('result')->all();
        return [
            'id'       => (int)$user->id,
            'username' => (string)$user->username,
            'avatar'   => (string)$user->avatar,
            'rating'   => $profile ? (int)$profile->rating : 1000,
            'wins'     => isset($headToHead['win']) ? (int)$headToHead['win']['total'] : 0,
            'losses'   => isset($headToHead['loss']) ? (int)$headToHead['loss']['total'] : 0,
        ];
    }
}
