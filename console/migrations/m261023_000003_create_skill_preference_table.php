<?php

use yii\db\Migration;

class m261023_000003_create_skill_preference_table extends Migration
{
    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $this->createTable('{{%skill_preference}}', [
            'id'              => $this->bigPrimaryKey(),
            'user_id'         => $this->integer()->notNull(),
            'course_id'       => $this->integer()->notNull(),
            'skill'           => $this->string(16)->notNull(),
            'preferred_level' => $this->string(2)->notNull(),
            'created_at'      => $this->integer()->notNull(),
            'updated_at'      => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'uq-skill-preference-user-course-skill',
            '{{%skill_preference}}',
            ['user_id', 'course_id', 'skill'],
            true
        );
        $this->addForeignKey(
            'fk-skill-preference-user',
            '{{%skill_preference}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-skill-preference-course',
            '{{%skill_preference}}',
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
        $this->dropForeignKey('fk-skill-preference-course', '{{%skill_preference}}');
        $this->dropForeignKey('fk-skill-preference-user', '{{%skill_preference}}');
        $this->dropTable('{{%skill_preference}}');
    }
}
