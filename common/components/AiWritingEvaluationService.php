<?php

namespace common\components;

use common\models\SkillActivity;
use common\models\SkillAttempt;
use common\models\AiModelSetting;
use common\models\AiUsageLog;
use common\models\WritingAttempt;
use RuntimeException;
use Throwable;
use Yii;
use yii\httpclient\Client;

/**
 * Calls the internal Python service for schema-validated AI writing feedback.
 */
class AiWritingEvaluationService
{
    /** @var array */
    private $config;

    /**
     * @param array $config
     */
    public function __construct(array $config)
    {
        $this->config = $config;
    }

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
        $requestId = $this->generateRequestId();
        $startedAt = microtime(true);
        $model     = trim((string)AiModelSetting::getValue(AiModelSetting::TEXT_MODEL, ''));
        $response  = null;
        try {
            $response = (new Client())->createRequest()
                                      ->setMethod('POST')
                                      ->setUrl($this->config['endpoint'])
                                      ->setFormat(Client::FORMAT_JSON)
                                      ->addHeaders(array_filter([
                                          'Authorization' => 'Bearer ' . $this->config['internalApiKey'],
                                          'Accept'        => 'application/json',
                                          'X-AI-Model'    => $model,
                                      ]))
                                      ->setData([
                                          'request_id'       => $requestId,
                                          'source_text'      => $sourceText,
                                          'reference_answer' => $referenceAnswer,
                                          'learner_answer'   => $learnerAnswer,
                                          'focus_word'       => $focusWord ?: null,
                                          'level'            => $level ?: null,
                                          'locale'           => $this->getSupportedLocale(),
                                          'activity_type'    => (string)($context['activity_type'] ?? SkillActivity::TYPE_WRITING_SENTENCE),
                                          'prompt'           => (string)($context['prompt'] ?? ''),
                                          'word_limit_min'   => isset($context['word_limit_min']) ? (int)$context['word_limit_min'] : null,
                                          'word_limit_max'   => isset($context['word_limit_max']) ? (int)$context['word_limit_max'] : null,
                                      ])
                                      ->setOptions([
                                          'timeout'        => (int)($this->config['timeout'] ?? 15),
                                          'userAgent'      => 'EnglishWithHai/1.0',
                                          'followLocation' => false,
                                      ])
                                      ->send();

            if (!$response->isOk) {
                throw new RuntimeException('AI writing service returned HTTP ' . $response->statusCode . '.');
            }

            $result = $this->normalizeResponse($response->data, $requestId);
            $this->logUsage($requestId, $result, 'success', (int)$response->statusCode, null, $startedAt, $model);
            return $result;
        } catch (Throwable $exception) {
            $statusCode = $response === null ? null : (int)$response->statusCode;
            $this->logUsage($requestId, [], $statusCode === 429 ? 'quota' : 'error', $statusCode,
                'writing_evaluation_failed', $startedAt, $model);
            throw $exception;
        }
    }

    /**
     * @param mixed  $data
     * @param string $requestId
     * @return array
     */
    private function normalizeResponse($data, $requestId)
    {
        if (!is_array($data)
            || ($data['request_id'] ?? null) !== $requestId
            || !isset($data['score'], $data['subscores'], $data['strengths'], $data['improvements'])
            || !is_array($data['subscores'])
            || !is_array($data['strengths'])
            || !is_array($data['improvements'])
        ) {
            throw new RuntimeException('AI writing service returned an invalid response.');
        }

        $score = filter_var($data['score'], FILTER_VALIDATE_INT, [
            'options' => [
                'min_range' => SkillAttempt::MIN_SCORE,
                'max_range' => SkillAttempt::MAX_SCORE,
            ],
        ]);
        if ($score === false) {
            throw new RuntimeException('AI writing service returned an invalid score.');
        }

        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];

        $strengthDetails    = $this->extractDetails($data['strengths'], false);
        $improvementDetails = $this->extractDetails($data['improvements'], true);

        return [
            'score'              => (int)$score,
            'strengths'          => array_column($strengthDetails, 'message'),
            'improvements'       => array_column($improvementDetails, 'message'),
            'strengthDetails'    => $strengthDetails,
            'improvementDetails' => $improvementDetails,
            'errors'             => $improvementDetails,
            'subscores'          => $data['subscores'],
            'evaluationSource'   => WritingAttempt::SOURCE_AI,
            'provider'           => (string)($metadata['provider'] ?? ''),
            'model'              => (string)($metadata['model'] ?? ''),
            'promptVersion'      => (string)($metadata['prompt_version'] ?? ''),
            'latencyMs'          => isset($metadata['latency_ms']) ? (int)$metadata['latency_ms'] : null,
            'requestId'          => $requestId,
            'inputTokens'        => isset($metadata['input_tokens']) ? (int)$metadata['input_tokens'] : null,
            'outputTokens'       => isset($metadata['output_tokens']) ? (int)$metadata['output_tokens'] : null,
            'thinkingTokens'     => isset($metadata['thinking_tokens']) ? (int)$metadata['thinking_tokens'] : null,
            'cachedTokens'       => isset($metadata['cached_tokens']) ? (int)$metadata['cached_tokens'] : null,
            'totalTokens'        => isset($metadata['total_tokens']) ? (int)$metadata['total_tokens'] : null,
        ];
    }

    /**
     * @param       $requestId
     * @param array $result
     * @param       $status
     * @param       $httpStatus
     * @param       $errorCode
     * @param       $startedAt
     * @param       $fallbackModel
     * @return void
     */
    private function logUsage($requestId, array $result, $status, $httpStatus, $errorCode, $startedAt, $fallbackModel)
    {
        AiUsageLog::recordSafely([
            'request_id'      => $requestId,
            'user_id'         => Yii::$app->has('user') && !Yii::$app->user->isGuest ? (int)Yii::$app->user->id : null,
            'endpoint'        => '/api/v1/writing/evaluate',
            'method'          => 'POST',
            'skill'           => 'writing',
            'provider'        => $result['provider'] ?? null,
            'model'           => $result['model'] ?? ($fallbackModel ?: null),
            'prompt_version'  => $result['promptVersion'] ?? null,
            'input_tokens'    => $result['inputTokens'] ?? null,
            'output_tokens'   => $result['outputTokens'] ?? null,
            'thinking_tokens' => $result['thinkingTokens'] ?? null,
            'cached_tokens'   => $result['cachedTokens'] ?? null,
            'total_tokens'    => $result['totalTokens'] ?? null,
            'latency_ms'      => $result['latencyMs'] ?? (int)round((microtime(true) - $startedAt) * 1000),
            'status'          => $status,
            'http_status'     => $httpStatus,
            'error_code'      => $errorCode,
            'attempt_count'   => 1,
        ]);
    }

    /**
     * @param array $items
     * @param       $withCode
     * @return array
     */
    private function extractDetails(array $items, $withCode)
    {
        $details = [];
        foreach ($items as $item) {
            if (!is_array($item)) {
                continue;
            }
            $message = trim((string)($item['message'] ?? ''));
            if ($message === '') {
                continue;
            }
            $category  = trim((string)($item['category'] ?? WritingEvaluationService::CATEGORY_GRAMMAR))
                ?: WritingEvaluationService::CATEGORY_GRAMMAR;
            $details[] = [
                'category'    => $category,
                'code'        => $withCode
                    ? (trim((string)($item['code'] ?? '')) ?: $category . '.general')
                    : '',
                'message'     => $message,
                'span'        => trim((string)($item['span'] ?? '')),
                'replacement' => trim((string)($item['replacement'] ?? '')),
            ];
        }

        return array_slice(
            $details,
            0,
            $withCode
                ? WritingEvaluationService::MAX_IMPROVEMENTS
                : WritingEvaluationService::MAX_STRENGTHS
        );
    }

    /**
     * @return string
     */
    private function getSupportedLocale()
    {
        return Yii::$app->language === 'en-US' ? 'en-US' : 'vi-VN';
    }

    /**
     * @param array $items
     * @return array
     */
    private function extractMessages(array $items)
    {
        $messages = [];
        foreach ($items as $item) {
            $message = is_array($item) ? trim((string)($item['message'] ?? '')) : '';
            if ($message !== '') {
                $messages[] = $message;
            }
        }

        return array_slice(
            array_values(array_unique($messages)),
            0,
            WritingEvaluationService::MAX_IMPROVEMENTS
        );
    }

    /**
     * @return string
     */
    private function generateRequestId()
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);
        $hex      = bin2hex($bytes);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hex, 0, 8),
            substr($hex, 8, 4),
            substr($hex, 12, 4),
            substr($hex, 16, 4),
            substr($hex, 20)
        );
    }
}
