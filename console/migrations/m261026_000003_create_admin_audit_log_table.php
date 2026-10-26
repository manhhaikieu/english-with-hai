<?php

use yii\db\Migration;

class m261026_000003_create_admin_audit_log_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%admin_audit_log}}', [
            'id' => $this->bigPrimaryKey(),
            'admin_id' => $this->integer(),
            'action' => $this->string(64)->notNull(),
            'entity_type' => $this->string(64)->notNull(),
            'entity_id' => $this->bigInteger(),
            'metadata_json' => $this->text(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx-admin-audit-entity-created', '{{%admin_audit_log}}', ['entity_type', 'entity_id', 'created_at']);
        $this->createIndex('idx-admin-audit-admin-created', '{{%admin_audit_log}}', ['admin_id', 'created_at']);
        $this->addForeignKey('fk-admin-audit-admin', '{{%admin_audit_log}}', 'admin_id', '{{%user}}', 'id', 'SET NULL');
    }

    public function safeDown()
    {
        $this->dropTable('{{%admin_audit_log}}');
    }
}
