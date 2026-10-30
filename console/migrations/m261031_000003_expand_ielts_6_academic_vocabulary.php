<?php

use yii\db\Expression;
use yii\db\Migration;
use yii\db\Query;

/**
 * Expands the IELTS 6.0 Academic course to a complete 1,000-word pathway.
 *
 * The original hand-curated academic words are retained. The remaining words
 * come from the local frequency library, must have complete learning content,
 * and are prioritised C1 -> B2 -> B1 -> A2 so the course stays useful for an
 * IELTS 6.0 learner without including noisy specialist C2 entries.
 */
class m261031_000003_expand_ielts_6_academic_vocabulary extends Migration
{
    private const COURSE_TITLE = 'IELTS 6.0 Academic';
    private const TARGET_WORD_COUNT = 1000;

    public function safeUp()
    {
        $courseId = $this->courseId();
        $existingWordIds = (new Query())
            ->select('word_id')
            ->from('{{%course_word}}')
            ->where(['course_id' => $courseId])
            ->column($this->db);

        $missingCount = self::TARGET_WORD_COUNT - count($existingWordIds);
        if ($missingCount < 0) {
            throw new RuntimeException(sprintf(
                'Course "%s" already has more than %d words.',
                self::COURSE_TITLE,
                self::TARGET_WORD_COUNT
            ));
        }

        if ($missingCount > 0) {
            $candidateWordIds = $this->candidateQuery()
                ->andWhere(['not in', 'word.id', $existingWordIds])
                ->limit($missingCount)
                ->column($this->db);

            if (count($candidateWordIds) !== $missingCount) {
                throw new RuntimeException(sprintf(
                    'Only %d suitable IELTS words were found; %d are required.',
                    count($candidateWordIds),
                    $missingCount
                ));
            }

            $rows = [];
            foreach ($candidateWordIds as $wordId) {
                $rows[] = [$courseId, (int)$wordId];
            }
            $this->batchInsert('{{%course_word}}', ['course_id', 'word_id'], $rows);
        }

        $this->update('{{%course}}', [
            'generation_topic' => 'IELTS academic English for band 6.0',
            'target_level' => 'B1-B2',
            'target_word_count' => self::TARGET_WORD_COUNT,
            'updated_at' => time(),
        ], ['id' => $courseId]);

        $finalCount = (new Query())
            ->from('{{%course_word}}')
            ->where(['course_id' => $courseId])
            ->count('*', $this->db);
        if ((int)$finalCount !== self::TARGET_WORD_COUNT) {
            throw new RuntimeException(sprintf(
                'IELTS course contains %d words after migration; expected %d.',
                $finalCount,
                self::TARGET_WORD_COUNT
            ));
        }
    }

    public function safeDown()
    {
        $courseId = $this->courseId();
        $addedWordIds = $this->candidateQuery()->column($this->db);

        if ($addedWordIds) {
            $this->delete('{{%course_word}}', [
                'course_id' => $courseId,
                'word_id' => $addedWordIds,
            ]);
        }

        $this->update('{{%course}}', [
            'generation_topic' => null,
            'target_level' => null,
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
            throw new RuntimeException('IELTS 6.0 Academic course was not found.');
        }

        return (int)$courseId;
    }

    private function candidateQuery(): Query
    {
        return (new Query())
            ->select([
                'word.id',
                'frequency.frequency_level',
                'frequency.frequency_rank',
            ])
            ->distinct()
            ->from(['word' => '{{%word}}'])
            ->innerJoin(
                ['frequency' => '{{%word_frequency}}'],
                'frequency.word_id = word.id AND frequency.source = :source',
                [':source' => 'spoken_tv']
            )
            ->where(['frequency.frequency_level' => ['A2', 'B1', 'B2', 'C1']])
            ->andWhere(['regexp', 'word.word', '^[A-Za-z][A-Za-z-]*$'])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[definition]])'), ''])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[example]])'), ''])
            ->andWhere(['<>', new Expression('TRIM([[word]].[[example_translation]])'), ''])
            ->orderBy(new Expression("FIELD([[frequency]].[[frequency_level]], 'C1', 'B2', 'B1', 'A2')"))
            ->addOrderBy([
                'frequency.frequency_rank' => SORT_ASC,
                'word.id' => SORT_ASC,
            ]);
    }
}
