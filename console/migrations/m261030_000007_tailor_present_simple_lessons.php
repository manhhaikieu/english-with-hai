<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000007_tailor_present_simple_lessons extends Migration
{
    public function safeUp()
    {
        $topicId = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => 'present-simple'])->scalar($this->db);
        if (!$topicId) return;
        $lessons = [
            1 => ['Nói về thói quen với I, you, we, they.', 'S + V (nguyên mẫu). Không thêm s sau I, you, we, they.', ['I work every day.', 'They play football on Sundays.', 'We live in Da Nang.'], 'We works in Da Nang.', 'We work in Da Nang.', 'Nhóm I-you-we-they giữ động từ nguyên mẫu.', 'Chủ ngữ we không phải ngôi thứ ba số ít, nên động từ dùng nguyên mẫu work, không dùng works.'],
            2 => ['Nói về thói quen với he, she, it.', 'S + V s/es. Thêm s hoặc es khi chủ ngữ là he, she, it.', ['She works in a bank.', 'He watches TV at night.', 'It rains a lot in July.'], 'She work in a bank.', 'She works in a bank.', 'He, she, it đi cùng động từ có s/es.', 'She là ngôi thứ ba số ít, vì vậy động từ thường phải thêm s: work thành works.'],
            3 => ['Tạo câu phủ định và câu hỏi Yes / No.', 'S + do/does not + V; Do/Does + S + V? Sau does, động từ chính giữ nguyên mẫu.', ['She does not like coffee.', 'Does he work here?', 'They do not study on Sunday.'], 'Does she likes coffee?', 'Does she like coffee?', 'Dấu hiệu ngôi thứ ba số ít nằm ở does, nên động từ chính giữ nguyên mẫu.', 'Trong câu hỏi, does đã mang dấu hiệu ngôi thứ ba số ít. Vì vậy động từ chính phải giữ nguyên mẫu like; dùng likes sẽ lặp dấu hiệu s hai lần.'],
            4 => ['Đặt trạng từ chỉ tần suất đúng vị trí.', 'Always, usually, often, sometimes, never đứng trước động từ thường nhưng đứng sau động từ to be.', ['She usually walks to work.', 'He is always on time.', 'They never eat late.'], 'She walks usually to work.', 'She usually walks to work.', 'Trước động từ thường, sau động từ to be.', 'Usually phải đứng trước động từ thường walks; đặt sau walks không đúng vị trí thông dụng của trạng từ chỉ tần suất.'],
        ];
        foreach ($lessons as $position => $lesson) {
            $content = $this->content($lesson[0], $lesson[1], $lesson[2], $lesson[3], $lesson[4], $lesson[5], $lesson[6]);
            $this->update('{{%grammar_lesson}}', ['content_json' => json_encode($content, JSON_UNESCAPED_UNICODE), 'objective_vi' => $lesson[0], 'updated_at' => time()], ['topic_id' => $topicId, 'position' => $position]);
        }
    }

    public function safeDown()
    {
        echo "m261030_000007_tailor_present_simple_lessons cannot be safely reverted.\n";
        return false;
    }

    private function content(string $situation, string $rule, array $examples, string $error, string $correction, string $tip, string $explanation): array
    {
        return [
            'situation' => ['title_vi' => 'Tình huống', 'title_en' => 'Situation', 'body_vi' => $situation, 'body_en' => $situation, 'examples' => [$examples[0]]],
            'rule' => ['title_vi' => 'Quy tắc', 'title_en' => 'Rule', 'body_vi' => $rule, 'body_en' => $rule, 'examples' => array_slice($examples, 0, 2)],
            'examples' => ['title_vi' => 'Ví dụ', 'title_en' => 'Examples', 'body_vi' => 'Đọc và nhận diện cấu trúc trong từng câu.', 'body_en' => 'Read and notice the structure.', 'examples' => $examples],
            'common_errors' => [
                'title_vi' => 'Lỗi hay gặp',
                'title_en' => 'Common mistakes',
                'body_vi' => 'Tránh viết: ' . $error,
                'body_en' => 'Avoid writing: ' . $error,
                'explanation_vi' => $explanation,
                'explanation_en' => $explanation,
                'examples' => [$error . ' ✗', $correction . ' ✓'],
            ],
            'memory_tip' => ['title_vi' => 'Mẹo nhớ', 'title_en' => 'Memory tip', 'body_vi' => $tip, 'body_en' => $tip, 'examples' => [$correction]],
            'quick_check' => ['title_vi' => 'Thử nhanh', 'title_en' => 'Quick check', 'body_vi' => 'Hoàn thành bài luyện để kiểm tra quy tắc.', 'body_en' => 'Complete the practice to check the rule.', 'examples' => []],
        ];
    }
}
