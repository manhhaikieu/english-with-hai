<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class VocabBattleProfile extends ActiveRecord
{
    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%vocab_battle_profile}}';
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
    public function rules()
    {
        return [
            [['user_id'], 'required'],
            [['user_id', 'rating', 'rated_matches', 'wins', 'draws', 'losses', 'current_streak', 'best_streak'], 'integer'],
            ['rating', 'integer', 'min' => 100],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }
}
