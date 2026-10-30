<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class GrammarQuestion extends ActiveRecord
{
    public const TYPE_MULTIPLE_CHOICE  = 'multiple_choice';
    public const TYPE_FILL_BLANK       = 'fill_blank';
    public const TYPE_WORD_ORDER       = 'word_order';
    public const TYPE_ERROR_CORRECTION = 'error_correction';
    public const TYPE_TRANSLATION      = 'translation';
    public const SCOPE_QUICK_CHECK     = 'quick_check';
    public const SCOPE_PRACTICE        = 'practice';
    public const SCOPE_TOPIC_TEST      = 'topic_test';
    public const SCOPE_REVIEW          = 'review';
    public const STATUS_ACTIVE         = 'active';
    public const STATUS_INACTIVE       = 'inactive';
    public const APPROVAL_PENDING      = 'pending';
    public const APPROVAL_APPROVED     = 'approved';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_question}}';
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
            [['topic_id', 'type', 'prompt', 'accepted_answers_json', 'explanation_vi'], 'required'],
            [
                ['topic_id', 'lesson_id', 'difficulty', 'attempt_count', 'correct_count', 'created_at', 'updated_at'],
                'integer',
            ],
            [['prompt', 'options_json', 'accepted_answers_json', 'explanation_vi', 'explanation_en'], 'string'],
            ['type', 'in', 'range' => self::types()],
            [
                'scope',
                'in',
                'range' => [self::SCOPE_QUICK_CHECK, self::SCOPE_PRACTICE, self::SCOPE_TOPIC_TEST, self::SCOPE_REVIEW],
            ],
            ['difficulty', 'integer', 'min' => 1, 'max' => 3],
            ['source', 'in', 'range' => [GrammarLesson::SOURCE_MANUAL, GrammarLesson::SOURCE_AI]],
            ['approval_status', 'in', 'range' => [self::APPROVAL_PENDING, self::APPROVAL_APPROVED]],
            ['status', 'in', 'range' => [self::STATUS_ACTIVE, self::STATUS_INACTIVE]],
            [['options_json', 'accepted_answers_json'], 'validateJsonArray'],
            ['topic_id', 'exist', 'targetClass' => GrammarTopic::class, 'targetAttribute' => ['topic_id' => 'id']],
            [
                'lesson_id',
                'exist',
                'skipOnEmpty'     => true,
                'targetClass'     => GrammarLesson::class,
                'targetAttribute' => ['lesson_id' => 'id'],
            ],
        ];
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateJsonArray($attribute)
    {
        if ($attribute === 'options_json' && trim((string)$this->$attribute) === '') {
            return;
        }
        if (!is_array(json_decode((string)$this->$attribute, true))) {
            $this->addError($attribute, Yii::t('app', 'This field must contain a valid JSON array.'));
        }
    }

    /**
     * @return string[]
     */
    public static function types()
    {
        return [
            self::TYPE_MULTIPLE_CHOICE,
            self::TYPE_FILL_BLANK,
            self::TYPE_WORD_ORDER,
            self::TYPE_ERROR_CORRECTION,
            self::TYPE_TRANSLATION,
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTopic()
    {
        return $this->hasOne(GrammarTopic::class, ['id' => 'topic_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLesson()
    {
        return $this->hasOne(GrammarLesson::class, ['id' => 'lesson_id']);
    }

    /**
     * @return array|mixed
     */
    public function getOptions()
    {
        $options = json_decode((string)$this->options_json, true);
        return is_array($options) ? array_values($options) : [];
    }

    /**
     * @return array|mixed
     */
    public function getAcceptedAnswers()
    {
        $answers = json_decode((string)$this->accepted_answers_json, true);
        return is_array($answers) ? array_values($answers) : [];
    }

    /**
     * @return mixed|null
     */
    public function getLocalizedExplanation()
    {
        return Yii::$app->language === 'en-US' && trim((string)$this->explanation_en) !== '' ? $this->explanation_en : $this->explanation_vi;
    }
}
