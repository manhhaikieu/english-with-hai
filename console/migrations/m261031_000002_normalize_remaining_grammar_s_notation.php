<?php

use yii\db\Migration;
use yii\db\Query;

class m261031_000002_normalize_remaining_grammar_s_notation extends Migration
{
    public function safeUp()
    {
        $lessons = (new Query())
            ->select(['id', 'content_json'])
            ->from('{{%grammar_lesson}}')
            ->all($this->db);

        foreach ($lessons as $lesson) {
            $content = json_decode($lesson['content_json'], true);
            if (!is_array($content)) {
                continue;
            }

            $cleaned = $this->cleanValue($content);
            if ($cleaned !== $content) {
                $this->update('{{%grammar_lesson}}', [
                    'content_json' => json_encode($cleaned, JSON_UNESCAPED_UNICODE),
                    'updated_at' => time(),
                ], ['id' => $lesson['id']]);
            }
        }
    }

    public function safeDown()
    {
        echo "m261031_000002_normalize_remaining_grammar_s_notation cannot be safely reverted.\n";
        return false;
    }

    private function cleanValue($value)
    {
        if (is_array($value)) {
            foreach ($value as $key => $item) {
                $value[$key] = $this->cleanValue($item);
            }
            return $value;
        }

        if (!is_string($value)) {
            return $value;
        }

        $value = str_replace(
            ['V-s/es', 'v-s/es', '-s/-es', 'He-she-it', 'he-she-it'],
            ['V s/es', 'v s/es', 's/es', 'He, she, it', 'he, she, it'],
            $value
        );
        $value = preg_replace('/(?<![\p{L}\p{N}])[-–—](s|es)(?![\p{L}])/u', '$1', $value);

        return $value;
    }
}
