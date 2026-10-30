<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000009_pair_present_simple_error_examples extends Migration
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

        $pairs = [
            1 => ['We works in Da Nang. ✗', 'We work in Da Nang. ✓'],
            2 => ['She work in a bank. ✗', 'She works in a bank. ✓'],
            3 => ['Does she likes coffee? ✗', 'Does she like coffee? ✓'],
            4 => ['She walks usually to work. ✗', 'She usually walks to work. ✓'],
        ];

        foreach ($pairs as $position => $examples) {
            $lesson = (new Query())
                ->from('{{%grammar_lesson}}')
                ->where(['topic_id' => $topicId, 'position' => $position])
                ->one($this->db);

            if (!$lesson) {
                continue;
            }

            $content = json_decode($lesson['content_json'], true);
            if (!is_array($content) || !isset($content['common_errors'])) {
                continue;
            }

            $content['common_errors']['examples'] = $examples;
            $this->update('{{%grammar_lesson}}', [
                'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE),
                'updated_at' => time(),
            ], ['id' => $lesson['id']]);
        }
    }

    public function safeDown()
    {
        echo "m261030_000009_pair_present_simple_error_examples cannot be safely reverted.\n";
        return false;
    }
}
