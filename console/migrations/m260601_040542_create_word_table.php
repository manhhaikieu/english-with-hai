<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%word}}`.
 */
class m260601_040542_create_word_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%word}}', [
            'id' => $this->primaryKey(),
            'word' => $this->string(255)->notNull(),
            'phonetic' => $this->string(255),
            'definition' => $this->text()->notNull(),
            'audio' => $this->string(255),
            'example' => $this->text(),
            'example_translation' => $this->text(),
            'image' => $this->string(255),
            'created_at' => $this->integer(),
            'updated_at' => $this->integer(),
        ]);
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropTable('{{%word}}');
    }
}
