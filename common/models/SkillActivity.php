<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores reusable activities for all four English skills.
 *
 * @property int $id
 * @property int|null $course_id
 * @property string $skill
 * @property string $activity_type
 * @property string $level
 * @property string $topic
 * @property string $content_json
 * @property string $source
 * @property string $status
 * @property string $content_hash
 * @property int $created_at
 * @property int $updated_at
 */
class SkillActivity extends ActiveRecord
{
    public const SKILL_READING   = 'reading';
    public const SKILL_LISTENING = 'listening';
    public const SKILL_WRITING   = 'writing';
    public const SKILL_SPEAKING  = 'speaking';

    public const SOURCE_AI       = 'ai';
    public const SOURCE_MANUAL   = 'manual';
    public const SOURCE_IMPORTED = 'imported';
    public const SOURCE_SEED     = 'system-seed-day-1';

    public const STATUS_DRAFT    = 'draft';
    public const STATUS_ACTIVE   = 'active';
    public const STATUS_ARCHIVED = 'archived';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%skill_activity}}';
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
            [['skill', 'activity_type', 'level', 'topic', 'content_json', 'source', 'status', 'content_hash'], 'required'],
            [['course_id', 'created_at', 'updated_at'], 'integer'],
            ['content_json', 'string'],
            ['skill', 'in', 'range' => self::getSkills()],
            ['level', 'in', 'range' => self::getLevels()],
            ['source', 'string', 'max' => 32],
            ['status', 'in', 'range' => [self::STATUS_DRAFT, self::STATUS_ACTIVE, self::STATUS_ARCHIVED]],
            ['activity_type', 'string', 'max' => 32],
            ['topic', 'string', 'max' => 100],
            ['content_hash', 'string', 'length' => 64],
            ['content_hash', 'unique'],
            ['course_id', 'exist', 'skipOnEmpty' => true, 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
        ];
    }

    /**
     * @return string[]
     */
    public static function getSkills()
    {
        return [
            self::SKILL_READING,
            self::SKILL_LISTENING,
            self::SKILL_WRITING,
            self::SKILL_SPEAKING,
        ];
    }

    /**
     * @return string[]
     */
    public static function getLevels()
    {
        return ['A1', 'A2', 'B1', 'B2', 'C1'];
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
    public function getAttempts()
    {
        return $this->hasMany(SkillAttempt::class, ['activity_id' => 'id']);
    }
}
