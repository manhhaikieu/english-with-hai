<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use Yii;

/**
 * Stores reusable activities for all four English skills.
 *
 * @property int $id
 * @property int|null $course_id
 * @property string $skill
 * @property string $activity_type
 * @property string $level
 * @property string $topic
 * @property int $topic_id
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
    public const STATUS_INACTIVE = 'inactive';
    public const STATUS_ARCHIVED = 'archived';

    public const TYPE_WRITING_SENTENCE  = 'sentence_translation';
    public const TYPE_WRITING_PARAGRAPH = 'paragraph';

    public const TYPE_SPEAKING_READ_ALOUD   = 'read_aloud';
    public const TYPE_SPEAKING_SHORT_ANSWER = 'short_answer';
    public const TYPE_SPEAKING_ROLE_PLAY    = 'role_play';

    public const SPEAKING_TRANSCRIPT_MAX_LENGTH = 5000;
    public const SPEAKING_RECORDING_MAX_SECONDS = 120;
    public const SPEAKING_AUDIO_MAX_FILE_SIZE   = 5 * 1024 * 1024;

    public const TOPIC_MIN_LENGTH = 2;
    public const TOPIC_MAX_LENGTH = 100;

    public const TOPIC_DAILY_LIFE        = 'Daily Life';
    public const TOPIC_HEALTH_MEDICINE   = 'Health & Medicine';
    public const TOPIC_SCIENCE_TECH      = 'Science & Technology';
    public const TOPIC_EDUCATION_CAREER  = 'Education & Career';
    public const TOPIC_SPORTS_LIFESTYLE  = 'Sports & Lifestyle';
    public const TOPIC_CULTURE_SOCIETY   = 'Culture & Society';

    public const WRITING_HINT_MIN_LEVEL           = 1;
    public const WRITING_HINT_MAX_LEVEL           = 3;
    public const WRITING_RESPONSE_MAX_LENGTH      = 5000;
    public const WRITING_SENTENCE_WORD_LIMIT_MAX  = 40;
    public const WRITING_PARAGRAPH_DEFAULT_LIMITS = [50, 80];
    public const WRITING_PARAGRAPH_LIMITS = [
        'A1' => [25, 60],
        'A2' => [50, 80],
        'B1' => [80, 120],
        'B2' => [110, 160],
        'C1' => [140, 200],
        'C2' => [140, 220],
    ];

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
            [['skill', 'activity_type', 'level', 'topic', 'topic_id', 'content_json', 'source', 'status', 'content_hash'], 'required'],
            [['course_id', 'topic_id', 'created_at', 'updated_at'], 'integer'],
            ['content_json', 'string'],
            ['skill', 'in', 'range' => self::getSkills()],
            ['level', 'in', 'range' => self::getLevels()],
            ['source', 'string', 'max' => 32],
            ['status', 'in', 'range' => [
                self::STATUS_DRAFT,
                self::STATUS_ACTIVE,
                self::STATUS_INACTIVE,
                self::STATUS_ARCHIVED,
            ]],
            ['activity_type', 'string', 'max' => 32],
            ['topic', 'string', 'max' => self::TOPIC_MAX_LENGTH],
            ['content_hash', 'string', 'length' => 64],
            ['content_hash', 'unique'],
            ['course_id', 'exist', 'skipOnEmpty' => true, 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
            ['topic_id', 'exist', 'targetClass' => ContentTopic::class, 'targetAttribute' => ['topic_id' => 'id']],
        ];
    }

    /**
     * @return bool
     */
    public function beforeValidate()
    {
        if (!$this->topic_id && trim((string)$this->topic) !== '') {
            try {
                $this->topic_id = ContentTopic::resolveId($this->topic);
            } catch (\Throwable $exception) {
                // The taxonomy migration may not have run yet in bootstrap or migration contexts.
            }
        }
        if ($this->topic_id && trim((string)$this->topic) === '') {
            $topic = ContentTopic::findOne($this->topic_id);
            if ($topic !== null) {
                $this->topic = $topic->name_en;
            }
        }
        return parent::beforeValidate();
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
        return ['A1', 'A2', 'B1', 'B2', 'C1', 'C2'];
    }

    /**
     * Stable topic taxonomy shared by every practice skill.
     *
     * @return string[]
     */
    public static function getPracticeTopics()
    {
        $translate = static function ($message) {
            return Yii::$app === null ? $message : Yii::t('app', $message);
        };

        return [
            self::TOPIC_DAILY_LIFE => $translate('Daily Life'),
            self::TOPIC_HEALTH_MEDICINE => $translate('Health & Medicine'),
            self::TOPIC_SCIENCE_TECH => $translate('Science & Technology'),
            self::TOPIC_EDUCATION_CAREER => $translate('Education & Career'),
            self::TOPIC_SPORTS_LIFESTYLE => $translate('Sports & Lifestyle'),
            self::TOPIC_CULTURE_SOCIETY => $translate('Culture & Society'),
        ];
    }

    /**
     * Maps legacy, generated, or free-form topics into the stable taxonomy.
     *
     * @param string $topic
     * @param string $content
     * @return string
     */
    public static function normalizePracticeTopic($topic, $content = '')
    {
        $topic = trim((string)$topic);
        try {
            $catalogTopic = ContentTopic::findByIdentifier($topic);
            if ($catalogTopic !== null) {
                return $catalogTopic->name_en;
            }
        } catch (\Throwable $exception) {
            // Fall back to the built-in taxonomy when the catalog is unavailable.
        }
        $topics = self::getPracticeTopics();
        foreach ($topics as $key => $label) {
            if (strcasecmp($topic, $key) === 0 || strcasecmp($topic, $label) === 0) {
                return $key;
            }
        }

        $haystack = mb_strtolower($topic . ' ' . (string)$content, 'UTF-8');
        $groups = [
            self::TOPIC_CULTURE_SOCIETY => [
                'culture', 'society', 'social', 'community', 'urbanization', 'urbanisation',
                'demographic', 'population', 'city', 'cities', 'văn hóa', 'xã hội', 'đô thị',
            ],
            self::TOPIC_HEALTH_MEDICINE => [
                'health', 'medicine', 'medical', 'doctor', 'hospital', 'patient', 'nutrition',
                'sức khỏe', 'y tế', 'bác sĩ', 'bệnh viện',
            ],
            self::TOPIC_SCIENCE_TECH => [
                'science', 'technology', 'digital', 'internet', 'software', 'computer',
                'artificial intelligence', 'khoa học', 'công nghệ', 'máy tính',
            ],
            self::TOPIC_EDUCATION_CAREER => [
                'education', 'career', 'school', 'university', 'student', 'teacher', 'job',
                'workplace', 'interview', 'giáo dục', 'nghề nghiệp', 'trường học',
            ],
            self::TOPIC_SPORTS_LIFESTYLE => [
                'sport', 'football', 'exercise', 'fitness', 'lifestyle', 'hobby', 'travel',
                'thể thao', 'phong cách sống', 'du lịch',
            ],
        ];

        foreach ($groups as $category => $keywords) {
            foreach ($keywords as $keyword) {
                if (mb_strpos($haystack, $keyword, 0, 'UTF-8') !== false) {
                    return $category;
                }
            }
        }

        return self::TOPIC_DAILY_LIFE;
    }

    /**
     * @param string $topic
     * @param string $content
     * @return string
     */
    public static function getPracticeTopicLabel($topic, $content = '')
    {
        try {
            $catalogTopic = ContentTopic::findByIdentifier($topic);
            if ($catalogTopic !== null) {
                return $catalogTopic->getLocalizedName();
            }
        } catch (\Throwable $exception) {
            // Fall back to the built-in translations.
        }
        $category = self::normalizePracticeTopic($topic, $content);
        $topics = self::getPracticeTopics();

        return $topics[$category];
    }

    /**
     * @return string[]
     */
    public static function getWritingActivityTypes()
    {
        return [
            self::TYPE_WRITING_SENTENCE,
            self::TYPE_WRITING_PARAGRAPH,
        ];
    }

    /**
     * @return string[]
     */
    public static function getSpeakingActivityTypes()
    {
        return [
            self::TYPE_SPEAKING_READ_ALOUD,
            self::TYPE_SPEAKING_SHORT_ANSWER,
            self::TYPE_SPEAKING_ROLE_PLAY,
        ];
    }

    /**
     * @param string $level
     * @return int[]
     */
    public static function getWritingParagraphLimits($level)
    {
        return self::WRITING_PARAGRAPH_LIMITS[$level]
            ?? self::WRITING_PARAGRAPH_DEFAULT_LIMITS;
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
    public function getContentTopic()
    {
        return $this->hasOne(ContentTopic::class, ['id' => 'topic_id']);
    }

    /**
     * @return string
     */
    public function getTopicCode()
    {
        return $this->contentTopic === null ? (string)$this->topic : (string)$this->contentTopic->code;
    }

    /**
     * @return string
     */
    public function getTopicLabel()
    {
        return $this->contentTopic === null
            ? self::getPracticeTopicLabel($this->topic, $this->content_json)
            : $this->contentTopic->getLocalizedName();
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAttempts()
    {
        return $this->hasMany(SkillAttempt::class, ['activity_id' => 'id']);
    }
}
