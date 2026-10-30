<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class GrammarLesson extends ActiveRecord
{
    public const STATUS_DRAFT      = 'draft';
    public const STATUS_PUBLISHED  = 'published';
    public const STATUS_ARCHIVED   = 'archived';
    public const SOURCE_MANUAL     = 'manual';
    public const SOURCE_AI         = 'ai';
    public const APPROVAL_PENDING  = 'pending';
    public const APPROVAL_APPROVED = 'approved';
    public const STEP_KEYS         = ['situation', 'rule', 'examples', 'common_errors', 'memory_tip', 'quick_check'];

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_lesson}}';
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
            [['topic_id', 'slug', 'title_vi', 'title_en', 'content_json', 'position'], 'required'],
            [['topic_id', 'position', 'estimated_minutes', 'published_at', 'created_at', 'updated_at'], 'integer'],
            [['objective_vi', 'objective_en', 'content_json'], 'string'],
            ['slug', 'match', 'pattern' => '/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
            ['slug', 'string', 'max' => 80],
            [['title_vi', 'title_en'], 'string', 'max' => 180],
            ['estimated_minutes', 'integer', 'min' => 1, 'max' => 60],
            ['source', 'in', 'range' => [self::SOURCE_MANUAL, self::SOURCE_AI]],
            ['approval_status', 'in', 'range' => [self::APPROVAL_PENDING, self::APPROVAL_APPROVED]],
            ['status', 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_PUBLISHED, self::STATUS_ARCHIVED]],
            ['content_json', 'validateContent'],
            [['topic_id', 'slug'], 'unique', 'targetAttribute' => ['topic_id', 'slug']],
            [['topic_id', 'position'], 'unique', 'targetAttribute' => ['topic_id', 'position']],
            ['topic_id', 'exist', 'targetClass' => GrammarTopic::class, 'targetAttribute' => ['topic_id' => 'id']],
        ];
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateContent($attribute)
    {
        $content = json_decode((string)$this->$attribute, true);
        if (!is_array($content)) {
            $this->addError($attribute, Yii::t('app', 'Lesson content must be valid JSON.'));
            return;
        }
        foreach (self::STEP_KEYS as $key) {
            if (!isset($content[$key]) || !is_array($content[$key])) {
                $this->addError($attribute,
                    Yii::t('app', 'Lesson content is missing the "{section}" section.', ['section' => $key]));
            }
        }
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTopic()
    {
        return $this->hasOne(GrammarTopic::class, ['id' => 'topic_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getQuestions()
    {
        return $this->hasMany(GrammarQuestion::class, ['lesson_id' => 'id']);
    }

    /**
     * @return array
     */
    public function getContent()
    {
        $content = json_decode((string)$this->content_json, true);
        return is_array($content) ? $content : [];
    }

    /**
     * @return mixed|null
     */
    public function getLocalizedTitle()
    {
        return Yii::$app->language === 'en-US' && trim((string)$this->title_en) !== '' ? $this->title_en : $this->title_vi;
    }

    /**
     * @return mixed|null
     */
    public function getLocalizedObjective()
    {
        return Yii::$app->language === 'en-US' && trim((string)$this->objective_en) !== '' ? $this->objective_en : $this->objective_vi;
    }
}
