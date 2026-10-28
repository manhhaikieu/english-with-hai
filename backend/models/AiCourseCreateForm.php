<?php

namespace backend\models;

use common\models\WordFrequency;
use Yii;
use yii\base\Model;

class AiCourseCreateForm extends Model
{
    public $topic;
    public $title;
    public $level = 'A2-C2';
    public $word_count = 300;

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['topic', 'level', 'word_count'], 'required'],
            [['topic', 'title'], 'trim'],
            ['topic', 'string', 'min' => 3, 'max' => 160],
            ['title', 'string', 'max' => 255],
            ['level', 'in', 'range' => array_keys(self::getLevelOptions())],
            ['word_count', 'integer', 'min' => 10, 'max' => 1000],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'topic'      => Yii::t('app', 'Course topic'),
            'title'      => Yii::t('app', 'Course name (optional)'),
            'level'      => Yii::t('app', 'Level range'),
            'word_count' => Yii::t('app', 'Target vocabulary size'),
        ];
    }

    /**
     * @return array
     */
    public static function getLevelOptions()
    {
        return [
            'A1-C2' => Yii::t('app', 'All levels (A1–C2)'),
            'A2-C2' => Yii::t('app', 'General knowledge (A2–C2)'),
            'A1-A2' => Yii::t('app', 'Beginner (A1–A2)'),
            'B1-B2' => Yii::t('app', 'Intermediate (B1–B2)'),
            'C1-C2' => Yii::t('app', 'Advanced (C1–C2)'),
            WordFrequency::LEVEL_A1 => 'A1',
            WordFrequency::LEVEL_A2 => 'A2',
            WordFrequency::LEVEL_B1 => 'B1',
            WordFrequency::LEVEL_B2 => 'B2',
            WordFrequency::LEVEL_C1 => 'C1',
            WordFrequency::LEVEL_C2 => 'C2',
        ];
    }
}
