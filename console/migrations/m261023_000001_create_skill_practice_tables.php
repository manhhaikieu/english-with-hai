<?php

use yii\db\Migration;

class m261023_000001_create_skill_practice_tables extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%skill_activity}}', [
            'id'            => $this->bigPrimaryKey(),
            'course_id'     => $this->integer(),
            'skill'         => $this->string(16)->notNull(),
            'activity_type' => $this->string(32)->notNull(),
            'level'         => $this->string(2)->notNull(),
            'topic'         => $this->string(100)->notNull(),
            'content_json'  => $this->text()->notNull(),
            'source'        => $this->string(32)->notNull()->defaultValue('manual'),
            'status'        => $this->string(16)->notNull()->defaultValue('draft'),
            'content_hash'  => $this->string(64)->notNull(),
            'created_at'    => $this->integer()->notNull(),
            'updated_at'    => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'idx-skill-activity-course-skill-level-status',
            '{{%skill_activity}}',
            ['course_id', 'skill', 'level', 'status']
        );
        $this->createIndex(
            'idx-skill-activity-content-hash',
            '{{%skill_activity}}',
            'content_hash',
            true
        );
        $this->addForeignKey(
            'fk-skill-activity-course',
            '{{%skill_activity}}',
            'course_id',
            '{{%course}}',
            'id',
            'CASCADE'
        );

        $this->createTable('{{%skill_attempt}}', [
            'id'               => $this->bigPrimaryKey(),
            'user_id'          => $this->integer()->notNull(),
            'course_id'        => $this->integer()->notNull(),
            'activity_id'      => $this->bigInteger()->notNull(),
            'skill'            => $this->string(16)->notNull(),
            'activity_type'    => $this->string(32)->notNull(),
            'level'            => $this->string(2)->notNull(),
            'answer_json'      => $this->text()->notNull(),
            'score'            => $this->smallInteger(),
            'feedback_json'    => $this->text(),
            'ai_metadata_json' => $this->text(),
            'duration_seconds' => $this->integer()->notNull()->defaultValue(0),
            'completed_at'     => $this->integer(),
            'created_at'       => $this->integer()->notNull(),
            'updated_at'       => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'idx-skill-attempt-user-course-skill-level-created',
            '{{%skill_attempt}}',
            ['user_id', 'course_id', 'skill', 'level', 'created_at']
        );
        $this->createIndex(
            'idx-skill-attempt-activity',
            '{{%skill_attempt}}',
            'activity_id'
        );
        $this->addForeignKey(
            'fk-skill-attempt-user',
            '{{%skill_attempt}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-skill-attempt-course',
            '{{%skill_attempt}}',
            'course_id',
            '{{%course}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-skill-attempt-activity',
            '{{%skill_attempt}}',
            'activity_id',
            '{{%skill_activity}}',
            'id',
            'CASCADE'
        );

        $this->createTable('{{%skill_progress}}', [
            'id'                  => $this->bigPrimaryKey(),
            'user_id'             => $this->integer()->notNull(),
            'course_id'           => $this->integer()->notNull(),
            'skill'               => $this->string(16)->notNull(),
            'level'               => $this->string(2)->notNull(),
            'activity_type'       => $this->string(32)->notNull(),
            'current_activity_id' => $this->bigInteger(),
            'completed_count'     => $this->integer()->notNull()->defaultValue(0),
            'attempt_count'       => $this->integer()->notNull()->defaultValue(0),
            'last_score'          => $this->smallInteger(),
            'last_practiced_at'   => $this->integer(),
            'created_at'          => $this->integer()->notNull(),
            'updated_at'          => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'idx-skill-progress-context',
            '{{%skill_progress}}',
            ['user_id', 'course_id', 'skill', 'level', 'activity_type'],
            true
        );
        $this->createIndex(
            'idx-skill-progress-current-activity',
            '{{%skill_progress}}',
            'current_activity_id'
        );
        $this->createIndex(
            'idx-skill-progress-last-practiced',
            '{{%skill_progress}}',
            ['user_id', 'last_practiced_at']
        );
        $this->addForeignKey(
            'fk-skill-progress-user',
            '{{%skill_progress}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-skill-progress-course',
            '{{%skill_progress}}',
            'course_id',
            '{{%course}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-skill-progress-current-activity',
            '{{%skill_progress}}',
            'current_activity_id',
            '{{%skill_activity}}',
            'id',
            'SET NULL'
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->dropForeignKey('fk-skill-progress-current-activity', '{{%skill_progress}}');
        $this->dropForeignKey('fk-skill-progress-course', '{{%skill_progress}}');
        $this->dropForeignKey('fk-skill-progress-user', '{{%skill_progress}}');
        $this->dropTable('{{%skill_progress}}');

        $this->dropForeignKey('fk-skill-attempt-activity', '{{%skill_attempt}}');
        $this->dropForeignKey('fk-skill-attempt-course', '{{%skill_attempt}}');
        $this->dropForeignKey('fk-skill-attempt-user', '{{%skill_attempt}}');
        $this->dropTable('{{%skill_attempt}}');

        $this->dropForeignKey('fk-skill-activity-course', '{{%skill_activity}}');
        $this->dropTable('{{%skill_activity}}');
    }
}
