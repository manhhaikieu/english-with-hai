<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores the exercise currently opened by a user in a writing course.
 *
 * @property int $id
 * @property int $user_id
 * @property int $course_id
 * @property int $current_word_id
 * @property int $created_at
 * @property int $updated_at
 */
class WritingProgress extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%writing_progress}}';
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [
            TimestampBehavior::class,
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'course_id', 'current_word_id'], 'required'],
            [['user_id', 'course_id', 'current_word_id', 'created_at', 'updated_at'], 'integer'],
            [['user_id', 'course_id'], 'unique', 'targetAttribute' => ['user_id', 'course_id']],
            ['user_id', 'exist', 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            ['course_id', 'exist', 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
            ['current_word_id', 'exist', 'targetClass' => Word::class, 'targetAttribute' => ['current_word_id' => 'id']],
        ];
    }

    /**
     * Resolves the exercise position to restore when opening a course.
     *
     * @param int[]    $wordIds
     * @param int[]    $completedWordIds
     * @param int|null $currentWordId
     * @return int
     */
    public static function resolveInitialIndex(array $wordIds, array $completedWordIds, $currentWordId)
    {
        if ($currentWordId !== null) {
            $currentIndex = array_search((int)$currentWordId, $wordIds, true);
            if ($currentIndex !== false) {
                return (int)$currentIndex;
            }
        }

        $completedLookup = array_flip($completedWordIds);
        foreach ($wordIds as $index => $wordId) {
            if (!isset($completedLookup[$wordId])) {
                return (int)$index;
            }
        }

        return 0;
    }
}
