<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Aggregates normalized learner errors for later review and personalization.
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property string $skill
 * @property string $level
 * @property string $error_code
 * @property string $category
 * @property string $message
 * @property string|null $sample_text
 * @property string|null $correction
 * @property int $occurrence_count
 * @property int|null $last_attempt_id
 * @property int $first_seen_at
 * @property int $last_seen_at
 * @property int $created_at
 * @property int $updated_at
 */
class LearnerError extends ActiveRecord
{
    /**
     * @return string
     */
    public static function tableName()
    {
        return '{{%learner_error}}';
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
            [[
                'user_id', 'course_id', 'skill', 'level', 'error_code', 'category',
                'message', 'occurrence_count', 'first_seen_at', 'last_seen_at',
            ], 'required'],
            [[
                'user_id', 'course_id', 'occurrence_count', 'last_attempt_id',
                'first_seen_at', 'last_seen_at', 'created_at', 'updated_at',
            ], 'integer'],
            [['message', 'sample_text', 'correction'], 'string'],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            [['error_code', 'category'], 'string', 'max' => 64],
            ['occurrence_count', 'integer', 'min' => 1],
            [['user_id', 'course_id', 'skill', 'level', 'error_code'], 'unique', 'targetAttribute' => [
                'user_id', 'course_id', 'skill', 'level', 'error_code',
            ]],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['course_id', 'exist', 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
            ['last_attempt_id', 'exist', 'skipOnEmpty' => true, 'targetClass' => SkillAttempt::class, 'targetAttribute' => ['last_attempt_id' => 'id']],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLastAttempt()
    {
        return $this->hasOne(SkillAttempt::class, ['id' => 'last_attempt_id']);
    }
}
