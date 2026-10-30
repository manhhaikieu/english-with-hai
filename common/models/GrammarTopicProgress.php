<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class GrammarTopicProgress extends ActiveRecord
{
    public const STATUS_NEW = 'new';
    public const STATUS_LEARNING = 'learning';
    public const STATUS_MASTERED = 'mastered';
    public const STATUS_STRONG = 'strong';
    public const STATUS_REVIEW = 'review';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_topic_progress}}';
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
            [['user_id', 'topic_id'], 'required'],
            [
                [
                    'user_id',
                    'topic_id',
                    'completed_lessons',
                    'best_score',
                    'last_score',
                    'mastery_level',
                    'interval_days',
                    'correct_streak',
                    'lapse_count',
                    'last_practiced_at',
                    'next_review_at',
                    'created_at',
                    'updated_at',
                ],
                'integer',
            ],
            ['ease_factor', 'number', 'min' => 1.3, 'max' => 3.0],
            ['memory_stability', 'number', 'min' => 0.000001],
            ['memory_stability', 'default', 'value' => 1.0],
            [
                'status',
                'in',
                'range' => [
                    self::STATUS_NEW,
                    self::STATUS_LEARNING,
                    self::STATUS_MASTERED,
                    self::STATUS_STRONG,
                    self::STATUS_REVIEW,
                ],
            ],
            [['best_score', 'last_score'], 'integer', 'min' => 0, 'max' => 100],
            ['mastery_level', 'integer', 'min' => 0, 'max' => 5],
            [['user_id', 'topic_id'], 'unique', 'targetAttribute' => ['user_id', 'topic_id']],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['topic_id', 'exist', 'targetClass' => GrammarTopic::class, 'targetAttribute' => ['topic_id' => 'id']],
        ];
    }

    /**
     * @inheritDoc
     */
    public function getTopic()
    {
        return $this->hasOne(GrammarTopic::class, ['id' => 'topic_id']);
    }

    /**
     * @inheritDoc
     */
    public function getEffectiveStatus(?int $at = null): string
    {
        $at = $at ?? time();
        if ($this->next_review_at !== null
            && (int)$this->next_review_at <= $at
            && in_array($this->status, [self::STATUS_MASTERED, self::STATUS_STRONG, self::STATUS_REVIEW], true)) {
            return self::STATUS_REVIEW;
        }

        return (string)$this->status;
    }
}
