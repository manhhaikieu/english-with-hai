<?php

use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Completes the "2000 Từ vựng cơ bản" course with 70 fully populated words.
 *
 * The selected words already belong to the local frequency library. Keeping
 * the list explicit makes the migration deterministic across environments and
 * allows every item to be validated before it is attached to the course.
 */
class m261031_000006_complete_2000_basic_vocabulary extends Migration
{
    private const COURSE_TITLE = '2000 Từ vựng cơ bản';
    private const ORIGINAL_WORD_COUNT = 1930;
    private const TARGET_WORD_COUNT = 2000;

    private const ADDED_WORDS = [
        'yeah',
        'wait',
        'kid',
        'happen',
        'guess',
        'eat',
        'kill',
        'lose',
        'everybody',
        'tonight',
        'sit',
        'forget',
        'doctor',
        'wear',
        'sex',
        'worry',
        'pick',
        'seem',
        'walk',
        'somebody',
        'hang',
        'throw',
        'dinner',
        'spend',
        'exactly',
        'lie',
        'whatever',
        'brother',
        'catch',
        'speak',
        'realize',
        'wonder',
        'fight',
        'pull',
        'dream',
        'decide',
        'ahead',
        'grow',
        'teach',
        'sister',
        'serious',
        'drop',
        'alone',
        'seat',
        'eight',
        'finish',
        'trouble',
        'sing',
        'beat',
        'husband',
        'laugh',
        'truth',
        'fly',
        'daughter',
        'leg',
        'gun',
        'explain',
        'hundred',
        'expect',
        'tough',
        'marriage',
        'push',
        'feeling',
        'apologize',
        'fill',
        'raise',
        'thousand',
        'arm',
        'appreciate',
        'himself',
    ];

    public function safeUp()
    {
        $courseId = $this->courseId();
        $currentCount = $this->courseWordCount($courseId);

        if ($currentCount !== self::ORIGINAL_WORD_COUNT) {
            throw new RuntimeException(sprintf(
                'Course "%s" contains %d words; expected %d before this migration.',
                self::COURSE_TITLE,
                $currentCount,
                self::ORIGINAL_WORD_COUNT
            ));
        }

        $words = $this->validatedWords();
        $existingNormalisedWords = (new Query())
            ->select(new Expression('LOWER(TRIM([[word]].[[word]]))'))
            ->from(['course_word' => '{{%course_word}}'])
            ->innerJoin(['word' => '{{%word}}'], 'word.id = course_word.word_id')
            ->where(['course_word.course_id' => $courseId])
            ->andWhere(['in', new Expression('LOWER(TRIM([[word]].[[word]]))'), self::ADDED_WORDS])
            ->column($this->db);

        if ($existingNormalisedWords) {
            throw new RuntimeException(sprintf(
                'The course already contains selected words: %s.',
                implode(', ', $existingNormalisedWords)
            ));
        }

        $rows = [];
        foreach ($words as $word) {
            $rows[] = [$courseId, (int)$word['id']];
        }
        $this->batchInsert('{{%course_word}}', ['course_id', 'word_id'], $rows);

        $this->update('{{%course}}', [
            'target_word_count' => self::TARGET_WORD_COUNT,
            'updated_at' => time(),
        ], ['id' => $courseId]);

        $finalCount = $this->courseWordCount($courseId);
        if ($finalCount !== self::TARGET_WORD_COUNT) {
            throw new RuntimeException(sprintf(
                'Course "%s" contains %d words after migration; expected %d.',
                self::COURSE_TITLE,
                $finalCount,
                self::TARGET_WORD_COUNT
            ));
        }
    }

    public function safeDown()
    {
        $courseId = $this->courseId();
        $wordIds = array_column($this->selectedWordQuery()->all($this->db), 'id');

        if ($wordIds) {
            $this->delete('{{%course_word}}', [
                'course_id' => $courseId,
                'word_id' => array_map('intval', $wordIds),
            ]);
        }

        $this->update('{{%course}}', [
            'target_word_count' => null,
            'updated_at' => time(),
        ], ['id' => $courseId]);
    }

    private function courseId(): int
    {
        $courseId = (new Query())
            ->select('id')
            ->from('{{%course}}')
            ->where(['title' => self::COURSE_TITLE])
            ->scalar($this->db);

        if (!$courseId) {
            throw new RuntimeException(sprintf('Course "%s" was not found.', self::COURSE_TITLE));
        }

        return (int)$courseId;
    }

    private function courseWordCount(int $courseId): int
    {
        return (int)(new Query())
            ->from('{{%course_word}}')
            ->where(['course_id' => $courseId])
            ->count('*', $this->db);
    }

    private function validatedWords(): array
    {
        $words = $this->selectedWordQuery()->all($this->db);
        if (count($words) !== count(self::ADDED_WORDS)) {
            $found = array_map('strtolower', array_column($words, 'word'));
            $missing = array_values(array_diff(self::ADDED_WORDS, $found));

            throw new RuntimeException(sprintf(
                'Only %d of %d complete words were found. Missing: %s.',
                count($words),
                count(self::ADDED_WORDS),
                implode(', ', $missing)
            ));
        }

        return $words;
    }

    private function selectedWordQuery(): Query
    {
        return (new Query())
            ->select([
                'word.id',
                'word.word',
                'word.phonetic',
                'word.definition',
                'word.audio',
                'word.example',
                'word.example_translation',
            ])
            ->from(['word' => '{{%word}}'])
            ->where(['in', new Expression('LOWER(TRIM([[word]].[[word]]))'), self::ADDED_WORDS])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[phonetic]])'), ''])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[definition]])'), ''])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[audio]])'), ''])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[example]])'), ''])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[example_translation]])'), ''])
            ->orderBy(['word.id' => SORT_ASC]);
    }
}
