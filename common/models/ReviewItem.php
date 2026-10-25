<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class ReviewItem extends ActiveRecord
{
    public const SOURCE_WEAK_SKILL = 'weak_skill';
    public const SOURCE_ERROR      = 'learner_error';

    public const STATUS_PENDING   = 'pending';
    public const STATUS_COMPLETED = 'completed';
    public const STATUS_DISMISSED = 'dismissed';

    /**
     * @return string
     */
    public static function tableName()
    {
        return '{{%review_item}}';
    }

    /**
     * @return \class-string[]
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @return array|\mixed[][]|\yii\validators\Validator[]
     */
    public function rules()
    {
        return [
            [
                [
                    'user_id',
                    'course_id',
                    'skill',
                    'level',
                    'source_type',
                    'source_key',
                    'title',
                    'reason',
                    'priority',
                    'status',
                    'due_at',
                ],
                'required',
            ],
            [
                [
                    'user_id',
                    'course_id',
                    'source_id',
                    'activity_id',
                    'last_attempt_id',
                    'priority',
                    'due_at',
                    'completed_at',
                    'created_at',
                    'updated_at',
                ],
                'integer',
            ],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['source_type', 'in', 'range' => [self::SOURCE_WEAK_SKILL, self::SOURCE_ERROR]],
            ['status', 'in', 'range' => [self::STATUS_PENDING, self::STATUS_COMPLETED, self::STATUS_DISMISSED]],
            ['priority', 'integer', 'min' => 0, 'max' => 100],
            [['source_type'], 'string', 'max' => 24],
            [['source_key'], 'string', 'max' => 128],
            [['title'], 'string', 'max' => 160],
            [['reason'], 'string'],
            [
                ['user_id', 'course_id', 'source_key'],
                'unique',
                'targetAttribute' => ['user_id', 'course_id', 'source_key'],
            ],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActivity()
    {
        return $this->hasOne(SkillActivity::class, ['id' => 'activity_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLastAttempt()
    {
        return $this->hasOne(SkillAttempt::class, ['id' => 'last_attempt_id']);
    }
}
