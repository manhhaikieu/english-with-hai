<?php

use yii\db\Migration;

class m261026_000002_create_ai_operations_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%ai_usage_log}}', [
            'id' => $this->bigPrimaryKey(),
            'request_id' => $this->string(64)->notNull(),
            'user_id' => $this->integer(),
            'endpoint' => $this->string(160)->notNull(),
            'method' => $this->string(8)->notNull(),
            'skill' => $this->string(16),
            'provider' => $this->string(32),
            'model' => $this->string(100),
            'prompt_version' => $this->string(100),
            'input_tokens' => $this->integer(),
            'output_tokens' => $this->integer(),
            'thinking_tokens' => $this->integer(),
            'cached_tokens' => $this->integer(),
            'total_tokens' => $this->integer(),
            'latency_ms' => $this->integer(),
            'status' => $this->string(16)->notNull(),
            'http_status' => $this->smallInteger(),
            'error_code' => $this->string(64),
            'attempt_count' => $this->smallInteger()->notNull()->defaultValue(1),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx-ai-usage-created-status', '{{%ai_usage_log}}', ['created_at', 'status']);
        $this->createIndex('idx-ai-usage-model-created', '{{%ai_usage_log}}', ['model', 'created_at']);
        $this->createIndex('idx-ai-usage-endpoint-created', '{{%ai_usage_log}}', ['endpoint', 'created_at']);
        $this->createIndex('idx-ai-usage-request', '{{%ai_usage_log}}', 'request_id');
        $this->addForeignKey('fk-ai-usage-user', '{{%ai_usage_log}}', 'user_id', '{{%user}}', 'id', 'SET NULL');

        $this->createTable('{{%ai_model_setting}}', [
            'setting_key' => $this->string(32)->notNull(),
            'setting_value' => $this->string(255)->notNull(),
            'updated_by' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
            'PRIMARY KEY ([[setting_key]])',
        ]);
        $this->addForeignKey('fk-ai-model-setting-admin', '{{%ai_model_setting}}', 'updated_by', '{{%user}}', 'id', 'SET NULL');

        $this->createTable('{{%ai_model_change_log}}', [
            'id' => $this->bigPrimaryKey(),
            'admin_id' => $this->integer(),
            'model_type' => $this->string(16)->notNull(),
            'previous_model' => $this->string(100),
            'selected_model' => $this->string(100)->notNull(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx-ai-model-change-created', '{{%ai_model_change_log}}', 'created_at');
        $this->addForeignKey('fk-ai-model-change-admin', '{{%ai_model_change_log}}', 'admin_id', '{{%user}}', 'id', 'SET NULL');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-ai-model-change-admin', '{{%ai_model_change_log}}');
        $this->dropTable('{{%ai_model_change_log}}');
        $this->dropForeignKey('fk-ai-model-setting-admin', '{{%ai_model_setting}}');
        $this->dropTable('{{%ai_model_setting}}');
        $this->dropForeignKey('fk-ai-usage-user', '{{%ai_usage_log}}');
        $this->dropTable('{{%ai_usage_log}}');
    }
}
