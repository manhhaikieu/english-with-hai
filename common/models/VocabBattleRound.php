<?php

namespace common\models;

use yii\db\ActiveRecord;

class VocabBattleRound extends ActiveRecord
{
    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%vocab_battle_round}}';
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getWord()
    {
        return $this->hasOne(Word::class, ['id' => 'word_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAnswers()
    {
        return $this->hasMany(VocabBattleAnswer::class, ['round_id' => 'id']);
    }
}
