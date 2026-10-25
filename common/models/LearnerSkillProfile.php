<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class LearnerSkillProfile extends ActiveRecord
{
    public const STATE_NEW      = 'new';
    public const STATE_FOCUS    = 'focus';
    public const STATE_BUILDING = 'building';
    public const STATE_STRONG   = 'strong';

    /**
     * @return string
     */
    public static function tableName()
    {
        return '{{%learner_skill_profile}}';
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
            [['user_id', 'course_id', 'skill', 'level', 'proficiency_state'], 'required'],
            [
                [
                    'user_id',
                    'course_id',
                    'attempt_count',
                    'scored_attempt_count',
                    'completed_count',
                    'best_score',
                    'last_score',
                    'last_attempt_at',
                    'created_at',
                    'updated_at',
                ],
                'integer',
            ],
            [['average_score', 'recent_average_score', 'trend'], 'number'],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['proficiency_state', 'in', 'range' => self::getStates()],
            [['attempt_count', 'scored_attempt_count', 'completed_count'], 'integer', 'min' => 0],
            [['best_score', 'last_score'], 'integer', 'min' => 0, 'max' => 100],
            [
                ['user_id', 'course_id', 'skill', 'level'],
                'unique',
                'targetAttribute' => ['user_id', 'course_id', 'skill', 'level'],
            ],
        ];
    }

    /**
     * @return string[]
     */
    public static function getStates()
    {
        return [self::STATE_NEW, self::STATE_FOCUS, self::STATE_BUILDING, self::STATE_STRONG];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCourse()
    {
        return $this->hasOne(Course::class, ['id' => 'course_id']);
    }
}
