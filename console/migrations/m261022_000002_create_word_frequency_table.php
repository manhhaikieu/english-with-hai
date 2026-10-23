<?php

use yii\db\Migration;
use yii\db\Query;

class m261022_000002_create_word_frequency_table extends Migration
{
    private const SOURCE_SPOKEN_TV = 'spoken_tv';

    public function safeUp()
    {
        $this->createTable('{{%word_frequency}}', [
            'id'              => $this->bigPrimaryKey(),
            'word_id'         => $this->integer()->notNull(),
            'source'          => $this->string(32)->notNull(),
            'frequency_rank'  => $this->integer(),
            'frequency_level' => $this->string(2)->notNull(),
            'created_at'      => $this->integer()->notNull(),
            'updated_at'      => $this->integer()->notNull(),
        ]);

        $this->createIndex(
            'uq-word-frequency-word-source',
            '{{%word_frequency}}',
            ['word_id', 'source'],
            true
        );
        $this->createIndex(
            'idx-word-frequency-source-level-rank',
            '{{%word_frequency}}',
            ['source', 'frequency_level', 'frequency_rank']
        );
        $this->addForeignKey(
            'fk-word-frequency-word',
            '{{%word_frequency}}',
            'word_id',
            '{{%word}}',
            'id',
            'CASCADE'
        );

        $this->seedFrequencyData();
    }

    public function safeDown()
    {
        $this->dropForeignKey('fk-word-frequency-word', '{{%word_frequency}}');
        $this->dropTable('{{%word_frequency}}');
    }

    /**
     * @return void
     */
    private function seedFrequencyData()
    {
        $rankByWord = $this->loadRankByWord();
        $words      = (new Query())
            ->select(['id', 'word'])
            ->from('{{%word}}')
            ->all($this->db);
        $now        = time();
        $rows       = [];

        foreach ($words as $word) {
            $rank   = $rankByWord[$this->normalize($word['word'])] ?? null;
            $rows[] = [
                (int)$word['id'],
                self::SOURCE_SPOKEN_TV,
                $rank,
                $this->getLevelByRank($rank),
                $now,
                $now,
            ];
        }

        foreach (array_chunk($rows, 500) as $chunk) {
            $this->batchInsert('{{%word_frequency}}', [
                'word_id',
                'source',
                'frequency_rank',
                'frequency_level',
                'created_at',
                'updated_at',
            ], $chunk);
        }
    }

    /**
     * @return int[]
     */
    private function loadRankByWord()
    {
        $path  = Yii::getAlias('@common/data/spoken-english-frequency.txt');
        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if ($lines === false) {
            throw new RuntimeException('Unable to read the spoken English frequency data.');
        }

        $rankByWord = [];
        $rank       = 0;
        foreach ($lines as $line) {
            if (strpos($line, '#') === 0) {
                continue;
            }

            $rank++;
            $rankByWord[$this->normalize($line)] = $rank;
        }

        return $rankByWord;
    }

    /**
     * Frequency bands are practical learning levels, not formal CEFR ratings.
     *
     * @param int|null $rank
     * @return string
     */
    private function getLevelByRank($rank)
    {
        if ($rank !== null && $rank <= 500) {
            return 'A1';
        }
        if ($rank !== null && $rank <= 1000) {
            return 'A2';
        }
        if ($rank !== null && $rank <= 2000) {
            return 'B1';
        }
        if ($rank !== null && $rank <= 3000) {
            return 'B2';
        }
        if ($rank !== null && $rank <= 4000) {
            return 'C1';
        }

        return 'C2';
    }

    /**
     * @param string $word
     * @return string
     */
    private function normalize($word)
    {
        $word = mb_strtolower(trim((string)$word), 'UTF-8');
        $word = preg_replace('/\s*\([^)]*\)\s*$/u', '', $word);

        return str_replace('’', "'", $word);
    }
}
