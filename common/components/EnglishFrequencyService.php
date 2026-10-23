<?php

namespace common\components;

use common\models\WordFrequency;
use yii\db\ActiveQuery;
use yii\db\Expression;

/**
 * Applies spoken-language frequency ordering and returns exercise metadata.
 */
class EnglishFrequencyService
{
    /**
     * @param ActiveQuery $query
     * @return ActiveQuery
     */
    public function applyPriority(ActiveQuery $query)
    {
        return $query
            ->leftJoin(
                ['frequency' => WordFrequency::tableName()],
                '[[frequency]].[[word_id]] = [[word]].[[id]] AND [[frequency]].[[source]] = :frequencySource'
            )
            ->addParams([':frequencySource' => WordFrequency::SOURCE_SPOKEN_TV])
            ->addOrderBy(new Expression(
                "CASE WHEN [[word]].[[example]] LIKE :generatedExample THEN 1 ELSE 0 END ASC",
                [':generatedExample' => "Let's learn the word:%"]
            ))
            ->addOrderBy(new Expression(
                'CASE WHEN [[frequency]].[[frequency_rank]] IS NULL THEN 1 ELSE 0 END ASC'
            ))
            ->addOrderBy([
                'frequency.frequency_rank' => SORT_ASC,
                'word.id'                  => SORT_ASC,
            ]);
    }

    /**
     * @param int[] $wordIds
     * @return array
     */
    public function getMetadataByWordIds(array $wordIds)
    {
        $metadata = [];
        foreach ($wordIds as $wordId) {
            $metadata[(int)$wordId] = [
                'level'         => WordFrequency::LEVEL_C2,
                'frequencyRank' => null,
            ];
        }

        $frequencies = WordFrequency::find()
            ->where([
                'source'  => WordFrequency::SOURCE_SPOKEN_TV,
                'word_id' => $wordIds,
            ])
            ->all();
        foreach ($frequencies as $frequency) {
            $metadata[(int)$frequency->word_id] = [
                'level'         => $frequency->frequency_level,
                'frequencyRank' => $frequency->frequency_rank === null
                    ? null
                    : (int)$frequency->frequency_rank,
            ];
        }

        return $metadata;
    }
}
