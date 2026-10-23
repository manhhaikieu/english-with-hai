<?php

namespace frontend\models\form;

use common\models\SkillActivity;
use yii\base\Model;

/**
 * Validates a generic skill-practice position update.
 */
class SkillProgressForm extends Model
{
    public $course_id;
    public $activity_id;
    public $skill;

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
            [['course_id', 'activity_id', 'skill'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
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
