<?php

namespace common\models;

use Throwable;
use Yii;
use yii\db\ActiveRecord;

class AdminAuditLog extends ActiveRecord
{
    /**
     * {@inheritdoc}
     */
    public static function tableName()
    {
        return '{{%admin_audit_log}}';
    }

    /**
     * {@inheritdoc}
     */
    public function rules()
    {
        return [
            [['action', 'entity_type', 'created_at'], 'required'],
            [['admin_id', 'entity_id', 'created_at'], 'integer'],
            [['metadata_json'], 'string'],
            [['action', 'entity_type'], 'string', 'max' => 64],
        ];
    }

    /**
     * {@inheritdoc}
     */
    public static function recordSafely($action, $entityType, $entityId, array $metadata = [])
    {
        try {
            $adminId = Yii::$app !== null && Yii::$app->has('user') && !Yii::$app->user->isGuest
                ? (int)Yii::$app->user->id
                : null;
            $model   = new self([
                'admin_id'      => $adminId,
                'action'        => (string)$action,
                'entity_type'   => (string)$entityType,
                'entity_id'     => $entityId === null ? null : (int)$entityId,
                'metadata_json' => $metadata ? json_encode($metadata,
                    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                'created_at'    => time(),
            ]);
            if (!$model->save()) {
                Yii::warning(['adminAuditErrors' => $model->getErrors()], __METHOD__);
            }
        } catch (Throwable $exception) {
            Yii::warning('Admin audit logging unavailable: ' . $exception->getMessage(), __METHOD__);
        }
    }
}
