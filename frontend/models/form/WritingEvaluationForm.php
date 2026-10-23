<?php

namespace frontend\models\form;

use yii\base\Model;

/**
 * Validates one writing-practice request payload.
 */
class WritingEvaluationForm extends Model
{
    public $course_id;
    public $word_id;
    public $answer;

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
            [['course_id', 'word_id', 'answer'], 'required'],
            [['course_id', 'word_id'], 'integer', 'min' => 1],
            ['answer', 'trim'],
            ['answer', 'string', 'min' => 1, 'max' => 2000],
        ];
    }

    /**
     * @return string
     */
    public function getFirstErrorMessage()
    {
        return implode(' ', $this->getFirstErrors());
    }

}
