<?php

use yii\db\Migration;

class m261024_000002_seed_writing_paragraph_activity extends Migration
{
    private const SOURCE         = 'system-seed-day-4';
    private const SKILL          = 'writing';
    private const ACTIVITY_TYPE  = 'paragraph';
    private const LEVEL          = 'A1';
    private const TOPIC          = 'Daily life';
    private const WORD_LIMIT_MIN = 25;
    private const WORD_LIMIT_MAX = 60;
    private const STATUS          = 'active';

    public function safeUp()
    {
        $content = [
            'title'            => 'My weekend routine',
            'instruction'      => 'Viết một đoạn văn ngắn bằng tiếng Anh theo yêu cầu.',
            'prompt'           => 'Write about what you usually do at the weekend and why you enjoy it.',
            'focus_words'      => ['usually', 'weekend', 'because'],
            'reference_answer' => 'At the weekend, I usually spend time with my family. We cook together and sometimes go for a walk. I enjoy these simple activities because they help me relax.',
            'word_limit_min'   => self::WORD_LIMIT_MIN,
            'word_limit_max'   => self::WORD_LIMIT_MAX,
        ];
        $contentJson = json_encode($content, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $this->insert('{{%skill_activity}}', [
            'course_id'     => null,
            'skill'         => self::SKILL,
            'activity_type' => self::ACTIVITY_TYPE,
            'level'         => self::LEVEL,
            'topic'         => self::TOPIC,
            'content_json'  => $contentJson,
            'source'        => self::SOURCE,
            'status'        => self::STATUS,
            'content_hash'  => hash('sha256', self::SKILL . '|' . self::ACTIVITY_TYPE . '|' . $contentJson),
            'created_at'    => time(),
            'updated_at'    => time(),
        ]);
    }

    public function safeDown()
    {
        $this->delete('{{%skill_activity}}', ['source' => self::SOURCE]);
    }
}
