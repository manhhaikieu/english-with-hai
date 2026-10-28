<?php

namespace backend\services;

use common\models\Word;
use Yii;
use yii\base\Component;

/** Maintains library-wide pronunciation coverage outside console controllers. */
class VocabularyLibraryMaintenanceService extends Component
{
    /**
     * @return int
     * @throws \yii\db\Exception
     */
    public function addSynthesizedAudioFallbacks(): int
    {
        $updated = 0;
        $query   = Word::find()
                       ->where(['audio' => [null, '']])
                       ->orderBy(['id' => SORT_ASC]);

        foreach ($query->each(200) as $word) {
            /** @var Word $word */
            $word->audio = Word::buildSynthesizedAudioReference((string)$word->word);
            if ($word->save(false, ['audio', 'updated_at'])) {
                $updated++;
            }
        }

        return $updated;
    }

    /**
     * Removes numbered Vietnamese section labels accidentally imported as words,
     * but only when no course or learner progress references them.
     */
    public function removeOrphanSectionHeadings(): int
    {
        $words = Word::find()
                     ->alias('word')
                     ->leftJoin(['course_word' => '{{%course_word}}'], '[[course_word]].[[word_id]] = [[word]].[[id]]')
                     ->leftJoin(['progress' => '{{%user_word_progress}}'], '[[progress]].[[word_id]] = [[word]].[[id]]')
                     ->where(['course_word.word_id' => null, 'progress.word_id' => null])
                     ->andWhere(['regexp', 'word.word', '^[0-9]+[.] '])
                     ->all();

        if (!$words) {
            return 0;
        }

        $transaction = Word::getDb()->beginTransaction();
        try {
            $deleted = 0;
            foreach ($words as $word) {
                $deleted += (int)$word->delete();
            }
            $transaction->commit();
            return $deleted;
        } catch (\Throwable $exception) {
            $transaction->rollBack();
            Yii::error($exception, __METHOD__);
            throw $exception;
        }
    }
}
