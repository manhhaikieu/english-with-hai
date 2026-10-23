<?php

namespace frontend\models\form;

use yii\base\Model;

/**
 * Validates a writing-practice position update.
 */
class WritingProgressForm extends Model
{
    public $course_id;
    public $word_id;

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
            [['course_id', 'word_id'], 'required'],
            [['course_id', 'word_id'], 'integer', 'min' => 1],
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
