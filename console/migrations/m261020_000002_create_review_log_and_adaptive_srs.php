<?php

use yii\db\Migration;

class m261020_000002_create_review_log_and_adaptive_srs extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%user_word_progress}}', 'ease_factor', $this->decimal(4, 2)->notNull()->defaultValue(2.50));
        $this->addColumn('{{%user_word_progress}}', 'interval_days', $this->integer()->notNull()->defaultValue(0));
        $this->addColumn('{{%user_word_progress}}', 'correct_streak', $this->integer()->notNull()->defaultValue(0));
        $this->addColumn('{{%user_word_progress}}', 'lapse_count', $this->integer()->notNull()->defaultValue(0));

        $this->createTable('{{%review_log}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->integer()->notNull(),
            'word_id' => $this->integer()->notNull(),
            'course_id' => $this->integer()->notNull(),
            'is_correct' => $this->boolean()->notNull(),
            'response_ms' => $this->integer()->null(),
            'level_before' => $this->smallInteger()->notNull(),
            'level_after' => $this->smallInteger()->notNull(),
            'reviewed_at' => $this->integer()->notNull(),
        ]);

        $this->createIndex('idx-review-log-user-time', '{{%review_log}}', ['user_id', 'reviewed_at']);
        $this->createIndex('idx-review-log-user-course-time', '{{%review_log}}', ['user_id', 'course_id', 'reviewed_at']);
        $this->addForeignKey('fk-review-log-user', '{{%review_log}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-review-log-word', '{{%review_log}}', 'word_id', '{{%word}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-review-log-course', '{{%review_log}}', 'course_id', '{{%course}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-review-log-course', '{{%review_log}}');
        $this->dropForeignKey('fk-review-log-word', '{{%review_log}}');
        $this->dropForeignKey('fk-review-log-user', '{{%review_log}}');
        $this->dropTable('{{%review_log}}');

        $this->dropColumn('{{%user_word_progress}}', 'lapse_count');
        $this->dropColumn('{{%user_word_progress}}', 'correct_streak');
        $this->dropColumn('{{%user_word_progress}}', 'interval_days');
        $this->dropColumn('{{%user_word_progress}}', 'ease_factor');
    }
}
