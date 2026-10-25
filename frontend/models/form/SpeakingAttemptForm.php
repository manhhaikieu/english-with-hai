<?php

namespace frontend\models\form;

use common\models\SkillActivity;
use common\models\SkillAttempt;
use Yii;
use yii\base\Model;
use yii\web\UploadedFile;

class SpeakingAttemptForm extends Model
{
    public $course_id;
    public $activity_id;
    public $transcript;
    public $transcript_confirmed;
    public $recording_duration_seconds;
    public $duration_seconds = 0;
    public $recording_source = 'manual';
    public $retain_audio = 0;

    /** @var UploadedFile|null */
    public $recording_audio;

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
            [['course_id', 'activity_id', 'transcript', 'transcript_confirmed', 'recording_duration_seconds'], 'required'],
            [['course_id', 'activity_id'], 'integer', 'min' => 1],
            ['transcript', 'trim'],
            ['transcript', 'string', 'min' => 1, 'max' => SkillActivity::SPEAKING_TRANSCRIPT_MAX_LENGTH],
            ['transcript_confirmed', 'boolean'],
            ['transcript_confirmed', 'compare', 'compareValue' => 1, 'operator' => '==',
                'message' => Yii::t('app', 'Please confirm the transcript before submitting.')],
            ['recording_duration_seconds', 'number', 'min' => 0.1, 'max' => SkillActivity::SPEAKING_RECORDING_MAX_SECONDS],
            ['duration_seconds', 'integer', 'min' => 0, 'max' => SkillAttempt::MAX_DURATION_SECONDS],
            ['recording_source', 'in', 'range' => ['recorded', 'manual']],
            ['retain_audio', 'boolean'],
            ['recording_audio', 'validateRetainedAudio', 'skipOnEmpty' => false],
        ];
    }

    /**
     * @param $attribute
     * @return void
     */
    public function validateRetainedAudio($attribute)
    {
        if (!(bool)$this->retain_audio) {
            return;
        }
        if (!$this->$attribute instanceof UploadedFile) {
            $this->addError($attribute, Yii::t('app', 'Record audio before choosing to save it.'));
            return;
        }
        $validator = new SpeakingTranscriptionForm(['audio' => $this->$attribute]);
        $validator->validateAudio('audio');
        if ($validator->hasErrors('audio')) {
            $this->addError($attribute, $validator->getFirstError('audio'));
        }
    }

    /**
     * @return string
     */
    public function getFirstErrorMessage()
    {
        return implode(' ', $this->getFirstErrors());
    }
}
