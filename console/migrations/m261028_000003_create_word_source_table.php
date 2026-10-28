<?php

use yii\db\Migration;

class m261028_000003_create_word_source_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%word_source}}', [
            'id' => $this->bigPrimaryKey(),
            'word_id' => $this->integer()->notNull(),
            'source' => $this->string(64)->notNull(),
            'source_ref' => $this->string(255)->notNull()->defaultValue(''),
            'metadata_json' => $this->text(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-word-source-reference', '{{%word_source}}', ['word_id', 'source', 'source_ref'], true);
        $this->createIndex('idx-word-source-source', '{{%word_source}}', ['source']);
        $this->addForeignKey('fk-word-source-word', '{{%word_source}}', 'word_id', '{{%word}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-word-source-word', '{{%word_source}}');
        $this->dropTable('{{%word_source}}');
    }
}
