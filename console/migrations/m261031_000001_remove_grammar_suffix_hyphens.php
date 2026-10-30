<?php

use yii\db\Migration;
use yii\db\Query;

class m261031_000001_remove_grammar_suffix_hyphens extends Migration
{
    public function safeUp()
    {
        $this->cleanTable('{{%grammar_topic}}', ['summary_vi', 'summary_en', 'example']);
        $this->cleanTable('{{%grammar_lesson}}', ['title_vi', 'title_en', 'objective_vi', 'objective_en', 'content_json']);
        $this->cleanTable('{{%grammar_question}}', [
            'prompt',
            'options_json',
            'accepted_answers_json',
            'explanation_vi',
            'explanation_en',
        ]);
        $this->cleanTable('{{%grammar_attempt_answer}}', ['feedback']);
    }

    public function safeDown()
    {
        echo "m261031_000001_remove_grammar_suffix_hyphens cannot be safely reverted.\n";
        return false;
    }

    private function cleanTable(string $table, array $columns): void
    {
        $rows = (new Query())
            ->select(array_merge(['id'], $columns))
            ->from($table)
            ->all($this->db);

        foreach ($rows as $row) {
            $updates = [];
            foreach ($columns as $column) {
                if ($row[$column] === null) {
                    continue;
                }

                $cleaned = $this->removeSuffixHyphens((string)$row[$column]);
                if ($cleaned !== $row[$column]) {
                    $updates[$column] = $cleaned;
                }
            }

            if ($updates !== []) {
                if (array_key_exists('updated_at', $row)) {
                    $updates['updated_at'] = time();
                }
                $this->update($table, $updates, ['id' => $row['id']]);
            }
        }
    }

    private function removeSuffixHyphens(string $value): string
    {
        $value = str_replace(
            ['V-s\\/es', 'v-s\\/es', '-s\\/-es', 'He-she-it', 'he-she-it'],
            ['V s\\/es', 'v s\\/es', 's\\/es', 'He, she, it', 'he, she, it'],
            $value
        );
        $value = preg_replace('/([Vv])[-–—]s\s*\/\s*[-–—]?es/u', '$1 s/es', $value);
        $value = preg_replace('/(?<![\p{L}\p{N}])[-–—]s\s*\/\s*[-–—]?es(?![\p{L}])/u', 's/es', $value);

        return preg_replace('/(?<![\p{L}\p{N}])[-–—](s|es)(?![\p{L}])/u', '$1', $value);
    }
}
