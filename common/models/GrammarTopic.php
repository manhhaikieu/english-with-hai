<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class GrammarTopic extends ActiveRecord
{
    public const STATUS_DRAFT     = 'draft';
    public const STATUS_PUBLISHED = 'published';
    public const STATUS_ARCHIVED  = 'archived';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_topic}}';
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
            [['slug', 'category_vi', 'category_en', 'name_vi', 'name_en'], 'required'],
            [['summary_vi', 'summary_en'], 'string'],
            [['prerequisite_topic_id', 'sort_order', 'created_at', 'updated_at'], 'integer'],
            ['is_extended', 'boolean'],
            ['is_extended', 'default', 'value' => false],
            ['status', 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED]],
            ['slug', 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            ['slug', 'string', 'max' => 64],
            ['slug', 'unique'],
            [['category_vi', 'category_en'], 'string', 'max' => 120],
            [['name_vi', 'name_en'], 'string', 'max' => 160],
            ['example', 'string', 'max' => 255],
            [
                'prerequisite_topic_id',
                'exist',
                'skipOnEmpty'     => true,
                'targetClass'     => self::class,
                'targetAttribute' => ['prerequisite_topic_id' => 'id'],
            ],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLessons()
    {
        return $this->hasMany(GrammarLesson::class, ['topic_id' => 'id'])->orderBy(['position' => SORT_ASC]);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getQuestions()
    {
        return $this->hasMany(GrammarQuestion::class, ['topic_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getPrerequisite()
    {
        return $this->hasOne(self::class, ['id' => 'prerequisite_topic_id']);
    }

    /**
     * @return mixed|null
     */
    public function getLocalizedName()
    {
        return Yii::$app->language === 'en-US' && trim((string)$this->name_en) !== '' ? $this->name_en : $this->name_vi;
    }

    /**
     * @return mixed|null
     */
    public function getLocalizedCategory()
    {
        return Yii::$app->language === 'en-US' && trim((string)$this->category_en) !== '' ? $this->category_en : $this->category_vi;
    }

    /**
     * @return mixed|null
     */
    public function getLocalizedSummary()
    {
        return Yii::$app->language === 'en-US' && trim((string)$this->summary_en) !== '' ? $this->summary_en : $this->summary_vi;
    }
}
