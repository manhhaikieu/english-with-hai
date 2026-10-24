<?php

namespace frontend\models\form;

use common\models\SkillActivity;
use Yii;
use yii\base\Model;

class WritingHintForm extends Model
{
    public $course_id;
    public $activity_id;
    public $hint_level;
    public $draft = '';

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
            [['course_id', 'activity_id', 'hint_level'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['hint_level', 'integer',
                'min' => SkillActivity::WRITING_HINT_MIN_LEVEL,
                'max' => SkillActivity::WRITING_HINT_MAX_LEVEL,
            ],
            ['draft', 'trim'],
            ['draft', 'string', 'max' => SkillActivity::WRITING_RESPONSE_MAX_LENGTH],
        ];
    }

    /**
     * @return string
     */
    public function getFirstErrorMessage()
    {
        return implode(' ', $this->getFirstErrors()) ?: Yii::t('app', 'The hint request is invalid.');
    }
}
