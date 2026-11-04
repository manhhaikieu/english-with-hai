<?php

namespace common\models;

use yii\db\ActiveRecord;

class VocabBattleAnswer extends ActiveRecord
{
    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%vocab_battle_answer}}';
    }
}
