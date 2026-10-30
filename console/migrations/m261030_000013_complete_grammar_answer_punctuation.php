<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000013_complete_grammar_answer_punctuation extends Migration
{
    public function safeUp()
    {
        $topicId = (new Query())
            ->select('id')
            ->from('{{%grammar_topic}}')
            ->where(['slug' => 'present-simple'])
            ->scalar($this->db);

        if (!$topicId) {
            return;
        }

        $updates = [
            'Sắp xếp thành câu hỏi: you / Do / work / on Sundays' => [
                'prompt' => 'Sắp xếp thành câu hỏi: you / Do / work / on Sundays?',
                'options_json' => json_encode(['you', 'Do', 'work', 'on Sundays?'], JSON_UNESCAPED_UNICODE),
                'accepted_answers_json' => json_encode(['Do you work on Sundays?'], JSON_UNESCAPED_UNICODE),
            ],
            'Sửa lỗi: Does he works here?' => [
                'accepted_answers_json' => json_encode(['Does he work here?'], JSON_UNESCAPED_UNICODE),
            ],
            'Dịch sang tiếng Anh: Cô ấy không uống cà phê.' => [
                'accepted_answers_json' => json_encode(["She doesn't drink coffee.", 'She does not drink coffee.'], JSON_UNESCAPED_UNICODE),
            ],
            'Sửa lỗi: Are they live near here?' => [
                'accepted_answers_json' => json_encode(['Do they live near here?'], JSON_UNESCAPED_UNICODE),
            ],
        ];

        foreach ($updates as $prompt => $attributes) {
            $attributes['updated_at'] = time();
            $this->update('{{%grammar_question}}', $attributes, [
                'topic_id' => $topicId,
                'prompt' => $prompt,
            ]);
        }
    }

    public function safeDown()
    {
        echo "m261030_000013_complete_grammar_answer_punctuation cannot be safely reverted.\n";
        return false;
    }
}
