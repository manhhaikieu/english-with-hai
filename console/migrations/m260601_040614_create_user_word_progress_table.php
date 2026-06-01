<?php

use yii\db\Migration;

/**
 * Handles the creation of table `{{%user_word_progress}}`.
 */
class m260601_040614_create_user_word_progress_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%user_word_progress}}', [
            'id' => $this->primaryKey(),
            'user_id' => $this->integer()->notNull(),
            'word_id' => $this->integer()->notNull(),
            'level' => $this->integer()->notNull()->defaultValue(1),
            'last_reviewed_at' => $this->integer(),
            'next_review_at' => $this->integer(),
            'history' => $this->text(),
        ]);

        // Indexes
        $this->createIndex(
            'idx-user_word_progress-user_id-word_id',
            '{{%user_word_progress}}',
            ['user_id', 'word_id'],
            true
        );

        $this->createIndex(
            'idx-user_word_progress-next_review_at',
            '{{%user_word_progress}}',
            'next_review_at'
        );

        // Foreign Keys
        $this->addForeignKey(
            'fk-user_word_progress-user_id',
            '{{%user_word_progress}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );

        $this->addForeignKey(
            'fk-user_word_progress-word_id',
            '{{%user_word_progress}}',
            'word_id',
            '{{%word}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        // Drop Foreign Keys
        $this->dropForeignKey('fk-user_word_progress-user_id', '{{%user_word_progress}}');
        $this->dropForeignKey('fk-user_word_progress-word_id', '{{%user_word_progress}}');

        // Drop Indexes
        $this->dropIndex('idx-user_word_progress-user_id-word_id', '{{%user_word_progress}}');
        $this->dropIndex('idx-user_word_progress-next_review_at', '{{%user_word_progress}}');

        // Drop Table
        $this->dropTable('{{%user_word_progress}}');
    }
}
