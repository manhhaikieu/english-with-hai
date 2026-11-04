<?php

use yii\db\Migration;

class m261104_000001_create_vocab_battle_tables extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%vocab_battle_profile}}', [
            'user_id' => $this->integer()->notNull(),
            'rating' => $this->integer()->notNull()->defaultValue(1000),
            'rated_matches' => $this->integer()->notNull()->defaultValue(0),
            'wins' => $this->integer()->notNull()->defaultValue(0),
            'draws' => $this->integer()->notNull()->defaultValue(0),
            'losses' => $this->integer()->notNull()->defaultValue(0),
            'current_streak' => $this->integer()->notNull()->defaultValue(0),
            'best_streak' => $this->integer()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->addPrimaryKey('pk-vocab-battle-profile', '{{%vocab_battle_profile}}', 'user_id');
        $this->addForeignKey('fk-vocab-battle-profile-user', '{{%vocab_battle_profile}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->createIndex('idx-vocab-battle-profile-rating', '{{%vocab_battle_profile}}', ['rating', 'user_id']);

        $this->createTable('{{%vocab_battle_match}}', [
            'id' => $this->bigPrimaryKey(),
            'public_id' => $this->string(32)->notNull(),
            'mode' => $this->string(16)->notNull(),
            'level' => $this->string(2)->notNull(),
            'status' => $this->string(16)->notNull()->defaultValue('waiting'),
            'rated' => $this->boolean()->notNull()->defaultValue(false),
            'winner_user_id' => $this->integer(),
            'started_at' => $this->integer(),
            'completed_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-vocab-battle-match-public-id', '{{%vocab_battle_match}}', 'public_id', true);
        $this->createIndex('idx-vocab-battle-match-completed', '{{%vocab_battle_match}}', ['status', 'completed_at']);
        $this->addForeignKey('fk-vocab-battle-match-winner', '{{%vocab_battle_match}}', 'winner_user_id', '{{%user}}', 'id', 'SET NULL');

        $this->createTable('{{%vocab_battle_participant}}', [
            'id' => $this->bigPrimaryKey(),
            'match_id' => $this->bigInteger()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'seat' => $this->smallInteger()->notNull(),
            'score' => $this->integer()->notNull()->defaultValue(0),
            'correct_count' => $this->smallInteger()->notNull()->defaultValue(0),
            'response_ms' => $this->integer()->notNull()->defaultValue(0),
            'result' => $this->string(8),
            'rating_before' => $this->integer()->notNull()->defaultValue(1000),
            'rating_after' => $this->integer()->notNull()->defaultValue(1000),
            'weekly_points' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-vocab-battle-participant-user', '{{%vocab_battle_participant}}', ['match_id', 'user_id'], true);
        $this->createIndex('uq-vocab-battle-participant-seat', '{{%vocab_battle_participant}}', ['match_id', 'seat'], true);
        $this->createIndex('idx-vocab-battle-participant-history', '{{%vocab_battle_participant}}', ['user_id', 'match_id']);
        $this->addForeignKey('fk-vocab-battle-participant-match', '{{%vocab_battle_participant}}', 'match_id', '{{%vocab_battle_match}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-vocab-battle-participant-user', '{{%vocab_battle_participant}}', 'user_id', '{{%user}}', 'id', 'CASCADE');

        $this->createTable('{{%vocab_battle_round}}', [
            'id' => $this->bigPrimaryKey(),
            'match_id' => $this->bigInteger()->notNull(),
            'round_number' => $this->smallInteger()->notNull(),
            'word_id' => $this->integer()->notNull(),
            'options_json' => $this->text()->notNull(),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-vocab-battle-round-number', '{{%vocab_battle_round}}', ['match_id', 'round_number'], true);
        $this->addForeignKey('fk-vocab-battle-round-match', '{{%vocab_battle_round}}', 'match_id', '{{%vocab_battle_match}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-vocab-battle-round-word', '{{%vocab_battle_round}}', 'word_id', '{{%word}}', 'id', 'CASCADE');

        $this->createTable('{{%vocab_battle_answer}}', [
            'id' => $this->bigPrimaryKey(),
            'round_id' => $this->bigInteger()->notNull(),
            'user_id' => $this->integer()->notNull(),
            'selected_word_id' => $this->integer(),
            'is_correct' => $this->boolean()->notNull()->defaultValue(false),
            'response_ms' => $this->integer()->notNull(),
            'score' => $this->smallInteger()->notNull()->defaultValue(0),
            'created_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-vocab-battle-answer-user', '{{%vocab_battle_answer}}', ['round_id', 'user_id'], true);
        $this->addForeignKey('fk-vocab-battle-answer-round', '{{%vocab_battle_answer}}', 'round_id', '{{%vocab_battle_round}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-vocab-battle-answer-user', '{{%vocab_battle_answer}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-vocab-battle-answer-selected-word', '{{%vocab_battle_answer}}', 'selected_word_id', '{{%word}}', 'id', 'SET NULL');

        $this->createTable('{{%vocab_battle_mistake}}', [
            'id' => $this->bigPrimaryKey(),
            'user_id' => $this->integer()->notNull(),
            'word_id' => $this->integer()->notNull(),
            'wrong_count' => $this->integer()->notNull()->defaultValue(1),
            'status' => $this->string(16)->notNull()->defaultValue('pending'),
            'last_wrong_at' => $this->integer()->notNull(),
            'reviewed_at' => $this->integer(),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-vocab-battle-mistake-user-word', '{{%vocab_battle_mistake}}', ['user_id', 'word_id'], true);
        $this->createIndex('idx-vocab-battle-mistake-queue', '{{%vocab_battle_mistake}}', ['user_id', 'status', 'last_wrong_at']);
        $this->addForeignKey('fk-vocab-battle-mistake-user', '{{%vocab_battle_mistake}}', 'user_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-vocab-battle-mistake-word', '{{%vocab_battle_mistake}}', 'word_id', '{{%word}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('{{%vocab_battle_mistake}}');
        $this->dropTable('{{%vocab_battle_answer}}');
        $this->dropTable('{{%vocab_battle_round}}');
        $this->dropTable('{{%vocab_battle_participant}}');
        $this->dropTable('{{%vocab_battle_match}}');
        $this->dropTable('{{%vocab_battle_profile}}');
    }
}
