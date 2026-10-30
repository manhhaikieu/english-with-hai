<?php

namespace common\models;

use yii\db\ActiveRecord;

class GrammarAttemptAnswer extends ActiveRecord
{
    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_attempt_answer}}';
    }

    /**
     * @inheritDoc
     */
    public function rules()
    {
        return [
            [['attempt_id', 'question_id', 'answer_json', 'is_correct', 'created_at'], 'required'],
            [['attempt_id', 'question_id', 'response_ms', 'created_at'], 'integer'],
            ['is_correct', 'boolean'],
            [['answer_json', 'feedback'], 'string'],
            [['attempt_id', 'question_id'], 'unique', 'targetAttribute' => ['attempt_id', 'question_id']],
            ['attempt_id', 'exist', 'targetClass' => GrammarAttempt::class, 'targetAttribute' => ['attempt_id' => 'id']],
            ['question_id', 'exist', 'targetClass' => GrammarQuestion::class, 'targetAttribute' => ['question_id' => 'id']],
        ];
    }

    /**
     * @inheritDoc
     */
    public function getQuestion()
    {
        return $this->hasOne(GrammarQuestion::class, ['id' => 'question_id']);
    }
}
