<?php

use yii\db\Migration;

class m261025_000001_create_speaking_audio_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%speaking_audio}}', [
            'id'               => $this->bigPrimaryKey(),
            'attempt_id'       => $this->bigInteger()->notNull(),
            'file_path'        => $this->string(255)->notNull(),
            'mime_type'        => $this->string(100)->notNull(),
            'file_size'        => $this->integer()->notNull(),
            'duration_seconds' => $this->smallInteger()->notNull(),
            'created_at'       => $this->integer()->notNull(),
            'updated_at'       => $this->integer()->notNull(),
        ]);
        $this->createIndex(
            'idx-speaking-audio-attempt',
            '{{%speaking_audio}}',
            'attempt_id',
            true
        );
        $this->addForeignKey(
            'fk-speaking-audio-attempt',
            '{{%speaking_audio}}',
            'attempt_id',
            '{{%skill_attempt}}',
            'id',
            'CASCADE'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-speaking-audio-attempt', '{{%speaking_audio}}');
        $this->dropTable('{{%speaking_audio}}');
    }
}
