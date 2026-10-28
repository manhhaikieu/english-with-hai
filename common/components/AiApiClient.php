<?php

namespace common\components;

use common\exceptions\AiApiException;
use common\models\AiModelSetting;
use common\models\AiUsageLog;
use Throwable;
use Yii;
use yii\base\Component;
use yii\httpclient\Client;

/**
 * Shared HTTP client for schema-validated calls to EnglishWithHai AI.
 */
class AiApiClient extends Component
{
    /** @var bool|null */
    public $enabled;

    /** @var string|null */
    public $baseUrl;

    /** @var string|null */
    public $internalApiKey;

    /** @var int|null */
    public $timeout;

    /** @var int|null */
    public $maxAttempts;

    /**
     * {@inheritdoc}
     */
    public function init()
    {
        parent::init();

        $config = Yii::$app->params['aiApi'] ?? [];
        $legacy = Yii::$app->params['aiWriting'] ?? [];

        if ($this->enabled === null) {
            $this->enabled = isset($config['enabled'])
                ? (bool)$config['enabled']
                : (bool)($legacy['enabled'] ?? false);
        }
        if ($this->baseUrl === null) {
            $this->baseUrl = $config['baseUrl'] ?? $this->extractBaseUrl($legacy['endpoint'] ?? '');
        }
        if ($this->internalApiKey === null) {
            $this->internalApiKey = !empty($config['internalApiKey'])
                ? $config['internalApiKey']
                : ($legacy['internalApiKey'] ?? '');
        }
        if ($this->timeout === null) {
            $this->timeout = max(1, (int)($config['timeout'] ?? $legacy['timeout'] ?? 15));
        }
        if ($this->maxAttempts === null) {
            $this->maxAttempts = max(1, min(3, (int)($config['maxAttempts'] ?? 2)));
        }

        $this->baseUrl = rtrim((string)$this->baseUrl, '/');
    }

    /**
     * @return bool
     */
    public function isConfigured()
    {
        return $this->enabled && $this->baseUrl !== '' && (string)$this->internalApiKey !== '';
    }

    /**
     * @param string $path
     * @param array  $payload
     * @param string|null $requestId
     * @return array
     * @throws AiApiException
     */
    public function post($path, array $payload, $requestId = null)
    {
        $requestId             = $requestId ?: $this->generateRequestId();
        $payload['request_id'] = $requestId;

        return $this->request('POST', $path, $payload, $requestId);
    }

    /**
     * @param string $path
     * @param string|null $requestId
     * @return array
     * @throws AiApiException
     */
    public function get($path, $requestId = null)
    {
        return $this->request('GET', $path, [], $requestId);
    }

    /**
     * @param string $method
     * @param string $path
     * @param array  $payload
     * @param string|null $requestId
     * @return array
     * @throws AiApiException
     */
    private function request($method, $path, array $payload, $requestId)
    {
        if (!$this->isConfigured()) {
            throw new AiApiException(
                'The internal AI API is not configured.',
                'ai_api_not_configured'
            );
        }

        $requestId = $requestId ?: $this->generateRequestId();
        $lastError = null;
        $startedAt = microtime(true);
        $model = $this->resolveModel($path);

        for ($attempt = 1; $attempt <= $this->maxAttempts; $attempt++) {
            try {
                $request = (new Client())->createRequest()
                    ->setMethod($method)
                    ->setUrl($this->baseUrl . '/' . ltrim($path, '/'))
                    ->addHeaders(array_filter([
                        'Authorization' => 'Bearer ' . $this->internalApiKey,
                        'Accept'        => 'application/json',
                        'X-Request-ID'  => $requestId,
                        'X-AI-Model'    => $model,
                    ], static function ($value) {
                        return $value !== null && $value !== '';
                    }))
                    ->setOptions([
                        'timeout'        => $this->timeout,
                        'userAgent'      => 'EnglishWithHai/1.0',
                        'followLocation' => false,
                    ]);

                if ($method !== 'GET') {
                    $request->setFormat(Client::FORMAT_JSON)->setData($payload);
                }

                $response = $request->send();
                if ($response->isOk) {
                    $result = $this->normalizeEnvelope($response->data, $requestId);
                    $this->logUsage($method, $path, $requestId, $result['metadata'], [
                        'status' => 'success',
                        'http_status' => (int)$response->statusCode,
                        'attempt_count' => $attempt,
                        'fallback_model' => $model,
                        'elapsed_ms' => round((microtime(true) - $startedAt) * 1000),
                    ]);
                    return $result;
                }

                $lastError = $this->createHttpException($response->statusCode, $response->data);
            } catch (AiApiException $exception) {
                $lastError = $exception;
            } catch (Throwable $exception) {
                $lastError = new AiApiException(
                    'The internal AI API is temporarily unavailable.',
                    'ai_api_transport_error',
                    null,
                    true,
                    $exception
                );
            }

            if (!$lastError->isRetryable() || $attempt >= $this->maxAttempts) {
                $this->logUsage($method, $path, $requestId, [], [
                    'status' => $lastError->getStatusCode() === 429 ? 'quota' : 'error',
                    'http_status' => $lastError->getStatusCode(),
                    'error_code' => $lastError->getErrorCode(),
                    'attempt_count' => $attempt,
                    'fallback_model' => $model,
                    'elapsed_ms' => round((microtime(true) - $startedAt) * 1000),
                ]);
                throw $lastError;
            }

            usleep(150000 * $attempt);
        }

        throw $lastError ?: new AiApiException('The internal AI API is unavailable.');
    }

    /**
     * @param $path
     * @return string
     */
    private function resolveModel($path)
    {
        $key = strpos((string)$path, '/listening/speech') !== false
            ? AiModelSetting::TTS_MODEL
            : AiModelSetting::TEXT_MODEL;
        return trim((string)AiModelSetting::getValue($key, ''));
    }

    /**
     * @param       $method
     * @param       $path
     * @param       $requestId
     * @param array $metadata
     * @param array $context
     * @return void
     */
    private function logUsage($method, $path, $requestId, array $metadata, array $context)
    {
        if (!$this->isUsageEndpoint($path, $matches)) {
            return;
        }

        $userId = null;
        if (Yii::$app !== null && Yii::$app->has('user') && !Yii::$app->user->isGuest) {
            $userId = (int)Yii::$app->user->id;
        }

        AiUsageLog::recordSafely([
            'request_id' => (string)$requestId,
            'user_id' => $userId,
            'endpoint' => '/' . ltrim((string)$path, '/'),
            'method' => strtoupper((string)$method),
            'skill' => $matches[1] ?? null,
            'provider' => $metadata['provider'] ?? null,
            'model' => $metadata['model'] ?? ($context['fallback_model'] ?: null),
            'prompt_version' => $metadata['prompt_version'] ?? null,
            'input_tokens' => $metadata['input_tokens'] ?? null,
            'output_tokens' => $metadata['output_tokens'] ?? null,
            'thinking_tokens' => $metadata['thinking_tokens'] ?? null,
            'cached_tokens' => $metadata['cached_tokens'] ?? null,
            'total_tokens' => $metadata['total_tokens'] ?? null,
            'latency_ms' => $metadata['latency_ms'] ?? $context['elapsed_ms'],
            'status' => $context['status'],
            'http_status' => $context['http_status'],
            'error_code' => $context['error_code'] ?? null,
            'attempt_count' => $context['attempt_count'],
        ]);
    }

    /**
     * @param $path
     * @param $matches
     * @return bool
     */
    private function isUsageEndpoint($path, &$matches = null)
    {
        $matches = [];
        return preg_match('#/api/v1/(reading|listening|writing|speaking|vocabulary)/#', (string)$path, $matches) === 1;
    }

    /**
     * @param mixed  $payload
     * @param string $requestId
     * @return array
     * @throws AiApiException
     */
    private function normalizeEnvelope($payload, $requestId)
    {
        if (!is_array($payload)
            || ($payload['success'] ?? null) !== true
            || !array_key_exists('data', $payload)
            || !is_array($payload['metadata'] ?? null)
            || !array_key_exists('error', $payload)
            || $payload['error'] !== null
        ) {
            throw new AiApiException(
                'The internal AI API returned an invalid response.',
                'invalid_ai_api_response'
            );
        }

        $responseRequestId = $payload['metadata']['request_id'] ?? null;
        if ($responseRequestId !== null && $responseRequestId !== $requestId) {
            throw new AiApiException(
                'The internal AI API returned a mismatched request ID.',
                'invalid_ai_api_response'
            );
        }

        return [
            'data'       => $payload['data'],
            'metadata'   => $payload['metadata'],
            'request_id' => $requestId,
        ];
    }

    /**
     * @param int   $statusCode
     * @param mixed $payload
     * @return AiApiException
     */
    private function createHttpException($statusCode, $payload)
    {
        $retryableCodes = [429, 500, 502, 503, 504];
        $error          = is_array($payload['error'] ?? null) ? $payload['error'] : [];
        $message        = (string)($error['message'] ?? 'The internal AI API request failed.');
        $errorCode      = (string)($error['code'] ?? 'ai_api_http_error');
        $retryable      = in_array((int)$statusCode, $retryableCodes, true)
            || (bool)($error['retryable'] ?? false);

        return new AiApiException($message, $errorCode, (int)$statusCode, $retryable);
    }

    /**
     * @param string $endpoint
     * @return string
     */
    private function extractBaseUrl($endpoint)
    {
        if ($endpoint === '') {
            return '';
        }

        $position = strpos($endpoint, '/api/v1/');
        return $position === false ? rtrim($endpoint, '/') : substr($endpoint, 0, $position);
    }

    /**
     * @return string
     */
    private function generateRequestId()
    {
        $data       = random_bytes(16);
        $data[6]    = chr((ord($data[6]) & 0x0f) | 0x40);
        $data[8]    = chr((ord($data[8]) & 0x3f) | 0x80);
        $hexadecimal = bin2hex($data);

        return sprintf(
            '%s-%s-%s-%s-%s',
            substr($hexadecimal, 0, 8),
            substr($hexadecimal, 8, 4),
            substr($hexadecimal, 12, 4),
            substr($hexadecimal, 16, 4),
            substr($hexadecimal, 20)
        );
    }
}
