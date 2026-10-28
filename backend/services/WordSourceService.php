<?php

namespace backend\services;

use common\models\Word;
use common\models\WordSource;
use Yii;
use yii\base\Component;

/**
 * Persists provenance metadata for vocabulary imported from suggestions.
 */
class WordSourceService extends Component
{
    /**
     * @param \common\models\Word $word
     * @param array               $suggestion
     * @param array               $meta
     * @return bool
     * @throws \yii\db\Exception
     */
    public function recordSuggestion(Word $word, array $suggestion, array $meta)
    {
        if (Yii::$app->db->schema->getTableSchema(WordSource::tableName(), true) === null) {
            return false;
        }

        $source               = mb_substr(trim((string)($suggestion['source'] ?? 'admin_suggestion')), 0, 64, 'UTF-8');
        $sourceRef            = mb_substr(trim((string)($suggestion['sourceRef'] ?? '')), 0, 255, 'UTF-8');
        $model                = WordSource::findOne([
            'word_id'    => $word->id,
            'source'     => $source,
            'source_ref' => $sourceRef,
        ]) ?: new WordSource([
            'word_id'    => $word->id,
            'source'     => $source,
            'source_ref' => $sourceRef,
        ]);
        $model->metadata_json = json_encode($this->buildMetadata($suggestion, $meta),
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($model->save()) {
            return true;
        }

        Yii::warning(['wordSourceErrors' => $model->getErrors()], __METHOD__);
        return false;
    }

    /**
     * @param array $suggestion
     * @param array $meta
     * @return array
     */
    public function buildMetadata(array $suggestion, array $meta)
    {
        return [
            'topic'            => $meta['topic'] ?? null,
            'normalized_topic' => $meta['normalizedTopic'] ?? null,
            'level'            => $suggestion['level'] ?? null,
            'frequency_rank'   => $suggestion['frequencyRank'] ?? null,
            'score'            => $suggestion['score'] ?? null,
            'reason'           => $suggestion['reason'] ?? null,
            'ai_ranked'        => !empty($meta['aiUsed']),
        ];
    }
}
