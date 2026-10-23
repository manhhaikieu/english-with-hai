<?php

use yii\db\Migration;

class m261023_000003_create_speech_audio_cache_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%speech_audio_cache}}', [
            'id'           => $this->bigPrimaryKey(),
            'content_hash' => $this->string(64)->notNull(),
            'file_path'    => $this->string()->notNull(),
            'mime_type'    => $this->string(100)->notNull(),
            'file_size'    => $this->bigInteger()->notNull(),
            'model'        => $this->string()->notNull(),
            'voice'        => $this->string()->notNull(),
            'speech_rate'  => $this->decimal(4, 2)->notNull()->defaultValue(1.0),
            'language'     => $this->string(16)->notNull()->defaultValue('en-US'),
            'created_at'   => $this->integer()->notNull(),
            'updated_at'   => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'idx-speech-audio-cache-content-hash',
            '{{%speech_audio_cache}}',
            'content_hash',
            true
        );
        $this->createIndex(
            'idx-speech-audio-cache-updated-at',
            '{{%speech_audio_cache}}',
            'updated_at'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%speech_audio_cache}}');
    }
}
