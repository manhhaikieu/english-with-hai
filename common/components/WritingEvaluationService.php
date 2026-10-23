<?php

namespace common\components;

use common\models\WritingAttempt;
use Throwable;
use Yii;

/**
 * Selects AI evaluation when enabled and preserves the local evaluator as fallback.
 */
class WritingEvaluationService
{
    /**
     * @param string      $sourceText
     * @param string      $referenceAnswer
     * @param string      $learnerAnswer
     * @param string|null $focusWord
     * @param string|null $level
     * @return array
     */
    public function evaluate(
        $sourceText,
        $referenceAnswer,
        $learnerAnswer,
        $focusWord = null,
        $level = null
    ) {
        $config = Yii::$app->params['aiWriting'] ?? [];
        if ($this->isAiEnabled($config)) {
            try {
                $feedback = (new AiWritingEvaluationService($config))->evaluate(
                    $sourceText,
                    $referenceAnswer,
                    $learnerAnswer,
                    $focusWord,
                    $level
                );
                return $this->withStatus($feedback);
            } catch (Throwable $exception) {
                Yii::warning([
                    'message'   => 'AI writing evaluation failed; using local fallback.',
                    'exception' => $exception->getMessage(),
                ], __METHOD__);
            }
        }

        $feedback                     = (new WritingFeedbackService())->evaluate(
            $learnerAnswer,
            $referenceAnswer
        );
        $feedback['subscores']        = [];
        $feedback['evaluationSource'] = 'local-fallback';
        $feedback['provider']         = null;
        $feedback['model']            = null;
        $feedback['promptVersion']    = null;
        $feedback['latencyMs']        = null;
        $feedback['requestId']        = null;

        return $feedback;
    }

    /**
     * @param array $config
     * @return bool
     */
    private function isAiEnabled(array $config)
    {
        return !empty($config['enabled'])
            && !empty($config['endpoint'])
            && !empty($config['internalApiKey']);
    }

    /**
     * @param array $feedback
     * @return array
     */
    private function withStatus(array $feedback)
    {
        $score              = $feedback['score'];
        $feedback['status'] = $score >= 95
            ? WritingAttempt::STATUS_PERFECT
            : ($score >= WritingAttempt::COMPLETION_SCORE
                ? WritingAttempt::STATUS_GOOD
                : WritingAttempt::STATUS_RETRY);

        return $feedback;
    }
}
