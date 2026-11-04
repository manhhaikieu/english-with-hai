<?php

use yii\db\Migration;

class m261104_000002_add_vocab_battle_friends_and_guesses extends Migration
{
    public function safeUp()
    {
        $this->addColumn('{{%vocab_battle_answer}}', 'wrong_count', $this->smallInteger()->notNull()->defaultValue(0)->after('is_correct'));
        $this->addColumn('{{%vocab_battle_answer}}', 'guesses_json', $this->text()->null()->after('wrong_count'));

        $this->createTable('{{%user_friendship}}', [
            'id' => $this->bigPrimaryKey(),
            'user_low_id' => $this->integer()->notNull(),
            'user_high_id' => $this->integer()->notNull(),
            'requested_by' => $this->integer()->notNull(),
            'status' => $this->string(16)->notNull()->defaultValue('pending'),
            'created_at' => $this->integer()->notNull(),
            'updated_at' => $this->integer()->notNull(),
        ]);
        $this->createIndex('uq-user-friendship-pair', '{{%user_friendship}}', ['user_low_id', 'user_high_id'], true);
        $this->createIndex('idx-user-friendship-requested', '{{%user_friendship}}', ['requested_by', 'status']);
        $this->addForeignKey('fk-user-friendship-low', '{{%user_friendship}}', 'user_low_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-user-friendship-high', '{{%user_friendship}}', 'user_high_id', '{{%user}}', 'id', 'CASCADE');
        $this->addForeignKey('fk-user-friendship-requested', '{{%user_friendship}}', 'requested_by', '{{%user}}', 'id', 'CASCADE');
    }

    public function safeDown()
    {
        $this->dropTable('{{%user_friendship}}');
        $this->dropColumn('{{%vocab_battle_answer}}', 'guesses_json');
        $this->dropColumn('{{%vocab_battle_answer}}', 'wrong_count');
    }
}
