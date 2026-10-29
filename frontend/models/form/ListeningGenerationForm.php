<?php

namespace frontend\models\form;

use common\models\ContentTopic;
use common\models\SkillActivity;
use yii\base\Model;

/**
 * Validates a request to generate and cache one listening activity.
 */
class ListeningGenerationForm extends Model
{
    public $course_id;
    public $level;
    public $topic;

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
            [['course_id', 'level', 'topic'], 'required'],
            ['course_id', 'integer', 'min' => 1],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['topic', 'trim'],
            ['topic', 'string',
                'min' => SkillActivity::TOPIC_MIN_LENGTH,
                'max' => SkillActivity::TOPIC_MAX_LENGTH,
            ],
            ['topic', 'in', 'range' => array_keys(ContentTopic::activeOptions())],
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
