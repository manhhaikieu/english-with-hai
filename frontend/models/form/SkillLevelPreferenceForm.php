<?php

namespace frontend\models\form;

use common\models\SkillActivity;
use yii\base\Model;

/**
 * Validates a learner's preferred CEFR level for one skill.
 */
class SkillLevelPreferenceForm extends Model
{
    public $course_id;
    public $skill;
    public $level;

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
            [['course_id', 'skill', 'level'], 'required'],
            ['course_id', 'integer', 'min' => 1],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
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
