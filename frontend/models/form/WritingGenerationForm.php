<?php

namespace frontend\models\form;

use common\models\ContentTopic;
use common\models\SkillActivity;
use yii\base\Model;

class WritingGenerationForm extends Model
{
    public $course_id;
    public $level;
    public $topic;
    public $activity_type = SkillActivity::TYPE_WRITING_SENTENCE;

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
            [['course_id', 'level', 'topic', 'activity_type'], 'required'],
            ['course_id', 'integer', 'min' => 1],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['topic', 'trim'],
            ['topic', 'string',
                'min' => SkillActivity::TOPIC_MIN_LENGTH,
                'max' => SkillActivity::TOPIC_MAX_LENGTH,
            ],
            ['topic', 'in', 'range' => array_keys(ContentTopic::activeOptions())],
            ['activity_type', 'in', 'range' => SkillActivity::getWritingActivityTypes()],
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
