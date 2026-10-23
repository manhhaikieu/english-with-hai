<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores frequency metadata imported from an external language corpus.
 *
 * @property int      $id
 * @property int      $word_id
 * @property string   $source
 * @property int|null $frequency_rank
 * @property string   $frequency_level
 * @property int      $created_at
 * @property int      $updated_at
 */
class WordFrequency extends ActiveRecord
{
    public const SOURCE_SPOKEN_TV = 'spoken_tv';

    public const LEVEL_A1 = 'A1';
    public const LEVEL_A2 = 'A2';
    public const LEVEL_B1 = 'B1';
    public const LEVEL_B2 = 'B2';
    public const LEVEL_C1 = 'C1';
    public const LEVEL_C2 = 'C2';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%word_frequency}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['word_id', 'source', 'frequency_level'], 'required'],
            [['word_id', 'frequency_rank', 'created_at', 'updated_at'], 'integer'],
            ['frequency_rank', 'integer', 'min' => 1],
            ['source', 'string', 'max' => 32],
            ['frequency_level', 'in', 'range' => self::getLevels()],
            [['word_id', 'source'], 'unique', 'targetAttribute' => ['word_id', 'source']],
            ['word_id', 'exist', 'targetClass' => Word::class, 'targetAttribute' => 'id'],
        ];
    }

    /**
     * @return string[]
     */
    public static function getLevels()
    {
        return [
            self::LEVEL_A1,
            self::LEVEL_A2,
            self::LEVEL_B1,
            self::LEVEL_B2,
            self::LEVEL_C1,
            self::LEVEL_C2,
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
