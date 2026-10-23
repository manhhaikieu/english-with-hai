<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores the level a learner selected for one skill and course.
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property string $skill
 * @property string $preferred_level
 * @property int $created_at
 * @property int $updated_at
 */
class SkillPreference extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%skill_preference}}';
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
            [['user_id', 'course_id', 'skill', 'preferred_level'], 'required'],
            [['user_id', 'course_id', 'created_at', 'updated_at'], 'integer'],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['preferred_level', 'in', 'range' => SkillActivity::getLevels()],
            [['user_id', 'course_id', 'skill'], 'unique', 'targetAttribute' => [
                'user_id',
                'course_id',
                'skill',
            ]],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['course_id', 'exist', 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
        ];
    }
}
