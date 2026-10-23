<?php

use yii\db\Migration;

class m261023_000004_harden_speech_audio_storage extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $now = time();
        $this->addColumn(
            '{{%speech_audio_cache}}',
            'last_accessed_at',
            $this->integer()->notNull()->defaultValue($now)->after('language')
        );
        $this->createIndex(
            'idx-speech-audio-cache-last-accessed-at',
            '{{%speech_audio_cache}}',
            'last_accessed_at'
        );

        $this->createTable('{{%speech_audio_usage}}', [
            'id'           => $this->bigPrimaryKey(),
            'audio_id'     => $this->bigInteger()->notNull(),
            'activity_id'  => $this->bigInteger()->notNull(),
            'last_used_at' => $this->integer()->notNull(),
            'created_at'   => $this->integer()->notNull(),
            'updated_at'   => $this->integer()->notNull(),
        ]);
        $this->createIndex(
            'idx-speech-audio-usage-audio-activity',
            '{{%speech_audio_usage}}',
            ['audio_id', 'activity_id'],
            true
        );
        $this->createIndex(
            'idx-speech-audio-usage-activity',
            '{{%speech_audio_usage}}',
            'activity_id'
        );
        $this->createIndex(
            'idx-speech-audio-usage-last-used-at',
            '{{%speech_audio_usage}}',
            'last_used_at'
        );
        $this->addForeignKey(
            'fk-speech-audio-usage-audio',
            '{{%speech_audio_usage}}',
            'audio_id',
            '{{%speech_audio_cache}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-speech-audio-usage-activity',
            '{{%speech_audio_usage}}',
            'activity_id',
            '{{%skill_activity}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-speech-audio-usage-activity', '{{%speech_audio_usage}}');
        $this->dropForeignKey('fk-speech-audio-usage-audio', '{{%speech_audio_usage}}');
        $this->dropTable('{{%speech_audio_usage}}');
        $this->dropIndex('idx-speech-audio-cache-last-accessed-at', '{{%speech_audio_cache}}');
        $this->dropColumn('{{%speech_audio_cache}}', 'last_accessed_at');
    }
}
