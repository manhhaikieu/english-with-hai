<?php

namespace frontend\models\form;

use common\models\SkillActivity;
use common\models\SkillAttempt;
use Yii;
use yii\base\Model;

class WritingAttemptForm extends Model
{
    public $course_id;
    public $activity_id;
    public $answer;
    public $duration_seconds = 0;

    /**
     * @return string
     */
    public function formName()
    {
        return '';
    }

    /**
     * @return array|\mixed[][]|\yii\validators\Validator[]
     */
    public function rules()
    {
        return [
            [['course_id', 'activity_id', 'answer'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['answer', 'trim'],
            ['answer', 'string', 'min' => 1, 'max' => SkillActivity::WRITING_RESPONSE_MAX_LENGTH],
            ['duration_seconds', 'integer', 'min' => 0, 'max' => SkillAttempt::MAX_DURATION_SECONDS],
        ];
    }

    /**
     * @return string
     */
    public function getFirstErrorMessage()
    {
        return implode(' ', $this->getFirstErrors()) ?: Yii::t('app', 'The writing submission is invalid.');
    }
}
