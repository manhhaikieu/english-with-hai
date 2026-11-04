<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class UserFriendship extends ActiveRecord
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_ACCEPTED = 'accepted';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%user_friendship}}';
    }

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @param $firstUserId
     * @param $secondUserId
     * @return int[]
     */
    public static function pair($firstUserId, $secondUserId)
    {
        $ids = [(int)$firstUserId, (int)$secondUserId];
        sort($ids, SORT_NUMERIC);
        return $ids;
    }

    /**
     * @param $userId
     * @return int
     */
    public function otherUserId($userId)
    {
        return (int)$this->user_low_id === (int)$userId
            ? (int)$this->user_high_id
            : (int)$this->user_low_id;
    }
}
