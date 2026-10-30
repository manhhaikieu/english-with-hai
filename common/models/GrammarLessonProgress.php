<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class GrammarLessonProgress extends ActiveRecord
{

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_lesson_progress}}';
    }

    /**
     * @inheritDoc
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [
            [['user_id', 'lesson_id', 'last_viewed_at'], 'required'],
            [['user_id', 'lesson_id', 'current_step', 'completed_at', 'last_viewed_at', 'created_at', 'updated_at'], 'integer'],
            ['current_step', 'integer', 'min' => 0, 'max' => 5],
            [['user_id', 'lesson_id'], 'unique', 'targetAttribute' => ['user_id', 'lesson_id']],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['lesson_id', 'exist', 'targetClass' => GrammarLesson::class, 'targetAttribute' => ['lesson_id' => 'id']],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getLesson()
    {
        return $this->hasOne(GrammarLesson::class, ['id' => 'lesson_id']);
    }
}
