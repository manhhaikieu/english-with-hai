<?php

namespace common\models;

use common\components\CourseImageStorage;
use Yii;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;
use yii\helpers\Url;

/**
 * This is the model class for table "{{%word}}".
 *
 * @property int                $id
 * @property string             $word
 * @property string|null        $phonetic
 * @property string             $definition
 * @property string|null        $audio
 * @property string|null        $example
 * @property string|null        $example_translation
 * @property string|null        $image
 * @property int|null           $created_at
 * @property int|null           $updated_at
 *
 * @property UserWordProgress[] $userWordProgresses
 * @property WordSource[]       $sources
 */
class Word extends ActiveRecord
{
    public const AUDIO_SPEECH_PREFIX  = 'speech:';
    public const IMAGE_STORAGE_PREFIX = 'word-media:';

    public $audio_mode;
    public $audio_url;
    public $speech_language;
    public $image_upload;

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
            ['example', 'validateContextualExample'],
            [['created_at', 'updated_at'], 'integer'],
            [['word', 'phonetic', 'audio', 'image'], 'string', 'max' => 255],
            ['audio_mode', 'in', 'range' => ['speech', 'url'], 'skipOnEmpty' => true],
            ['speech_language', 'in', 'range' => ['en-US', 'en-GB', 'en-AU', 'zh-CN'], 'skipOnEmpty' => true],
            ['audio_url', 'url', 'defaultScheme' => 'https', 'skipOnEmpty' => true],
            [
                'image_upload',
                'file',
                'extensions'               => ['png', 'jpg', 'jpeg', 'webp'],
                'checkExtensionByMimeType' => true,
                'maxSize'                  => 5 * 1024 * 1024,
                'skipOnEmpty'              => true,
            ],
        ];
    }

    /**
     * Prevents generated placeholder copy from being stored as a learning example.
     *
     * @param string $attribute
     * @return void
     */
    public function validateContextualExample($attribute)
    {
        if (self::isPlaceholderExample($this->$attribute)) {
            $this->addError($attribute, 'Use a contextual sentence containing the vocabulary word.');
        }
    }

    /**
     * @param string|null $example
     * @return bool
     */
    public static function isPlaceholderExample($example)
    {
        return preg_match('/^\s*let(?:\'|’)?s\s+learn\s+the\s+word\s*:/iu', (string)$example) === 1;
    }

    /**
     * @return bool
     */
    public function hasContextualExample()
    {
        return trim((string)$this->example) !== '' && !self::isPlaceholderExample($this->example);
    }

    /**
     * {@inheritdoc}
     */
    public function attributeLabels()
    {
        return [
            'id'                  => 'ID',
            'word'                => 'Word',
            'phonetic'            => 'Phonetic',
            'definition'          => 'Definition',
            'audio'               => 'Audio',
            'example'             => 'Example',
            'example_translation' => 'Example Translation',
            'image'               => 'Image',
            'created_at'          => 'Created At',
            'updated_at'          => 'Updated At',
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

    /**
     * Indicates that pronunciation should use the browser/device speech engine
     * because no stable recorded-audio URL exists for this entry.
     */
    public function usesSynthesizedAudio(): bool
    {
        return strncmp((string)$this->audio, self::AUDIO_SPEECH_PREFIX, strlen(self::AUDIO_SPEECH_PREFIX)) === 0;
    }

    /** Returns only a real playable URL; synthesized references are handled by JavaScript. */
    public function getRecordedAudioUrl(): string
    {
        $audio = trim((string)$this->audio);
        if ($this->usesSynthesizedAudio()) {
            return '';
        }

        if (preg_match('#^https://api\.dictionaryapi\.dev/media/pronunciations/en/#i', $audio)
            && preg_match('/^[a-z][a-z\'’-]*$/iu', trim((string)$this->word))) {
            $slug = strtolower(trim((string)$this->word));
            $slug = str_replace(['’', "'"], '', $slug);
            return 'https://ssl.gstatic.com/dictionary/static/sounds/20200429/'
                . rawurlencode($slug)
                . '--_us_1.mp3';
        }

        return $audio;
    }

    /**
     * @return string
     */
    public function getSpeechLanguage(): string
    {
        if ($this->usesSynthesizedAudio()) {
            $language = trim(substr((string)$this->audio, strlen(self::AUDIO_SPEECH_PREFIX)));
            if (in_array($language, ['en-US', 'zh-CN'], true)) {
                return $language;
            }
        }

        return preg_match('/[\x{3400}-\x{9FFF}]/u', (string)$this->word) ? 'zh-CN' : 'en-US';
    }

    /**
     * @param string $word
     * @return string
     */
    public static function buildSynthesizedAudioReference(string $word): string
    {
        $language = preg_match('/[\x{3400}-\x{9FFF}]/u', $word) ? 'zh-CN' : 'en-US';
        return self::AUDIO_SPEECH_PREFIX . $language;
    }

    /**
     * @return string
     */
    public function getImageUrl(): string
    {
        $image = trim((string)$this->image);
        $key   = $this->extractManagedImageKey($image);
        return $key === null ? $image : Url::to(['/course/image', 'key' => $key]);
    }

    /**
     * @param string $key
     * @return void
     */
    public function setManagedImageKey(string $key): void
    {
        $this->image = self::IMAGE_STORAGE_PREFIX . $key;
    }

    /**
     * @param $insert
     * @return bool
     */
    public function beforeSave($insert)
    {
        if (!parent::beforeSave($insert)) {
            return false;
        }
        $key = $this->extractManagedImageKey($this->image);
        if ($key !== null) {
            $this->image = self::IMAGE_STORAGE_PREFIX . $key;
        }
        return true;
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
        $isImageRoute = isset($parts['path']) && preg_match('#/(?:word|course)/image$#', $parts['path']);
        return $isImageRoute && isset($query['key']) ? $storage->normalizeKey($query['key']) : null;
    }
}
