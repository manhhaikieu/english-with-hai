<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%course}}".
 *
 * @property int $id
 * @property string $title
 * @property string|null $description
 * @property string|null $image
 * @property int|null $created_at
 * @property int|null $updated_at
 *
 * @property Word[] $words
 */
class Course extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%course}}';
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
            [['title'], 'required'],
            [['description'], 'string'],
            [['created_at', 'updated_at'], 'integer'],
            [['title', 'image'], 'string', 'max' => 255],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id' => 'ID',
            'title' => 'Tên Khóa Học',
            'description' => 'Mô Tả',
            'image' => 'Hình Ảnh Minh Họa',
            'created_at' => 'Ngày Tạo',
            'updated_at' => 'Ngày Cập Nhật',
        ];
    }

    /**
     * Gets query for [[Words]].
     *
     * @return \yii\db\ActiveQuery
     */
    public function getWords()
    {
        return $this->hasMany(Word::class, ['id' => 'word_id'])
            ->viaTable('{{%course_word}}', ['course_id' => 'id']);
    }

    /**
     * Returns the dynamic category group for the course.
     * @return string
     */
    public function getCategory()
    {
        $title = mb_strtolower($this->title, 'UTF-8');
        if (strpos($title, 'từ vựng cơ bản') !== false || strpos($title, 'tiếng anh cơ bản') !== false) {
            return 'Tiếng Anh cơ bản';
        }
        if (strpos($title, 'chuyên ngành') !== false) {
            return 'Tiếng Anh chuyên ngành';
        }
        if (strpos($title, 'giao tiếp') !== false || strpos($title, 'công sở') !== false) {
            return 'Giao tiếp & Công sở';
        }
        if (strpos($title, 'tiếng trung') !== false) {
            return 'Tiếng Trung cơ bản';
        }
        return 'Luyện thi chứng chỉ';
    }
}
