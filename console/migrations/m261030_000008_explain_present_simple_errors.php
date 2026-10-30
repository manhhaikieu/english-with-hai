<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000008_explain_present_simple_errors extends Migration
{
    public function safeUp()
    {
        $topicId = (new Query())->select('id')->from('{{%grammar_topic}}')->where(['slug' => 'present-simple'])->scalar($this->db);
        $explanations = [
            1 => 'Chủ ngữ we không phải ngôi thứ ba số ít, nên động từ dùng nguyên mẫu work, không dùng works.',
            2 => 'She là ngôi thứ ba số ít, vì vậy động từ thường phải thêm s: work thành works.',
            3 => 'Trong câu hỏi, does đã mang dấu hiệu ngôi thứ ba số ít. Vì vậy động từ chính phải giữ nguyên mẫu like; dùng likes sẽ lặp dấu hiệu s hai lần.',
            4 => 'Usually phải đứng trước động từ thường walks; đặt sau walks không đúng vị trí thông dụng của trạng từ chỉ tần suất.',
        ];
        foreach ($explanations as $position => $explanation) {
            $lesson = (new Query())->from('{{%grammar_lesson}}')->where(['topic_id' => $topicId, 'position' => $position])->one($this->db);
            if (!$lesson) continue;
            $content = json_decode($lesson['content_json'], true);
            if (!is_array($content) || !isset($content['common_errors'])) continue;
            $errorExample = trim(str_replace([' ✗', '✗'], '', (string)($content['common_errors']['examples'][0] ?? '')));
            $content['common_errors']['body_vi'] = $errorExample === '' ? 'Tránh lỗi này.' : 'Tránh viết: ' . $errorExample;
            $content['common_errors']['body_en'] = $errorExample === '' ? 'Avoid this mistake.' : 'Avoid writing: ' . $errorExample;
            $content['common_errors']['explanation_vi'] = $explanation;
            $content['common_errors']['explanation_en'] = $explanation;
            $this->update('{{%grammar_lesson}}', ['content_json' => json_encode($content, JSON_UNESCAPED_UNICODE), 'updated_at' => time()], ['id' => $lesson['id']]);
        }
    }

    public function safeDown()
    {
        echo "m261030_000008_explain_present_simple_errors cannot be safely reverted.\n";
        return false;
    }
}
