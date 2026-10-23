<?php

use yii\db\Migration;

class m261022_000001_create_writing_attempt_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%writing_attempt}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->integer()->notNull(),
            'course_id' => $this->integer()->notNull(),
            'word_id' => $this->integer()->notNull(),
            'answer' => $this->text()->notNull(),
            'score' => $this->smallInteger()->notNull(),
            'status' => $this->string(16)->notNull(),
            'strengths' => $this->text()->notNull(),
            'improvements' => $this->text()->notNull(),
            'submitted_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx-writing-attempt-user-course-time', '{{%writing_attempt}}', ['user_id', 'course_id', 'submitted_at']);
        $this->createIndex('idx-writing-attempt-user-word-score', '{{%writing_attempt}}', ['user_id', 'word_id', 'score']);
        $this->addForeignKey('fk-writing-attempt-user', '{{%writing_attempt}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-writing-attempt-course', '{{%writing_attempt}}', 'course_id', '{{%course}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-writing-attempt-word', '{{%writing_attempt}}', 'word_id', '{{%word}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-writing-attempt-word', '{{%writing_attempt}}');
        $this->dropForeignKey('fk-writing-attempt-course', '{{%writing_attempt}}');
        $this->dropForeignKey('fk-writing-attempt-user', '{{%writing_attempt}}');
        $this->dropTable('{{%writing_attempt}}');
    }
}
