<?php

namespace common\models;

use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * This is the model class for table "{{%course}}".
 *
 * @property int         $id
 * @property string      $title
 * @property string|null $title_en
 * @property string|null $description
 * @property string|null $description_en
 * @property string|null $image
 * @property string|null $enrollment_code_hash
 * @property int|null    $created_at
 * @property int|null    $updated_at
 *
 * @property Word[]      $words
 */
class Course extends ActiveRecord
{
    public const CATEGORY_BASIC_ENGLISH       = 'Basic English';
    public const CATEGORY_BASIC_CHINESE       = 'Basic Chinese';
    public const CATEGORY_COMMUNICATION       = 'Communication & Office';
    public const CATEGORY_SPECIALIZED_ENGLISH = 'Specialized English';
    public const CATEGORY_EXAM_PREPARATION    = 'Exam Preparation';

    /** @var string|null Plain text code accepted only when an administrator updates a course. */
    public $enrollment_code;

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
            [['description', 'description_en'], 'string'],
            [['created_at', 'updated_at'], 'integer'],
            [['title', 'title_en', 'image', 'enrollment_code_hash'], 'string', 'max' => 255],
            ['image', 'url', 'defaultScheme' => 'https', 'skipOnEmpty' => true],
            ['enrollment_code', 'trim'],
            ['enrollment_code', 'string', 'min' => 6, 'max' => 100],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'              => 'ID',
            'title'           => Yii::t('app', 'Course Name'),
            'title_en'        => Yii::t('app', 'English Course Name'),
            'description'     => Yii::t('app', 'Description'),
            'description_en'  => Yii::t('app', 'English Description'),
            'image'           => Yii::t('app', 'Illustration'),
            'enrollment_code' => Yii::t('app', 'New enrollment code'),
            'created_at'      => Yii::t('app', 'Created At'),
            'updated_at'      => Yii::t('app', 'Updated At'),
        ];
    }

    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }

        if ($this->enrollment_code !== null && $this->enrollment_code !== '') {
            $this->enrollment_code_hash = Yii::$app->security->generatePasswordHash($this->enrollment_code);
        }

        return true;
    }

    public function requiresEnrollmentCode(): bool
    {
        return !empty($this->enrollment_code_hash);
    }

    public function validateEnrollmentCode(?string $code): bool
    {
        if (!$this->requiresEnrollmentCode()) {
            return true;
        }

        return is_string($code)
               && $code !== ''
               && Yii::$app->security->validatePassword($code, $this->enrollment_code_hash);
    }

    /**
     * Returns the course title matching the active interface language.
     */
    public function getLocalizedTitle(): string
    {
        if ($this->isEnglish() && trim((string) $this->title_en) !== '') {
            return $this->title_en;
        }

        return $this->title;
    }

    /**
     * Returns the course description matching the active interface language.
     */
    public function getLocalizedDescription(): string
    {
        if ($this->isEnglish() && trim((string) $this->description_en) !== '') {
            return $this->description_en;
        }

        return (string) $this->description;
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
        // Use both stored languages so categorization never changes when the UI language changes.
        $title = mb_strtolower($this->title . ' ' . (string) $this->title_en, 'UTF-8');
        if ($this->titleContains($title, ['basic vocabulary', 'basic english'])) {
            return self::CATEGORY_BASIC_ENGLISH;
        }
        if ($this->titleContains($title, ['specialized'])) {
            return self::CATEGORY_SPECIALIZED_ENGLISH;
        }
        if ($this->titleContains($title, ['communication', 'office'])) {
            return self::CATEGORY_COMMUNICATION;
        }
        if ($this->titleContains($title, ['chinese'])) {
            return self::CATEGORY_BASIC_CHINESE;
        }
        return self::CATEGORY_EXAM_PREPARATION;
    }

    private function titleContains(string $title, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            $candidates = [
                $keyword,
                Yii::t('app', $keyword, [], 'vi-VN'),
                Yii::t('app', $keyword, [], 'en-US'),
            ];
            foreach (array_unique($candidates) as $candidate) {
                if (mb_strpos($title, mb_strtolower($candidate, 'UTF-8'), 0, 'UTF-8') !== false) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @return bool
     */
    private function isEnglish(): bool
    {
        return strncmp(Yii::$app->language, 'en', 2) === 0;
    }
}
