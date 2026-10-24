<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores one evaluated writing-practice submission.
 *
 * @property int    $id
 * @property int    $user_id
 * @property int    $course_id
 * @property int    $word_id
 * @property string $answer
 * @property int    $score
 * @property string $status
 * @property string $strengths
 * @property string $improvements
 * @property string $evaluation_source
 * @property string|null $subscores
 * @property string|null $ai_provider
 * @property string|null $ai_model
 * @property string|null $prompt_version
 * @property int|null $latency_ms
 * @property string|null $request_id
 * @property int    $submitted_at
 */
class WritingAttempt extends ActiveRecord
{
    public const STATUS_PERFECT = 'perfect';
    public const STATUS_GOOD    = 'good';
    public const STATUS_RETRY   = 'retry';

    public const COMPLETION_SCORE = 75;
    public const PERFECT_SCORE    = 95;
    public const SCORE_CLASS_STRONG_MIN = 80;
    public const SCORE_CLASS_MEDIUM_MIN = 50;
    public const SHORT_PARAGRAPH_SCORE_CAP = self::COMPLETION_SCORE - 1;

    public const SOURCE_AI             = 'ai';
    public const SOURCE_LOCAL_FALLBACK = 'local-fallback';

    /**
     * @return string
     */
    public static function tableName()
    {
        return '{{%writing_attempt}}';
    }

    /**
     * @return array|\mixed[][]|\yii\validators\Validator[]
     */
    public function rules()
    {
        return [
            [[
                'user_id',
                'course_id',
                'word_id',
                'answer',
                'score',
                'status',
                'strengths',
                'improvements',
                'evaluation_source',
            ], 'required'],
            [['user_id', 'course_id', 'word_id', 'score', 'latency_ms', 'submitted_at'], 'integer'],
            [['answer', 'strengths', 'improvements', 'subscores'], 'string'],
            ['answer', 'string', 'min' => 1, 'max' => SkillActivity::WRITING_RESPONSE_MAX_LENGTH],
            ['score', 'integer', 'min' => SkillAttempt::MIN_SCORE, 'max' => SkillAttempt::MAX_SCORE],
            ['status', 'in', 'range' => array_keys(self::getStatusLabels())],
            ['evaluation_source', 'in', 'range' => [self::SOURCE_AI, self::SOURCE_LOCAL_FALLBACK]],
            [['ai_provider', 'prompt_version'], 'string', 'max' => 50],
            ['ai_model', 'string', 'max' => 100],
            ['request_id', 'string', 'max' => 36],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            [
                'class'              => TimestampBehavior::class,
                'createdAtAttribute' => 'submitted_at',
                'updatedAtAttribute' => false,
            ],
        ];
    }

    /**
     * @return array
     */
    public static function getStatusLabels()
    {
        return [
            self::STATUS_PERFECT => Yii::t('app', 'Perfect'),
            self::STATUS_GOOD    => Yii::t('app', 'Good'),
            self::STATUS_RETRY   => Yii::t('app', 'Try again'),
        ];
    }

    /**
     * @param string $status
     * @return string
     */
    public static function getStatusLabel($status)
    {
        return self::getStatusLabels()[$status] ?? Yii::t('app', 'Unknown');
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
    public function getWord()
    {
        return $this->hasOne(Word::class, ['id' => 'word_id']);
    }
}
