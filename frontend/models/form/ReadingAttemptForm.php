<?php

namespace frontend\models\form;

use common\models\SkillAttempt;
use Yii;
use yii\base\Model;

/**
 * Validates one submitted reading activity without exposing answer keys.
 */
class ReadingAttemptForm extends Model
{
    public $course_id;
    public $activity_id;
    public $answers = [];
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
            [['course_id', 'activity_id', 'answers'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['duration_seconds', 'integer', 'min' => 0, 'max' => SkillAttempt::MAX_DURATION_SECONDS],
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
                $this->addError($attribute, Yii::t('app', 'One or more reading answers are invalid.'));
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
