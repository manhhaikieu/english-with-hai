<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class VocabBattleMatch extends ActiveRecord
{
    public const MODE_RANDOM      = 'random';
    public const MODE_PRIVATE     = 'private';
    public const MODE_FRIEND      = 'friend';
    public const STATUS_WAITING   = 'waiting';
    public const STATUS_ACTIVE    = 'active';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_CANCELLED = 'cancelled';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%vocab_battle_match}}';
    }

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getParticipants()
    {
        return $this->hasMany(VocabBattleParticipant::class, ['match_id' => 'id'])->orderBy(['seat' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getRounds()
    {
        return $this->hasMany(VocabBattleRound::class, ['match_id' => 'id'])->orderBy(['round_number' => SORT_ASC]);
    }
}
