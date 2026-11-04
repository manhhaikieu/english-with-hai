<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class VocabBattleMistake extends ActiveRecord
{
    public const STATUS_PENDING  = 'pending';
    public const STATUS_REVIEWED = 'reviewed';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%vocab_battle_mistake}}';
    }

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @inheritDoc
     */
    public function getWord()
    {
        return $this->hasOne(Word::class, ['id' => 'word_id']);
    }
}
