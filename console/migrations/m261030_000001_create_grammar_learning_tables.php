<?php

use yii\db\Migration;

class m261030_000001_create_grammar_learning_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%grammar_topic}}', [
            'id'                    => $this->bigPrimaryKey(),
            'slug'                  => $this->string(64)->notNull(),
            'category_vi'           => $this->string(120)->notNull(),
            'category_en'           => $this->string(120)->notNull(),
            'name_vi'               => $this->string(160)->notNull(),
            'name_en'               => $this->string(160)->notNull(),
            'summary_vi'            => $this->text(),
            'summary_en'            => $this->text(),
            'example'               => $this->string(255),
            'prerequisite_topic_id' => $this->bigInteger(),
            'sort_order'            => $this->integer()->notNull()->defaultValue(0),
            'is_extended'           => $this->boolean()->notNull()->defaultValue(false),
            'status'                => $this->string(16)->notNull()->defaultValue('draft'),
            'created_at'            => $this->integer()->notNull(),
            'updated_at'            => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-grammar-topic-slug', '{{%grammar_topic}}', 'slug', true);
        $this->createIndex('idx-grammar-topic-catalog', '{{%grammar_topic}}', ['status', 'category_vi', 'sort_order', 'is_extended']);
        $this->addForeignKey('fk-grammar-topic-prerequisite', '{{%grammar_topic}}', 'prerequisite_topic_id', '{{%grammar_topic}}', 'id', 'SET NULL');

        $this->createTable('{{%grammar_lesson}}', [
            'id'                => $this->bigPrimaryKey(),
            'topic_id'          => $this->bigInteger()->notNull(),
            'slug'              => $this->string(80)->notNull(),
            'title_vi'          => $this->string(180)->notNull(),
            'title_en'          => $this->string(180)->notNull(),
            'objective_vi'      => $this->text(),
            'objective_en'      => $this->text(),
            'content_json'      => $this->text()->notNull(),
            'position'          => $this->smallInteger()->notNull()->defaultValue(1),
            'estimated_minutes' => $this->smallInteger()->notNull()->defaultValue(8),
            'source'            => $this->string(16)->notNull()->defaultValue('manual'),
            'approval_status'   => $this->string(16)->notNull()->defaultValue('approved'),
            'status'            => $this->string(16)->notNull()->defaultValue('draft'),
            'published_at'      => $this->integer(),
            'created_at'        => $this->integer()->notNull(),
            'updated_at'        => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-grammar-lesson-topic-slug', '{{%grammar_lesson}}', ['topic_id', 'slug'], true);
        $this->createIndex('uq-grammar-lesson-topic-position', '{{%grammar_lesson}}', ['topic_id', 'position'], true);
        $this->createIndex('idx-grammar-lesson-status', '{{%grammar_lesson}}', ['topic_id', 'status']);
        $this->addForeignKey('fk-grammar-lesson-topic', '{{%grammar_lesson}}', 'topic_id', '{{%grammar_topic}}', 'id', 'CASCADE');

        $this->createTable('{{%grammar_question}}', [
            'id'                    => $this->bigPrimaryKey(),
            'topic_id'              => $this->bigInteger()->notNull(),
            'lesson_id'             => $this->bigInteger(),
            'scope'                 => $this->string(16)->notNull()->defaultValue('practice'),
            'type'                  => $this->string(24)->notNull(),
            'prompt'                => $this->text()->notNull(),
            'options_json'          => $this->text(),
            'accepted_answers_json' => $this->text()->notNull(),
            'explanation_vi'        => $this->text()->notNull(),
            'explanation_en'        => $this->text(),
            'difficulty'            => $this->smallInteger()->notNull()->defaultValue(1),
            'source'                => $this->string(16)->notNull()->defaultValue('manual'),
            'approval_status'       => $this->string(16)->notNull()->defaultValue('approved'),
            'status'                => $this->string(16)->notNull()->defaultValue('active'),
            'attempt_count'         => $this->integer()->notNull()->defaultValue(0),
            'correct_count'         => $this->integer()->notNull()->defaultValue(0),
            'created_at'            => $this->integer()->notNull(),
            'updated_at'            => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx-grammar-question-bank', '{{%grammar_question}}', ['topic_id', 'scope', 'status', 'approval_status']);
        $this->createIndex('idx-grammar-question-lesson', '{{%grammar_question}}', 'lesson_id');
        $this->addForeignKey('fk-grammar-question-topic', '{{%grammar_question}}', 'topic_id', '{{%grammar_topic}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-grammar-question-lesson', '{{%grammar_question}}', 'lesson_id', '{{%grammar_lesson}}', 'id', 'SET NULL');

        $this->createTable('{{%grammar_lesson_progress}}', [
            'id'             => $this->bigPrimaryKey(),
            'user_id'        => $this->integer()->notNull(),
            'lesson_id'      => $this->bigInteger()->notNull(),
            'current_step'   => $this->smallInteger()->notNull()->defaultValue(0),
            'completed_at'   => $this->integer(),
            'last_viewed_at' => $this->integer()->notNull(),
            'created_at'     => $this->integer()->notNull(),
            'updated_at'     => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-grammar-lesson-progress', '{{%grammar_lesson_progress}}', ['user_id', 'lesson_id'], true);
        $this->createIndex('idx-grammar-lesson-progress-recent', '{{%grammar_lesson_progress}}', ['user_id', 'last_viewed_at']);
        $this->addForeignKey('fk-grammar-lesson-progress-user', '{{%grammar_lesson_progress}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-grammar-lesson-progress-lesson', '{{%grammar_lesson_progress}}', 'lesson_id', '{{%grammar_lesson}}', 'id', 'CASCADE');

        $this->createTable('{{%grammar_topic_progress}}', [
            'id'                => $this->bigPrimaryKey(),
            'user_id'           => $this->integer()->notNull(),
            'topic_id'          => $this->bigInteger()->notNull(),
            'status'            => $this->string(16)->notNull()->defaultValue('new'),
            'completed_lessons' => $this->integer()->notNull()->defaultValue(0),
            'best_score'        => $this->smallInteger(),
            'last_score'        => $this->smallInteger(),
            'mastery_level'     => $this->smallInteger()->notNull()->defaultValue(0),
            'ease_factor'       => $this->decimal(4, 2)->notNull()->defaultValue(2.50),
            'interval_days'     => $this->integer()->notNull()->defaultValue(0),
            'correct_streak'    => $this->integer()->notNull()->defaultValue(0),
            'lapse_count'       => $this->integer()->notNull()->defaultValue(0),
            'last_practiced_at' => $this->integer(),
            'next_review_at'    => $this->integer(),
            'created_at'        => $this->integer()->notNull(),
            'updated_at'        => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-grammar-topic-progress', '{{%grammar_topic_progress}}', ['user_id', 'topic_id'], true);
        $this->createIndex('idx-grammar-topic-progress-due', '{{%grammar_topic_progress}}', ['user_id', 'next_review_at', 'status']);
        $this->addForeignKey('fk-grammar-topic-progress-user', '{{%grammar_topic_progress}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-grammar-topic-progress-topic', '{{%grammar_topic_progress}}', 'topic_id', '{{%grammar_topic}}', 'id', 'CASCADE');

        $this->createTable('{{%grammar_attempt}}', [
            'id'               => $this->bigPrimaryKey(),
            'user_id'          => $this->integer()->notNull(),
            'topic_id'         => $this->bigInteger()->notNull(),
            'lesson_id'        => $this->bigInteger(),
            'mode'             => $this->string(16)->notNull()->defaultValue('practice'),
            'total_questions'  => $this->smallInteger()->notNull(),
            'correct_answers'  => $this->smallInteger()->notNull(),
            'score'            => $this->smallInteger()->notNull(),
            'duration_seconds' => $this->integer()->notNull()->defaultValue(0),
            'completed_at'     => $this->integer()->notNull(),
            'created_at'       => $this->integer()->notNull(),
            'updated_at'       => $this->integer()->notNull(),
        ]);
        $this->createIndex('idx-grammar-attempt-history', '{{%grammar_attempt}}', ['user_id', 'completed_at']);
        $this->createIndex('idx-grammar-attempt-topic', '{{%grammar_attempt}}', ['user_id', 'topic_id', 'score']);
        $this->addForeignKey('fk-grammar-attempt-user', '{{%grammar_attempt}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-grammar-attempt-topic', '{{%grammar_attempt}}', 'topic_id', '{{%grammar_topic}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-grammar-attempt-lesson', '{{%grammar_attempt}}', 'lesson_id', '{{%grammar_lesson}}', 'id', 'SET NULL');

        $this->createTable('{{%grammar_attempt_answer}}', [
            'id'            => $this->bigPrimaryKey(),
            'attempt_id'    => $this->bigInteger()->notNull(),
            'question_id'   => $this->bigInteger()->notNull(),
            'answer_json'   => $this->text()->notNull(),
            'is_correct'    => $this->boolean()->notNull(),
            'response_ms'   => $this->integer(),
            'feedback'      => $this->text(),
            'created_at'    => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-grammar-attempt-answer', '{{%grammar_attempt_answer}}', ['attempt_id', 'question_id'], true);
        $this->createIndex('idx-grammar-answer-question', '{{%grammar_attempt_answer}}', ['question_id', 'is_correct']);
        $this->addForeignKey('fk-grammar-answer-attempt', '{{%grammar_attempt_answer}}', 'attempt_id', '{{%grammar_attempt}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-grammar-answer-question', '{{%grammar_attempt_answer}}', 'question_id', '{{%grammar_question}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('{{%grammar_attempt_answer}}');
        $this->dropTable('{{%grammar_attempt}}');
        $this->dropTable('{{%grammar_topic_progress}}');
        $this->dropTable('{{%grammar_lesson_progress}}');
        $this->dropTable('{{%grammar_question}}');
        $this->dropTable('{{%grammar_lesson}}');
        $this->dropTable('{{%grammar_topic}}');
    }
}
