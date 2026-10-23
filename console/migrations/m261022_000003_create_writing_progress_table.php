<?php

use yii\db\Migration;
use yii\db\Query;

class m261022_000003_create_writing_progress_table extends Migration
{
    public function safeUp()
    {
        $this->createTable('{{%writing_progress}}', [
            'id'              => $this->bigPrimaryKey(),
            'user_id'         => $this->integer()->notNull(),
            'course_id'       => $this->integer()->notNull(),
            'current_word_id' => $this->integer()->notNull(),
            'created_at'      => $this->integer()->notNull(),
            'updated_at'      => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'idx-writing-progress-user-course',
            '{{%writing_progress}}',
            ['user_id', 'course_id'],
            true
        );
        $this->createIndex(
            'idx-writing-progress-current-word',
            '{{%writing_progress}}',
            'current_word_id'
        );
        $this->addForeignKey(
            'fk-writing-progress-user',
            '{{%writing_progress}}',
            'user_id',
            '{{%user}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-writing-progress-course',
            '{{%writing_progress}}',
            'course_id',
            '{{%course}}',
            'id',
            'CASCADE'
        );
        $this->addForeignKey(
            'fk-writing-progress-current-word',
            '{{%writing_progress}}',
            'current_word_id',
            '{{%word}}',
            'id',
            'CASCADE'
        );

        $latestAttempts = (new Query())
            ->select(['attempt.user_id', 'attempt.course_id', 'attempt.word_id'])
            ->from(['attempt' => '{{%writing_attempt}}'])
            ->innerJoin(
                ['latest' => (new Query())
                    ->select(['user_id', 'course_id', 'attempt_id' => 'MAX(id)'])
                    ->from('{{%writing_attempt}}')
                    ->groupBy(['user_id', 'course_id'])],
                'latest.attempt_id = attempt.id'
            )
            ->all();
        if ($latestAttempts) {
            $timestamp = time();
            $this->batchInsert(
                '{{%writing_progress}}',
                ['user_id', 'course_id', 'current_word_id', 'created_at', 'updated_at'],
                array_map(static function ($attempt) use ($timestamp) {
                    return [
                        $attempt['user_id'],
                        $attempt['course_id'],
                        $attempt['word_id'],
                        $timestamp,
                        $timestamp,
                    ];
                }, $latestAttempts)
            );
        }
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-writing-progress-current-word', '{{%writing_progress}}');
        $this->dropForeignKey('fk-writing-progress-course', '{{%writing_progress}}');
        $this->dropForeignKey('fk-writing-progress-user', '{{%writing_progress}}');
        $this->dropTable('{{%writing_progress}}');
    }
}
