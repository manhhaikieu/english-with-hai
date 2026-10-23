<?php

namespace common\exceptions;

use RuntimeException;

/**
 * Represents a normalized failure returned by the internal AI API.
 */
class AiApiException extends RuntimeException
{
    /** @var string */
    private $errorCode;

    /** @var int|null */
    private $statusCode;

    /** @var bool */
    private $retryable;

    /**
     * @param string   $message
     * @param string   $errorCode
     * @param int|null $statusCode
     * @param bool     $retryable
     * @param \Throwable|null $previous
     */
    public function __construct(
        $message,
        $errorCode = 'ai_api_unavailable',
        $statusCode = null,
        $retryable = false,
        \Throwable $previous = null
    ) {
        parent::__construct($message, 0, $previous);
        $this->errorCode  = $errorCode;
        $this->statusCode = $statusCode;
        $this->retryable  = $retryable;
    }

    /**
     * @return string
     */
    public function getErrorCode()
    {
        return $this->errorCode;
    }

    /**
     * @return int|null
     */
    public function getStatusCode()
    {
        return $this->statusCode;
    }

    /**
     * @return bool
     */
    public function isRetryable()
    {
        return $this->retryable;
    }
}
