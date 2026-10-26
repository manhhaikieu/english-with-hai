<?php

namespace common\models;

use Throwable;
use Yii;
use yii\db\ActiveRecord;

class AiUsageLog extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%ai_usage_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['request_id', 'endpoint', 'method', 'status', 'created_at'], 'required'],
            [['user_id', 'input_tokens', 'output_tokens', 'thinking_tokens', 'cached_tokens', 'total_tokens', 'latency_ms', 'http_status', 'attempt_count', 'created_at'], 'integer'],
            [['request_id', 'error_code'], 'string', 'max' => 64],
            [['endpoint'], 'string', 'max' => 160],
            [['method'], 'string', 'max' => 8],
            [['skill', 'status'], 'string', 'max' => 16],
            [['provider'], 'string', 'max' => 32],
            [['model', 'prompt_version'], 'string', 'max' => 100],
        ];
    }

    /**
     * @param array $attributes
     * @return void
     */
    public static function recordSafely(array $attributes)
    {
        try {
            $model = new self($attributes + ['created_at' => time()]);
            if (!$model->save()) {
                Yii::warning(['aiUsageLogErrors' => $model->getErrors()], __METHOD__);
            }
        } catch (Throwable $exception) {
            Yii::warning('AI usage logging unavailable: ' . $exception->getMessage(), __METHOD__);
        }
    }
}
