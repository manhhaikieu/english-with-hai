<?php

namespace frontend\models\form;

use common\models\SkillActivity;
use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class SpeakingTranscriptionForm extends Model
{
    public $course_id;
    public $activity_id;
    public $recording_duration_seconds;
    public $consent_to_process;

    /** @var UploadedFile|null */
    public $audio;

    /**
     * @return string
     */
    public function formName()
    {
        return '';
    }

    /**
     * @return array|\mixed[][]|\yii\validators\Validator[]
     */
    public function rules()
    {
        return [
            [['course_id', 'activity_id', 'recording_duration_seconds', 'consent_to_process'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['recording_duration_seconds', 'number', 'min' => 0.1, 'max' => SkillActivity::SPEAKING_RECORDING_MAX_SECONDS],
            ['consent_to_process', 'boolean'],
            ['consent_to_process', 'compare', 'compareValue' => 1, 'operator' => '==',
                'message' => Yii::t('app', 'Please consent before sending the recording for transcription.')],
            ['audio', 'validateAudio', 'skipOnEmpty' => false],
        ];
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateAudio($attribute)
    {
        if (!$this->$attribute instanceof UploadedFile || !$this->$attribute->tempName) {
            $this->addError($attribute, Yii::t('app', 'A valid recording is required.'));
            return;
        }
        if ((int)$this->$attribute->size < 1
            || (int)$this->$attribute->size > SkillActivity::SPEAKING_AUDIO_MAX_FILE_SIZE
        ) {
            $this->addError($attribute, Yii::t('app', 'The recording is too large. Please keep it under 5 MB.'));
            return;
        }
        if (!in_array($this->getDetectedMimeType(), self::getAllowedMimeTypes(), true)) {
            $this->addError($attribute, Yii::t('app', 'This recording format is not supported.'));
        }
    }

    /**
     * @return string
     */
    public function getDetectedMimeType()
    {
        if (!$this->audio instanceof UploadedFile || !is_file($this->audio->tempName)) {
            return '';
        }
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        return strtolower((string)$finfo->file($this->audio->tempName));
    }

    /**
     * @return string[]
     */
    public static function getAllowedMimeTypes()
    {
        return ['audio/webm', 'video/webm', 'audio/ogg', 'application/ogg', 'audio/mp4', 'video/mp4', 'audio/wav', 'audio/x-wav', 'audio/mpeg'];
    }

    /**
     * @return string
     */
    public function getFirstErrorMessage()
    {
        return implode(' ', $this->getFirstErrors());
    }
}
