<?php

namespace common\models;

use Yii;
use common\models\User;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%user_word_progress}}".
 *
 * @property int $id
 * @property int $user_id
 * @property int $word_id
 * @property int $course_id
 * @property int $level
 * @property float $memory_stability
 * @property int|null $last_reviewed_at
 * @property int|null $next_review_at
 * @property string|null $history
 * @property float $ease_factor
 * @property int $interval_days
 * @property int $correct_streak
 * @property int $lapse_count
 *
 * @property User $user
 * @property Word $word
 * @property Course $course
 */
class UserWordProgress extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%user_word_progress}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['user_id', 'word_id', 'course_id'], 'required'],
            [['user_id', 'word_id', 'course_id', 'level', 'last_reviewed_at', 'next_review_at', 'interval_days', 'correct_streak', 'lapse_count'], 'integer'],
            ['level', 'in', 'range' => [1, 2, 3, 4, 5]],
            ['ease_factor', 'number', 'min' => 1.3, 'max' => 3.0],
            ['memory_stability', 'number', 'min' => 0.000001],
            [['history'], 'string'],
            [['level'], 'default', 'value' => 1],
            ['ease_factor', 'default', 'value' => 2.5],
            ['memory_stability', 'default', 'value' => 1.0],
            [['interval_days', 'correct_streak', 'lapse_count'], 'default', 'value' => 0],
            [['user_id', 'word_id', 'course_id'], 'unique', 'targetAttribute' => ['user_id', 'word_id', 'course_id']],
            [['user_id'], 'exist', 'skipOnError' => true, 'targetClass' => User::class, 'targetAttribute' => ['user_id' => 'id']],
            [['word_id'], 'exist', 'skipOnError' => true, 'targetClass' => Word::class, 'targetAttribute' => ['word_id' => 'id']],
            [['course_id'], 'exist', 'skipOnError' => true, 'targetClass' => Course::class, 'targetAttribute' => ['course_id' => 'id']],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'user_id' => 'User ID',
            'word_id' => 'Word ID',
            'course_id' => 'Course ID',
            'level' => 'Level',
            'last_reviewed_at' => 'Last Reviewed At',
            'next_review_at' => 'Next Review At',
            'history' => 'History',
        ];
    }

    /**
     * Gets query for [[User]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUser()
    {
        return $this->hasOne(User::class, ['id' => 'user_id']);
    }

    /**
     * Gets query for [[Word]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getWord()
    {
        return $this->hasOne(Word::class, ['id' => 'word_id']);
    }

    /**
     * Gets query for [[Course]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCourse()
    {
        return $this->hasOne(Course::class, ['id' => 'course_id']);
    }

    /**
     * Get history as a PHP array.
     * @return array
     */
    public function getHistoryArray()
    {
        if (empty($this->history)) {
            return [];
        }
        $data = json_decode($this->history, true);
        return is_array($data) ? $data : [];
    }

    /**
     * Append an entry to the review history.
     * @param bool $isCorrect
     * @param int $oldLevel
     * @param int $newLevel
     * @param int $nextReviewAt
     */
    public function appendHistory($isCorrect, $oldLevel, $newLevel, $nextReviewAt)
    {
        $history = $this->getHistoryArray();
        $history[] = [
            'reviewed_at' => time(),
            'is_correct' => $isCorrect,
            'old_level' => $oldLevel,
            'new_level' => $newLevel,
            'next_review_at' => $nextReviewAt,
        ];
        // Detailed events live in review_log; keep this compatibility snapshot bounded.
        $history = array_slice($history, -100);
        $this->history = json_encode($history, JSON_UNESCAPED_UNICODE);
    }
}
