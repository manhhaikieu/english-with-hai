<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class WordSource extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%word_source}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['word_id', 'source'], 'required'],
            [['word_id', 'created_at', 'updated_at'], 'integer'],
            ['metadata_json', 'string'],
            ['source', 'string', 'max' => 64],
            ['source_ref', 'string', 'max' => 255],
            [['word_id', 'source', 'source_ref'], 'unique', 'targetAttribute' => ['word_id', 'source', 'source_ref']],
            ['word_id', 'exist', 'targetClass' => Word::class, 'targetAttribute' => 'id'],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getWord()
    {
        return $this->hasOne(Word::class, ['id' => 'word_id']);
    }
}
