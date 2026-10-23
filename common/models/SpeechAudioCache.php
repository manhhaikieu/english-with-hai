<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Stores metadata for reusable, privately stored speech audio files.
 *
 * @property int $id
 * @property string $content_hash
 * @property string $file_path
 * @property string $mime_type
 * @property int $file_size
 * @property string $model
 * @property string $voice
 * @property float $speech_rate
 * @property string $language
 * @property int $last_accessed_at
 * @property int $created_at
 * @property int $updated_at
 */
class SpeechAudioCache extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%speech_audio_cache}}';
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
            [[
                'content_hash',
                'file_path',
                'mime_type',
                'file_size',
                'model',
                'voice',
                'speech_rate',
                'language',
            ], 'required'],
            [['file_size', 'last_accessed_at', 'created_at', 'updated_at'], 'integer'],
            ['speech_rate', 'number', 'min' => 0.5, 'max' => 1.5],
            ['content_hash', 'string', 'length' => 64],
            ['content_hash', 'unique'],
            [['file_path', 'model', 'voice'], 'string', 'max' => 255],
            ['mime_type', 'string', 'max' => 100],
            ['language', 'string', 'max' => 16],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getUsages()
    {
        return $this->hasMany(SpeechAudioUsage::class, ['audio_id' => 'id']);
    }
}
