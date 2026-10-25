<?php

use yii\db\Migration;

class m261026_000001_create_learner_personalization_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%learner_skill_profile}}', [
            'id'                     => $this->bigPrimaryKey(),
            'user_id'                => $this->integer()->notNull(),
            'course_id'              => $this->integer()->notNull(),
            'skill'                  => $this->string(16)->notNull(),
            'level'                  => $this->string(2)->notNull(),
            'attempt_count'          => $this->integer()->notNull()->defaultValue(0),
            'scored_attempt_count'   => $this->integer()->notNull()->defaultValue(0),
            'completed_count'        => $this->integer()->notNull()->defaultValue(0),
            'average_score'          => $this->decimal(5, 2),
            'recent_average_score'   => $this->decimal(5, 2),
            'best_score'             => $this->smallInteger(),
            'last_score'             => $this->smallInteger(),
            'trend'                  => $this->decimal(5, 2),
            'proficiency_state'      => $this->string(16)->notNull()->defaultValue('new'),
            'last_attempt_at'        => $this->integer(),
            'created_at'             => $this->integer()->notNull(),
            'updated_at'             => $this->integer()->notNull(),
        ]);
        $this->createIndex(
            'uq-learner-skill-profile-context',
            '{{%learner_skill_profile}}',
            ['user_id', 'course_id', 'skill', 'level'],
            true
        );
        $this->createIndex(
            'idx-learner-skill-profile-strength',
            '{{%learner_skill_profile}}',
            ['user_id', 'course_id', 'average_score']
        );
        $this->addForeignKey('fk-learner-skill-profile-user', '{{%learner_skill_profile}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-learner-skill-profile-course', '{{%learner_skill_profile}}', 'course_id', '{{%course}}', 'id', 'CASCADE');

        $this->createTable('{{%review_item}}', [
            'id'              => $this->bigPrimaryKey(),
            'user_id'         => $this->integer()->notNull(),
            'course_id'       => $this->integer()->notNull(),
            'skill'           => $this->string(16)->notNull(),
            'level'           => $this->string(2)->notNull(),
            'source_type'     => $this->string(24)->notNull(),
            'source_id'       => $this->bigInteger(),
            'source_key'      => $this->string(128)->notNull(),
            'activity_id'     => $this->bigInteger(),
            'last_attempt_id' => $this->bigInteger(),
            'title'           => $this->string(160)->notNull(),
            'reason'          => $this->text()->notNull(),
            'priority'        => $this->smallInteger()->notNull()->defaultValue(50),
            'status'          => $this->string(16)->notNull()->defaultValue('pending'),
            'due_at'          => $this->integer()->notNull(),
            'completed_at'    => $this->integer(),
            'created_at'      => $this->integer()->notNull(),
            'updated_at'      => $this->integer()->notNull(),
        ]);
        $this->createIndex(
            'uq-review-item-source',
            '{{%review_item}}',
            ['user_id', 'course_id', 'source_key'],
            true
        );
        $this->createIndex(
            'idx-review-item-queue',
            '{{%review_item}}',
            ['user_id', 'course_id', 'status', 'due_at', 'priority']
        );
        $this->addForeignKey('fk-review-item-user', '{{%review_item}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-review-item-course', '{{%review_item}}', 'course_id', '{{%course}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-review-item-activity', '{{%review_item}}', 'activity_id', '{{%skill_activity}}', 'id', 'SET NULL');
        $this->addForeignKey('fk-review-item-last-attempt', '{{%review_item}}', 'last_attempt_id', '{{%skill_attempt}}', 'id', 'SET NULL');
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-review-item-last-attempt', '{{%review_item}}');
        $this->dropForeignKey('fk-review-item-activity', '{{%review_item}}');
        $this->dropForeignKey('fk-review-item-course', '{{%review_item}}');
        $this->dropForeignKey('fk-review-item-user', '{{%review_item}}');
        $this->dropTable('{{%review_item}}');

        $this->dropForeignKey('fk-learner-skill-profile-course', '{{%learner_skill_profile}}');
        $this->dropForeignKey('fk-learner-skill-profile-user', '{{%learner_skill_profile}}');
        $this->dropTable('{{%learner_skill_profile}}');
    }
}
