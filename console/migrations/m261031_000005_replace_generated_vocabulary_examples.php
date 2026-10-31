<?php

use yii\db\Migration;
use yii\db\Query;

/**
 * Replaces generic vocabulary placeholders with contextual bilingual examples.
 */
class m261031_000005_replace_generated_vocabulary_examples extends Migration
{
    private const DATA_FILE = __DIR__ . '/../data/vocabulary-context-examples.json';

    public function safeUp()
    {
        foreach ($this->loadItems() as $item) {
            $this->db->createCommand()->update(
                '{{%word}}',
                [
                    'example' => $item['example'],
                    'example_translation' => $item['example_translation'],
                    'updated_at' => time(),
                ],
                [
                    'id' => (int)$item['id'],
                    'word' => (string)$item['word'],
                    'example' => "Let's learn the word: " . $item['word'],
                ]
            )->execute();
        }
    }

    public function safeDown()
    {
        foreach ($this->loadItems() as $item) {
            $definition = (new Query())
                ->select('definition')
                ->from('{{%word}}')
                ->where(['id' => (int)$item['id'], 'word' => (string)$item['word']])
                ->scalar($this->db);
            if ($definition === false) {
                continue;
            }

            $this->db->createCommand()->update(
                '{{%word}}',
                [
                    'example' => "Let's learn the word: " . $item['word'],
                    'example_translation' => 'Hãy cùng học từ: ' . $definition,
                    'updated_at' => time(),
                ],
                [
                    'id' => (int)$item['id'],
                    'word' => (string)$item['word'],
                    'example' => (string)$item['example'],
                ]
            )->execute();
        }
    }

    /**
     * @return array
     */
    private function loadItems()
    {
        if (!is_file(self::DATA_FILE)) {
            throw new RuntimeException('Vocabulary example data file is missing.');
        }

        $items = json_decode((string)file_get_contents(self::DATA_FILE), true);
        if (!is_array($items) || count($items) !== 925) {
            throw new RuntimeException('Vocabulary example data file is invalid or incomplete.');
        }

        return $items;
    }
}
