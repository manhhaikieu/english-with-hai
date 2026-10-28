<?php

namespace common\models;

use common\components\CourseImageStorage;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\Url;
use yii\validators\UrlValidator;

/**
 * This is the model class for table "{{%course}}".
 *
 * @property int         $id
 * @property string      $title
 * @property string|null $title_en
 * @property string|null $description
 * @property string|null $description_en
 * @property string|null $generation_topic
 * @property string|null $target_level
 * @property int|null    $target_word_count
 * @property string|null $generation_source
 * @property string|null $image
 * @property string|null $enrollment_code_hash
 * @property string      $access_mode
 * @property int|null    $created_at
 * @property int|null    $updated_at
 *
 * @property Word[]      $words
 */
class Course extends ActiveRecord
{
    public const ACCESS_FREE = 'free';
    public const ACCESS_CODE = 'code';
    public const IMAGE_STORAGE_PREFIX = 'course-media:';

    public const CATEGORY_BASIC_ENGLISH       = 'Basic English';
    public const CATEGORY_BASIC_CHINESE       = 'Basic Chinese';
    public const CATEGORY_COMMUNICATION       = 'Communication & Office';
    public const CATEGORY_SPECIALIZED_ENGLISH = 'Specialized English';
    public const CATEGORY_EXAM_PREPARATION    = 'Exam Preparation';

    /** @var string|null Plain text code accepted only when an administrator updates a course. */
    public $enrollment_code;

    /** @var \yii\web\UploadedFile|null Illustration uploaded from the admin course form. */
    public $image_upload;

    /** @var string|null Label for a newly-created invite code. */
    public $invite_code_label;

    /** @var string|null Optional expiry date for a newly-created invite code. */
    public $invite_code_expires_on;

    /** @var int|null Optional usage limit for a newly-created invite code. */
    public $invite_code_max_uses;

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
            [['created_at', 'updated_at', 'target_word_count'], 'integer'],
            [['title', 'title_en', 'image', 'enrollment_code_hash'], 'string', 'max' => 255],
            ['generation_topic', 'string', 'max' => 160],
            ['target_level', 'in', 'range' => array_merge(
                \common\models\WordFrequency::getLevels(),
                ['A1-C2', 'A2-C2', 'A1-A2', 'B1-B2', 'C1-C2']
            ), 'skipOnEmpty' => true],
            ['target_word_count', 'integer', 'min' => 10, 'max' => 1000, 'skipOnEmpty' => true],
            ['generation_source', 'in', 'range' => ['ai_assisted'], 'skipOnEmpty' => true],
            ['image', 'validateImageReference'],
            ['image_upload', 'file', 'extensions' => ['png', 'jpg', 'jpeg', 'webp'], 'checkExtensionByMimeType' => true, 'maxSize' => 5 * 1024 * 1024, 'skipOnEmpty' => true],
            ['access_mode', 'in', 'range' => [self::ACCESS_FREE, self::ACCESS_CODE], 'skipOnEmpty' => true],
            ['invite_code_label', 'string', 'max' => 120],
            ['invite_code_expires_on', 'date', 'format' => 'php:Y-m-d', 'skipOnEmpty' => true],
            ['invite_code_max_uses', 'integer', 'min' => 1, 'skipOnEmpty' => true],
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
            'image_upload'    => Yii::t('app', 'Upload image'),
            'access_mode'     => Yii::t('app', 'Enrollment access'),
            'invite_code_label' => Yii::t('app', 'Code label'),
            'invite_code_expires_on' => Yii::t('app', 'Expiry date'),
            'invite_code_max_uses' => Yii::t('app', 'Usage limit'),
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

        $managedKey = $this->extractManagedImageKey($this->image);
        if ($managedKey !== null) {
            $this->image = self::IMAGE_STORAGE_PREFIX . $managedKey;
        }

        if ($this->access_mode === self::ACCESS_FREE) {
            $this->enrollment_code_hash = null;
        }

        return true;
    }

    /**
     * Accepts either a normal remote URL or an application-managed image reference.
     */
    public function validateImageReference($attribute)
    {
        $value = trim((string)$this->$attribute);
        if ($value === '' || $this->extractManagedImageKey($value) !== null) {
            return;
        }

        if (strncmp($value, self::IMAGE_STORAGE_PREFIX, strlen(self::IMAGE_STORAGE_PREFIX)) === 0) {
            $this->addError($attribute, Yii::t('app', 'The stored course image reference is invalid.'));
            return;
        }

        $validator = new UrlValidator(['defaultScheme' => 'https']);
        if (!$validator->validate($value)) {
            $this->addError($attribute, Yii::t('yii', '{attribute} is not a valid URL.', [
                'attribute' => $this->getAttributeLabel($attribute),
            ]));
        }
    }

    /**
     * @return bool
     */
    public function isManagedImage(): bool
    {
        return strncmp((string)$this->image, self::IMAGE_STORAGE_PREFIX, strlen(self::IMAGE_STORAGE_PREFIX)) === 0;
    }

    /**
     * @return string|null
     */
    public function getManagedImageKey(): ?string
    {
        return $this->extractManagedImageKey($this->image);
    }

    /**
     * Returns a browser URL while keeping the database value independent of a domain.
     */
    public function getImageUrl(): string
    {
        $image = trim((string)$this->image);
        $key   = $this->extractManagedImageKey($image);
        if ($key === null) {
            return $image;
        }

        $route = Url::to(['/course/image', 'key' => $key]);
        $base  = rtrim((string)(Yii::$app->params['courseImages']['publicBaseUrl'] ?? ''), '/');
        return $base === '' ? $route : $base . $route;
    }

    /**
     * @param $value
     * @return string|null
     */
    private function extractManagedImageKey($value): ?string
    {
        $value   = trim((string)$value);
        $storage = new CourseImageStorage();
        if (strncmp($value, self::IMAGE_STORAGE_PREFIX, strlen(self::IMAGE_STORAGE_PREFIX)) === 0) {
            return $storage->normalizeKey(substr($value, strlen(self::IMAGE_STORAGE_PREFIX)));
        }

        $parts = parse_url($value);
        if (!is_array($parts)) {
            return null;
        }

        parse_str($parts['query'] ?? '', $query);
        $isImageRoute = isset($parts['path']) && preg_match('#/course/image$#', $parts['path']);
        $queryRoute   = isset($query['r']) ? trim((string)$query['r'], '/') : '';
        if (!$isImageRoute && $queryRoute !== 'course/image') {
            return null;
        }

        return $storage->normalizeKey($query['key'] ?? null);
    }

    /**
     * @return bool
     */
    public function requiresEnrollmentCode(): bool
    {
        return $this->access_mode === self::ACCESS_CODE || !empty($this->enrollment_code_hash);
    }

    /**
     * @param string|null $code
     * @return bool
     */
    public function validateEnrollmentCode(?string $code): bool
    {
        if (!$this->requiresEnrollmentCode()) {
            return true;
        }

        if (!is_string($code) || $code === '') {
            return false;
        }

        if (!empty($this->enrollment_code_hash)
            && Yii::$app->security->validatePassword($code, $this->enrollment_code_hash)) {
            return true;
        }

        return CourseInviteCode::findUsableForCourse((int)$this->id, $code) !== null;
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getInviteCodes()
    {
        return $this->hasMany(CourseInviteCode::class, ['course_id' => 'id'])
            ->orderBy(['created_at' => SORT_DESC, 'id' => SORT_DESC]);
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
