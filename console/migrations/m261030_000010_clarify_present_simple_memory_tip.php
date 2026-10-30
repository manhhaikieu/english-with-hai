<?php

use yii\db\Migration;
use yii\db\Query;

class m261030_000010_clarify_present_simple_memory_tip extends Migration
{
    public function safeUp()
    {
        $lesson = (new Query())
            ->select(['gl.id', 'gl.content_json'])
            ->from(['gl' => '{{%grammar_lesson}}'])
            ->innerJoin(['gt' => '{{%grammar_topic}}'], 'gt.id = gl.topic_id')
            ->where(['gt.slug' => 'present-simple', 'gl.position' => 3])
            ->one($this->db);

        if (!$lesson) {
            return;
        }

        $content = json_decode($lesson['content_json'], true);
        if (!is_array($content) || !isset($content['memory_tip'])) {
            return;
        }

        $content['memory_tip']['body_vi'] = 'Dấu hiệu ngôi thứ ba số ít nằm ở does, nên động từ chính giữ nguyên mẫu.';
        $content['memory_tip']['body_en'] = 'Does carries the third-person singular marker, so the main verb stays in its base form.';

        $this->update('{{%grammar_lesson}}', [
            'content_json' => json_encode($content, JSON_UNESCAPED_UNICODE),
            'updated_at' => time(),
        ], ['id' => $lesson['id']]);
    }

    public function safeDown()
    {
        echo "m261030_000010_clarify_present_simple_memory_tip cannot be safely reverted.\n";
        return false;
    }
}
