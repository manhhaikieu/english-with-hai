<?php

namespace common\models;

use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

/**
 * Metadata for an explicitly retained, privately stored learner recording.
 *
 * @property int $id
 * @property int $attempt_id
 * @property string $file_path
 * @property string $mime_type
 * @property int $file_size
 * @property int $duration_seconds
 * @property int $created_at
 * @property int $updated_at
 */
class SpeakingAudio extends ActiveRecord
{
    /**
     * @return string
     */
    public static function tableName()
    {
        return '{{%speaking_audio}}';
    }

    /**
     * @return \class-string[]
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * @return array|\mixed[][]|\yii\validators\Validator[]
     */
    public function rules()
    {
        return [
            [['attempt_id', 'file_path', 'mime_type', 'file_size', 'duration_seconds'], 'required'],
            [['attempt_id', 'file_size', 'duration_seconds', 'created_at', 'updated_at'], 'integer'],
            ['attempt_id', 'unique'],
            ['attempt_id', 'exist', 'targetClass' => SkillAttempt::class, 'targetAttribute' => ['attempt_id' => 'id']],
            ['file_path', 'string', 'max' => 255],
            ['mime_type', 'string', 'max' => 100],
            ['file_size', 'integer', 'min' => 1, 'max' => SkillActivity::SPEAKING_AUDIO_MAX_FILE_SIZE],
            ['duration_seconds', 'integer', 'min' => 1, 'max' => SkillActivity::SPEAKING_RECORDING_MAX_SECONDS],
        ];
    }

    /**
     * @return \yii\db\ActiveQuery
     */
    public function getAttempt()
    {
        return $this->hasOne(SkillAttempt::class, ['id' => 'attempt_id']);
    }
}
