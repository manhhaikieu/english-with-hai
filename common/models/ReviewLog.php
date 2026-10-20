<?php

namespace common\models;

use yii\db\ActiveRecord;

class ReviewLog extends ActiveRecord
{
    public static function tableName()
    {
        return '{{%review_log}}';
    }

    public function rules()
    {
        return [
            [['user_id', 'word_id', 'course_id', 'is_correct', 'level_before', 'level_after', 'reviewed_at'], 'required'],
            [['user_id', 'word_id', 'course_id', 'response_ms', 'level_before', 'level_after', 'reviewed_at'], 'integer'],
            ['is_correct', 'boolean'],
            [['level_before', 'level_after'], 'in', 'range' => [1, 2, 3, 4, 5]],
            ['response_ms', 'integer', 'min' => 0, 'max' => 300000],
        ];
    }

    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    public function getWord()
    {
        return $this->hasOne(Word::class, ['id' => 'word_id']);
    }

    public function getCourse()
    {
        return $this->hasOne(Course::class, ['id' => 'course_id']);
    }
}
