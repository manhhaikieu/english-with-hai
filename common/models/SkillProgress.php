<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores a learner's current position for one skill activity set.
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property string $skill
 * @property string $level
 * @property string $activity_type
 * @property int|null $current_activity_id
 * @property int $completed_count
 * @property int $attempt_count
 * @property int|null $last_score
 * @property int|null $last_practiced_at
 * @property int $created_at
 * @property int $updated_at
 */
class SkillProgress extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%skill_progress}}';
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
            [['user_id', 'course_id', 'skill', 'level', 'activity_type'], 'required'],
            [[
                'user_id',
                'course_id',
                'current_activity_id',
                'completed_count',
                'attempt_count',
                'last_score',
                'last_practiced_at',
                'created_at',
                'updated_at',
            ], 'integer'],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['activity_type', 'string', 'max' => 32],
            [['completed_count', 'attempt_count'], 'integer', 'min' => 0],
            ['last_score', 'integer', 'min' => 0, 'max' => 100],
            [['user_id', 'course_id', 'skill', 'level', 'activity_type'], 'unique', 'targetAttribute' => [
                'user_id',
                'course_id',
                'skill',
                'level',
                'activity_type',
            ]],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['course_id', 'exist', 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
            ['current_activity_id', 'exist', 'skipOnEmpty' => true, 'targetClass' => SkillActivity::class, 'targetAttribute' => ['current_activity_id' => 'id']],
        ];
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

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getCurrentActivity()
    {
        return $this->hasOne(SkillActivity::class, ['id' => 'current_activity_id']);
    }
}
