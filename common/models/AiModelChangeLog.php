<?php

namespace common\models;

use yii\db\ActiveRecord;

class AiModelChangeLog extends ActiveRecord
{

    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%ai_model_change_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['model_type', 'selected_model', 'created_at'], 'required'],
            [['admin_id', 'created_at'], 'integer'],
            [['model_type'], 'string', 'max' => 16],
            [['previous_model', 'selected_model'], 'string', 'max' => 100],
        ];
    }
}
