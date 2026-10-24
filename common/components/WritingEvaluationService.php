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
    public const MAX_STRENGTHS    = 3;
    public const MAX_IMPROVEMENTS = 4;

    public const CATEGORY_MEANING     = 'meaning';
    public const CATEGORY_GRAMMAR     = 'grammar';
    public const CATEGORY_VOCABULARY  = 'vocabulary';
    public const CATEGORY_NATURALNESS = 'naturalness';
    public const CATEGORY_COHERENCE   = 'coherence';
    public const CATEGORY_MECHANICS   = 'mechanics';

    public const ERROR_CAPITALIZATION   = 'mechanics.capitalization';
    public const ERROR_PUNCTUATION      = 'mechanics.punctuation';
    public const ERROR_REPEATED_WORD    = 'grammar.repeated_word';
    public const ERROR_WORD_ORDER       = 'coherence.word_order';
    public const ERROR_WORD_COUNT_SHORT = 'coherence.word_count_short';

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
        $focusWord     = null,
        $level         = null,
        array $context = []
    ) {
        $config = Yii::$app->params['aiWriting'] ?? [];
        if ($this->isAiEnabled($config)) {
            try {
                $feedback = (new AiWritingEvaluationService($config))->evaluate(
                    $sourceText,
                    $referenceAnswer,
                    $learnerAnswer,
                    $focusWord,
                    $level,
                    $context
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
        $feedback['evaluationSource'] = WritingAttempt::SOURCE_LOCAL_FALLBACK;
        $feedback['provider']         = null;
        $feedback['model']            = null;
        $feedback['promptVersion']    = null;
        $feedback['latencyMs']        = null;
        $feedback['requestId']        = null;
        $feedback['strengthDetails']  = $this->normalizeLocalDetails(
            $feedback['strengths'],
            self::CATEGORY_MEANING,
            false
        );
        $feedback['improvementDetails'] = $this->normalizeLocalDetails(
            $feedback['improvements'],
            self::CATEGORY_GRAMMAR,
            true
        );
        $feedback['errors'] = $feedback['improvementDetails'];

        return $feedback;
    }

    /**
     * @param string[] $messages
     * @param string $defaultCategory
     * @param bool $withCode
     * @return array
     */
    private function normalizeLocalDetails(array $messages, $defaultCategory, $withCode)
    {
        $details = [];
        foreach ($messages as $message) {
            $category = $this->detectCategory((string)$message, $defaultCategory);
            $details[] = [
                'category'    => $category,
                'code'        => $withCode ? $this->detectErrorCode((string)$message, $category) : '',
                'message'     => (string)$message,
                'span'        => '',
                'replacement' => '',
            ];
        }

        return $details;
    }

    /**
     * @param $message
     * @param $defaultCategory
     * @return mixed|string
     */
    private function detectCategory($message, $defaultCategory)
    {
        $message = mb_strtolower($message, 'UTF-8');
        if ($this->containsLocalizedKeyword($message, 'punctuation')
            || $this->containsLocalizedKeyword($message, 'capital')) {
            return self::CATEGORY_MECHANICS;
        }
        if ($this->containsLocalizedKeyword($message, 'word order')) {
            return self::CATEGORY_COHERENCE;
        }
        if ($this->containsLocalizedKeyword($message, 'word')) {
            return self::CATEGORY_VOCABULARY;
        }

        return $defaultCategory;
    }

    /**
     * @param $message
     * @param $category
     * @return string
     */
    private function detectErrorCode($message, $category)
    {
        $message = mb_strtolower($message, 'UTF-8');
        if ($this->containsLocalizedKeyword($message, 'capital')) {
            return self::ERROR_CAPITALIZATION;
        }
        if ($this->containsLocalizedKeyword($message, 'punctuation')) {
            return self::ERROR_PUNCTUATION;
        }
        if ($this->containsLocalizedKeyword($message, 'repeated')) {
            return self::ERROR_REPEATED_WORD;
        }
        if ($this->containsLocalizedKeyword($message, 'word order')) {
            return self::ERROR_WORD_ORDER;
        }

        return $category . '.general';
    }

    /**
     * Matches both the English source keyword and its active-language translation.
     *
     * @param string $message
     * @param string $sourceKeyword
     * @return bool
     */
    private function containsLocalizedKeyword($message, $sourceKeyword)
    {
        $keywords = array_unique([
            $sourceKeyword,
            Yii::t('app', $sourceKeyword),
        ]);

        foreach ($keywords as $keyword) {
            $keyword = mb_strtolower(trim((string)$keyword), 'UTF-8');
            if ($keyword !== '' && strpos($message, $keyword) !== false) {
                return true;
            }
        }

        return false;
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
        $feedback['status'] = $score >= WritingAttempt::PERFECT_SCORE
            ? WritingAttempt::STATUS_PERFECT
            : ($score >= WritingAttempt::COMPLETION_SCORE
                ? WritingAttempt::STATUS_GOOD
                : WritingAttempt::STATUS_RETRY);

        return $feedback;
    }
}
