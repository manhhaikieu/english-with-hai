<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class GrammarAttempt extends ActiveRecord
{
    public const MODE_PRACTICE   = 'practice';
    public const MODE_TOPIC_TEST = 'topic_test';
    public const MODE_REVIEW     = 'review';

    /**
     * @inheritDoc
     */
    public static function tableName()
    {
        return '{{%grammar_attempt}}';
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
            [
                ['user_id', 'topic_id', 'mode', 'total_questions', 'correct_answers', 'score', 'completed_at'],
                'required',
            ],
            [
                [
                    'user_id',
                    'topic_id',
                    'lesson_id',
                    'total_questions',
                    'correct_answers',
                    'score',
                    'duration_seconds',
                    'completed_at',
                    'created_at',
                    'updated_at',
                ],
                'integer',
            ],
            ['mode', 'in', 'range' => [self::MODE_PRACTICE, self::MODE_TOPIC_TEST, self::MODE_REVIEW]],
            ['score', 'integer', 'min' => 0, 'max' => 100],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['topic_id', 'exist', 'targetClass' => GrammarTopic::class, 'targetAttribute' => ['topic_id' => 'id']],
            [
                'lesson_id',
                'exist',
                'skipOnEmpty'     => true,
                'targetClass'     => GrammarLesson::class,
                'targetAttribute' => ['lesson_id' => 'id'],
            ],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getTopic()
    {
        return $this->hasOne(GrammarTopic::class, ['id' => 'topic_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAnswers()
    {
        return $this->hasMany(GrammarAttemptAnswer::class, ['attempt_id' => 'id'])->with('question');
    }
}
