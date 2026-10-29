<?php

namespace backend\models;

use common\models\SkillActivity;
use common\models\ContentTopic;
use Yii;
use yii\base\Model;

class SkillActivityGenerateForm extends Model
{
    public $skill         = SkillActivity::SKILL_READING;
    public $activity_type = 'multiple_choice';
    public $level         = 'A1';
    public $topic         = SkillActivity::TOPIC_DAILY_LIFE;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['skill', 'activity_type', 'level', 'topic'], 'required'],
            ['skill', 'in', 'range' => SkillActivity::getSkills()],
            ['level', 'in', 'range' => SkillActivity::getLevels()],
            ['topic', 'in', 'range' => array_keys(ContentTopic::activeOptions())],
            ['activity_type', 'validateActivityType'],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'skill'         => Yii::t('app', 'Skill'),
            'activity_type' => Yii::t('app', 'Activity Type'),
            'level'         => Yii::t('app', 'CEFR level'),
            'topic'         => Yii::t('app', 'Topic'),
        ];
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateActivityType($attribute)
    {
        if (!in_array($this->$attribute, SkillActivityForm::activityTypes()[$this->skill] ?? [], true)) {
            $this->addError($attribute, 'Activity type does not match the selected skill.');
        }
    }
}
