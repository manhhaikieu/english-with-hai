<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Connects a reusable speech file to every activity that currently uses it.
 *
 * @property int $id
 * @property int $audio_id
 * @property int $activity_id
 * @property int $last_used_at
 * @property int $created_at
 * @property int $updated_at
 */
class SpeechAudioUsage extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%speech_audio_usage}}';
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
            [['audio_id', 'activity_id', 'last_used_at'], 'required'],
            [['audio_id', 'activity_id', 'last_used_at', 'created_at', 'updated_at'], 'integer'],
            [
                'audio_id',
                'exist',
                'targetClass' => SpeechAudioCache::class,
                'targetAttribute' => ['audio_id' => 'id'],
            ],
            [
                'activity_id',
                'exist',
                'targetClass' => SkillActivity::class,
                'targetAttribute' => ['activity_id' => 'id'],
            ],
            [['audio_id', 'activity_id'], 'unique', 'targetAttribute' => ['audio_id', 'activity_id']],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAudio()
    {
        return $this->hasOne(SpeechAudioCache::class, ['id' => 'audio_id']);
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getActivity()
    {
        return $this->hasOne(SkillActivity::class, ['id' => 'activity_id']);
    }
}
