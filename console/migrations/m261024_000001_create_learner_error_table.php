<?php

use yii\db\Migration;

class m261024_000001_create_learner_error_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%learner_error}}', [
            'id'               => $this->primaryKey(),
            'user_id'          => $this->integer()->notNull(),
            'course_id'        => $this->integer()->notNull(),
            'skill'            => $this->string(16)->notNull(),
            'level'            => $this->string(8)->notNull(),
            'error_code'       => $this->string(64)->notNull(),
            'category'         => $this->string(64)->notNull(),
            'message'          => $this->text()->notNull(),
            'sample_text'      => $this->text()->null(),
            'correction'       => $this->text()->null(),
            'occurrence_count' => $this->integer()->notNull()->defaultValue(1),
            'last_attempt_id'  => $this->bigInteger()->null(),
            'first_seen_at'    => $this->integer()->notNull(),
            'last_seen_at'     => $this->integer()->notNull(),
            'created_at'       => $this->integer()->notNull(),
            'updated_at'       => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'uq-learner-error-context-code',
            '{{%learner_error}}',
            ['user_id', 'course_id', 'skill', 'level', 'error_code'],
            true
        );
        $this->createIndex(
            'idx-learner-error-review',
            '{{%learner_error}}',
            ['user_id', 'skill', 'last_seen_at']
        );
        $this->addForeignKey('fk-learner-error-user', '{{%learner_error}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-learner-error-course', '{{%learner_error}}', 'course_id', '{{%course}}', 'id', 'CASCADE');
        $this->addForeignKey(
            'fk-learner-error-last-attempt',
            '{{%learner_error}}',
            'last_attempt_id',
            '{{%skill_attempt}}',
            'id',
            'SET NULL'
        );
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-learner-error-last-attempt', '{{%learner_error}}');
        $this->dropForeignKey('fk-learner-error-course', '{{%learner_error}}');
        $this->dropForeignKey('fk-learner-error-user', '{{%learner_error}}');
        $this->dropTable('{{%learner_error}}');
    }
}
