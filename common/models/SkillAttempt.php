<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores one submitted attempt for any English skill.
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property int $activity_id
 * @property string $skill
 * @property string $activity_type
 * @property string $level
 * @property string $answer_json
 * @property int|null $score
 * @property string|null $feedback_json
 * @property string|null $ai_metadata_json
 * @property int $duration_seconds
 * @property int|null $completed_at
 * @property int $created_at
 * @property int $updated_at
 */
class SkillAttempt extends ActiveRecord
{
    public const MIN_SCORE = 0;
    public const MAX_SCORE = 100;
    public const MAX_DURATION_SECONDS = 86400;

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%skill_attempt}}';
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
            [['user_id', 'course_id', 'activity_id', 'skill', 'activity_type', 'level', 'answer_json'], 'required'],
            [['user_id', 'course_id', 'activity_id', 'score', 'duration_seconds', 'completed_at', 'created_at', 'updated_at'], 'integer'],
            [['answer_json', 'feedback_json', 'ai_metadata_json'], 'string'],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['activity_type', 'string', 'max' => 32],
            ['score', 'integer', 'min' => self::MIN_SCORE, 'max' => self::MAX_SCORE],
            ['duration_seconds', 'integer', 'min' => 0, 'max' => self::MAX_DURATION_SECONDS],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['course_id', 'exist', 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
            ['activity_id', 'exist', 'targetClass' => SkillActivity::class, 'targetAttribute' => ['activity_id' => 'id']],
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
    public function getActivity()
    {
        return $this->hasOne(SkillActivity::class, ['id' => 'activity_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSpeakingAudio()
    {
        return $this->hasOne(SpeakingAudio::class, ['attempt_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getReviewItems()
    {
        return $this->hasMany(ReviewItem::class, ['last_attempt_id' => 'id']);
    }
}
