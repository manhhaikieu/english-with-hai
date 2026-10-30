<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000011_align_present_simple_memory_examples extends Migration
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

        $examples = [
            1 => 'We work in Da Nang.',
            2 => 'She works in a bank.',
            3 => 'Does she like coffee?',
            4 => 'She usually walks to work.',
        ];

        foreach ($examples as $position => $example) {
            $lesson = (new Query())
                ->from('{{%grammar_lesson}}')
                ->where(['topic_id' => $topicId, 'position' => $position])
                ->one($this->db);

            if (!$lesson) {
                continue;
            }

            $content = json_decode($lesson['content_json'], true);
            if (!is_array($content) || !isset($content['memory_tip'])) {
                continue;
            }

            $content['memory_tip']['examples'] = [$example];
            $this->update('{{%grammar_lesson}}', [
                'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE),
                'updated_at' => time(),
            ], ['id' => $lesson['id']]);
        }
    }

    public function safeDown()
    {
        echo "m261030_000011_align_present_simple_memory_examples cannot be safely reverted.\n";
        return false;
    }
}
