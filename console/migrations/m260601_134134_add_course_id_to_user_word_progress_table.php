<?php

use yii\db\Migration;

/**
 * Handles adding columns to table `{{%user_word_progress}}`.
 */
class m260601_134134_add_course_id_to_user_word_progress_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        // 1. Truncate table to clear old data
        $this->truncateTable('{{%user_word_progress}}');
        
        // 2. Drop foreign key that depends on the index
        $this->dropForeignKey('fk-user_word_progress-user_id', '{{%user_word_progress}}');
        
        // 3. Drop old unique index
        $this->dropIndex('idx-user_word_progress-user_id-word_id', '{{%user_word_progress}}');
        
        // 4. Add course_id column
        $this->addColumn('{{%user_word_progress}}', 'course_id', $this->integer()->notNull()->after('word_id'));
        
        // 5. Create new unique index
        $this->createIndex(
            'idx-unique-user-word-course',
            '{{%user_word_progress}}',
            ['user_id', 'word_id', 'course_id'],
            true
        );
        
        // 6. Re-add foreign key constraint for user_id
        $this->addForeignKey(
            'fk-user_word_progress-user_id',
            '{{%user_word_progress}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
        
        // 7. Add foreign key constraint for course_id
        $this->addForeignKey(
            'fk-user_word_progress-course_id',
            '{{%user_word_progress}}',
            'course_id',
            '{{%course}}',
            'id',
            'CASCADE'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-user_word_progress-course_id', '{{%user_word_progress}}');
        $this->dropIndex('idx-unique-user-word-course', '{{%user_word_progress}}');
        $this->dropColumn('{{%user_word_progress}}', 'course_id');
        
        $this->createIndex(
            'user_id',
            '{{%user_word_progress}}',
            ['user_id', 'word_id'],
            true
        );
    }
}
