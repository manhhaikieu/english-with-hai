<?php

namespace frontend\models\form;

use common\models\SkillAttempt;
use Yii;
use yii\base\Model;

/**
 * Validates one listening submission without exposing the transcript or answer keys.
 */
class ListeningAttemptForm extends Model
{
    public $course_id;
    public $activity_id;
    public $answers          = [];
    public $dictation;
    public $play_count       = 0;
    public $playback_rate    = 1;
    public $duration_seconds = 0;

    /**
     * {@inheritdoc}
     */
    public function formName()
    {
        return '';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['course_id', 'activity_id', 'answers', 'dictation'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['play_count', 'integer', 'min' => 1, 'max' => 100],
            ['playback_rate', 'number', 'min' => 0.5, 'max' => 1.5],
            ['duration_seconds', 'integer', 'min' => 0, 'max' => SkillAttempt::MAX_DURATION_SECONDS],
            ['dictation', 'trim'],
            ['dictation', 'string', 'min' => 1, 'max' => 3000],
            ['answers', 'validateAnswers'],
        ];
    }

    /**
     * @param string $attribute
     * @return void
     */
    public function validateAnswers($attribute)
    {
        if (!is_array($this->$attribute) || !$this->$attribute) {
            $this->addError($attribute, Yii::t('app', 'Please answer every question before submitting.'));
            return;
        }

        foreach ($this->$attribute as $questionId => $answer) {
            if (!is_string($questionId)
                || $questionId === ''
                || (!is_string($answer) && !is_numeric($answer))
                || mb_strlen(trim((string)$answer), 'UTF-8') > 500
            ) {
                $this->addError($attribute, Yii::t('app', 'One or more listening answers are invalid.'));
                return;
            }
        }
    }

    /**
     * @return string
     */
    public function getFirstErrorMessage()
    {
        return implode(' ', $this->getFirstErrors());
    }
}
