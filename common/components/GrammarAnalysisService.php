<?php

namespace common\components;

use Throwable;
use Yii;

/**
 * Combines LanguageTool with reference-aware checks and supports an offline fallback.
 */
class GrammarAnalysisService implements GrammarCheckerInterface
{
    /**
     * {@inheritdoc}
     */
    public function analyze(string $answer, string $reference): array
    {
        $referenceResult = (new EnglishGrammarService())->analyze($answer, $reference);
        $config = Yii::$app->params['languageTool'] ?? [];
        if (!empty($config['enabled']) && !empty($config['endpoint'])) {
            try {
                $languageToolResult = (new LanguageToolGrammarService(
                    $config['endpoint'],
                    (int)($config['timeout'] ?? 2)
                ))->analyze($answer, $reference);

                return [
                    'score' => min($languageToolResult['score'], $referenceResult['score']),
                    'issues' => array_slice(array_values(array_unique(array_merge(
                        $languageToolResult['issues'],
                        $referenceResult['issues']
                    ))), 0, 4),
                    'missingWords' => $referenceResult['missingWords'],
                    'source' => 'language-tool+reference',
                ];
            } catch (Throwable $exception) {
                Yii::warning([
                    'message'   => 'LanguageTool grammar check failed; using local fallback.',
                    'exception' => $exception->getMessage(),
                ], __METHOD__);
            }
        }

        $referenceResult['source'] = 'local-fallback';

        return $referenceResult;
    }
}
