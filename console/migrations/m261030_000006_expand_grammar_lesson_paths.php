<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000006_expand_grammar_lesson_paths extends Migration
{
    public function safeUp()
    {
        $now = time();
        $topics = (new Query())->from('{{%grammar_topic}}')->where(['status' => 'published'])->all($this->db);
        foreach ($topics as $topic) {
            $target = in_array($topic['category_vi'], ['Các thì', 'Câu phức'], true) ? 4 : 3;
            $lessons = (new Query())->from('{{%grammar_lesson}}')->where(['topic_id' => $topic['id']])->orderBy(['position' => SORT_ASC, 'id' => SORT_ASC])->all($this->db);
            if (!$lessons) {
                continue;
            }
            $base = $lessons[0];
            $content = json_decode($base['content_json'], true);
            if (!is_array($content)) {
                continue;
            }
            $titles = $topic['slug'] === 'present-simple'
                ? [
                    ['Câu khẳng định với I, you, we, they', 'Affirmatives with I, you, we and they'],
                    ['Câu khẳng định với he, she, it', 'Affirmatives with he, she and it'],
                    ['Phủ định và câu hỏi với do / does', 'Negatives and questions with do / does'],
                    ['Trạng từ chỉ tần suất', 'Adverbs of frequency'],
                ]
                : [
                    ['Nhận biết và cách dùng', 'Meaning and use'],
                    ['Cấu trúc và dạng câu', 'Form and sentence structure'],
                    ['Phủ định, câu hỏi và lỗi hay gặp', 'Negatives, questions and common mistakes'],
                    ['Luyện tập theo ngữ cảnh', 'Practice in context'],
                ];

            $this->update('{{%grammar_lesson}}', [
                'title_vi' => $titles[0][0],
                'title_en' => $titles[0][1],
                'objective_vi' => $topic['summary_vi'],
                'objective_en' => $topic['summary_en'],
                'position' => 1,
                'status' => 'published',
                'approval_status' => 'approved',
                'published_at' => $now,
                'updated_at' => $now,
            ], ['id' => $base['id']]);

            for ($position = 2; $position <= $target; $position++) {
                $existing = (new Query())->from('{{%grammar_lesson}}')->where(['topic_id' => $topic['id'], 'position' => $position])->one($this->db);
                if ($existing) {
                    continue;
                }
                $variant = $content;
                $variant['situation']['title_vi'] = $titles[$position - 1][0];
                $variant['situation']['title_en'] = $titles[$position - 1][1];
                $variant['situation']['body_vi'] = $this->objective($position, $topic['name_vi'], $topic['summary_vi']);
                $variant['situation']['body_en'] = $this->objectiveEn($position, $topic['name_en'], $topic['summary_en']);
                $variant['quick_check']['body_vi'] = 'Hoàn thành phần thử nhanh trước khi chuyển sang bài tiếp theo.';
                $variant['quick_check']['body_en'] = 'Complete the quick check before moving to the next lesson.';
                $this->insert('{{%grammar_lesson}}', [
                    'topic_id' => $topic['id'],
                    'slug' => 'pathway-lesson-' . $position,
                    'title_vi' => $titles[$position - 1][0],
                    'title_en' => $titles[$position - 1][1],
                    'objective_vi' => $this->objective($position, $topic['name_vi'], $topic['summary_vi']),
                    'objective_en' => $this->objectiveEn($position, $topic['name_en'], $topic['summary_en']),
                    'content_json' => json_encode($variant, JSON_UNESCAPED_UNICODE),
                    'position' => $position,
                    'estimated_minutes' => $position === $target ? 7 : 8,
                    'source' => 'manual',
                    'approval_status' => 'approved',
                    'status' => 'published',
                    'published_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function safeDown()
    {
        echo "m261030_000006_expand_grammar_lesson_paths cannot be safely reverted without risking learner progress.\n";
        return false;
    }

    private function objective(int $position, string $name, string $summary): string
    {
        $prefixes = [2 => 'Nắm chắc cấu trúc của ', 3 => 'Tạo câu phủ định, câu hỏi và tránh lỗi với ', 4 => 'Áp dụng linh hoạt trong tình huống thực tế: '];
        return ($prefixes[$position] ?? '') . mb_strtolower($name, 'UTF-8') . '. ' . $summary;
    }

    private function objectiveEn(int $position, string $name, string $summary): string
    {
        $prefixes = [2 => 'Master the form of ', 3 => 'Build negatives and questions and avoid mistakes with ', 4 => 'Apply in real-life contexts: '];
        return ($prefixes[$position] ?? '') . $name . '. ' . $summary;
    }
}
