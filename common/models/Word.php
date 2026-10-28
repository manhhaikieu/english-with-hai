<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%word}}".
 *
 * @property int $id
 * @property string $word
 * @property string|null $phonetic
 * @property string $definition
 * @property string|null $audio
 * @property string|null $example
 * @property string|null $example_translation
 * @property string|null $image
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property UserWordProgress[] $userWordProgresses
 * @property WordSource[] $sources
 */
class Word extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%word}}';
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
            [['word', 'definition'], 'required'],
            [['definition', 'example', 'example_translation'], 'string'],
            [['created_at', 'updated_at'], 'integer'],
            [['word', 'phonetic', 'audio', 'image'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'word' => 'Word',
            'phonetic' => 'Phonetic',
            'definition' => 'Definition',
            'audio' => 'Audio',
            'example' => 'Example',
            'example_translation' => 'Example Translation',
            'image' => 'Image',
            'created_at' => 'Created At',
            'updated_at' => 'Updated At',
        ];
    }

    /**
     * Gets query for [[UserWordProgresses]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getUserWordProgresses()
    {
        return $this->hasMany(UserWordProgress::class, ['word_id' => 'id']);
    }

    /**
     * Gets query for [[Courses]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getCourses()
    {
        return $this->hasMany(Course::class, ['id' => 'course_id'])
            ->viaTable('{{%course_word}}', ['word_id' => 'id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getSources()
    {
        return $this->hasMany(WordSource::class, ['word_id' => 'id']);
    }
}
