<?php

use yii\db\Migration;

class m261023_000002_seed_skill_activity_samples extends Migration
{
    private const SOURCE = 'system-seed-day-1';

    /**
     * {@inheritdoc}
     */
    public function safeUp()
    {
        $timestamp = time();
        $activities = [
            [
                'reading',
                'multiple_choice',
                'A1',
                'Daily life',
                [
                    'title' => 'A Morning at the Market',
                    'instruction' => 'Đọc đoạn văn ngắn và trả lời câu hỏi.',
                    'passage' => 'Mai goes to the market every Saturday morning. She buys fruit, bread, and milk for her family.',
                    'questions' => [
                        [
                            'id' => 'q1',
                            'prompt' => 'When does Mai go to the market?',
                            'options' => ['Saturday morning', 'Sunday evening', 'Monday morning'],
                            'answer' => 'Saturday morning',
                        ],
                    ],
                ],
            ],
            [
                'listening',
                'listen_and_choose',
                'A1',
                'Introductions',
                [
                    'title' => 'Meeting a New Friend',
                    'instruction' => 'Nghe đoạn hội thoại và chọn thông tin đúng.',
                    'transcript' => 'Hi, I am Anna. I live in London and I like reading books.',
                    'questions' => [
                        [
                            'id' => 'q1',
                            'prompt' => 'Where does Anna live?',
                            'options' => ['London', 'Paris', 'Hanoi'],
                            'answer' => 'London',
                        ],
                    ],
                ],
            ],
            [
                'writing',
                'sentence_translation',
                'A1',
                'Daily routine',
                [
                    'title' => 'Write about your morning',
                    'instruction' => 'Dịch câu tiếng Việt sau sang tiếng Anh.',
                    'source_text' => 'Tôi thường uống một cốc nước vào buổi sáng.',
                    'focus_words' => ['usually', 'drink', 'morning'],
                    'reference_answer' => 'I usually drink a glass of water in the morning.',
                ],
            ],
            [
                'speaking',
                'short_answer',
                'A1',
                'About yourself',
                [
                    'title' => 'Introduce yourself',
                    'instruction' => 'Nói từ ba đến năm câu để giới thiệu bản thân.',
                    'prompt' => 'What is your name, where do you live, and what do you like doing?',
                    'target_seconds' => 30,
                ],
            ],
        ];

        $rows = [];
        foreach ($activities as $activity) {
            $contentJson = json_encode($activity[4], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            $rows[] = [
                null,
                $activity[0],
                $activity[1],
                $activity[2],
                $activity[3],
                $contentJson,
                self::SOURCE,
                'active',
                hash('sha256', $activity[0] . '|' . $activity[1] . '|' . $contentJson),
                $timestamp,
                $timestamp,
            ];
        }

        $this->batchInsert(
            '{{%skill_activity}}',
            [
                'course_id',
                'skill',
                'activity_type',
                'level',
                'topic',
                'content_json',
                'source',
                'status',
                'content_hash',
                'created_at',
                'updated_at',
            ],
            $rows
        );
    }

    /**
     * {@inheritdoc}
     */
    public function safeDown()
    {
        $this->delete('{{%skill_activity}}', ['source' => self::SOURCE]);
    }
}
