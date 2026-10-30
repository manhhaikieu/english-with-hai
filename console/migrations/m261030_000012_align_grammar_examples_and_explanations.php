<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000012_align_grammar_examples_and_explanations extends Migration
{
    public function safeUp()
    {
        $overrides = [
            'plural-nouns' => ['memory' => 'I see three boxes.'],
            'articles-a-an-the' => ['memory' => 'I ate an apple.'],
            'past-simple-regular' => ['correction' => 'We visited Hue yesterday.'],
            'future-perfect' => ['memory' => 'She will have finished by Friday.'],
            'future-perfect-continuous' => ['correction' => 'I will have been working here for five years.'],
            'yes-no-questions' => ['memory' => 'Do you like tea?'],
            'countable-uncountable' => ['correction' => 'I need some water.'],
            'comparatives-superlatives' => ['memory' => 'This is the most interesting book.'],
        ];

        $lessons = (new Query())
            ->select(['gl.id', 'gl.content_json', 'gt.slug'])
            ->from(['gl' => '{{%grammar_lesson}}'])
            ->innerJoin(['gt' => '{{%grammar_topic}}'], 'gt.id = gl.topic_id')
            ->where(['gl.status' => 'published'])
            ->all($this->db);

        foreach ($lessons as $lesson) {
            $content = json_decode($lesson['content_json'], true);
            if (!is_array($content) || !isset($content['common_errors'], $content['rule'])) {
                continue;
            }

            $wrong = trim(str_replace([' ✗', '✗'], '', (string)($content['common_errors']['examples'][0] ?? '')));
            $content['common_errors']['body_vi'] = $wrong === '' ? 'Tránh lỗi này.' : 'Tránh viết: ' . $wrong;
            $content['common_errors']['body_en'] = $wrong === '' ? 'Avoid this mistake.' : 'Avoid writing: ' . $wrong;
            if (trim((string)($content['common_errors']['explanation_vi'] ?? '')) === '') {
                $content['common_errors']['explanation_vi'] = 'Câu sai chưa tuân theo quy tắc: ' . (string)($content['rule']['body_vi'] ?? '');
            }
            if (trim((string)($content['common_errors']['explanation_en'] ?? '')) === '') {
                $content['common_errors']['explanation_en'] = 'The incorrect sentence does not follow this rule: ' . (string)($content['rule']['body_en'] ?? '');
            }

            $override = $overrides[$lesson['slug']] ?? [];
            if (isset($override['correction'])) {
                $content['common_errors']['examples'][1] = $override['correction'] . ' ✓';
            }
            if (isset($override['memory'])) {
                $content['memory_tip']['examples'] = [$override['memory']];
            }

            $this->update('{{%grammar_lesson}}', [
                'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE),
                'updated_at' => time(),
            ], ['id' => $lesson['id']]);
        }

        foreach ($overrides as $slug => $override) {
            if (!isset($override['correction'])) {
                continue;
            }
            $topicId = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => $slug])->scalar($this->db);
            if (!$topicId) {
                continue;
            }
            $questionIds = (new Query())
                ->select('id')
                ->from('{{%grammar_question}}')
                ->where(['topic_id' => $topicId, 'type' => 'error_correction'])
                ->column($this->db);
            foreach ($questionIds as $questionId) {
                $this->update('{{%grammar_question}}', [
                    'accepted_answers_json' => json_encode([$override['correction']], JSON_UNESCAPED_UNICODE),
                    'updated_at' => time(),
                ], ['id' => $questionId]);
            }
        }
    }

    public function safeDown()
    {
        echo "m261030_000012_align_grammar_examples_and_explanations cannot be safely reverted.\n";
        return false;
    }
}
