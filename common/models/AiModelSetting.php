<?php

namespace common\models;

use Throwable;
use yii\behaviors\TimestampBehavior;
use yii\db\ActiveRecord;

class AiModelSetting extends ActiveRecord
{
    public const TEXT_MODEL         = 'text_model';
    public const TTS_MODEL          = 'tts_model';
    public const DAILY_TOKEN_BUDGET = 'daily_token_budget';

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%ai_model_setting}}';
    }

    /**
     * {@inheritdoc}
     */
    public static function primaryKey()
    {
        return ['setting_key'];
    }

    /**
     * {@inheritdoc}
     */
    public function behaviors()
    {
        return [TimestampBehavior::class];
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['setting_key', 'setting_value'], 'required'],
            [['updated_by', 'created_at', 'updated_at'], 'integer'],
            [['setting_key'], 'string', 'max' => 32],
            [['setting_value'], 'string', 'max' => 255],
        ];
    }

    /**
     * @param $key
     * @param $default
     * @return int|mixed|string|null
     */
    public static function getValue($key, $default = null)
    {
        try {
            $value = static::find()->select('setting_value')->where(['setting_key' => $key])->scalar();
            return $value === false ? $default : $value;
        } catch (Throwable $exception) {
            return $default;
        }
    }

    /**
     * @param $key
     * @param $value
     * @param $adminId
     * @return bool
     * @throws \yii\db\Exception
     */
    public static function setValue($key, $value, $adminId = null)
    {
        $model                = static::findOne($key) ?: new static(['setting_key' => $key]);
        $model->setting_value = (string)$value;
        $model->updated_by    = $adminId;
        return $model->save();
    }
}
