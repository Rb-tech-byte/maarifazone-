<?php

namespace App\Exceptions;

use Illuminate\Http\Client\Response;
use RuntimeException;

/**
 * Exception raised when a Wolinet AI API request fails.
 */
class WolinetException extends RuntimeException
{
    public readonly int $statusCode;

    public readonly string $errorCategory;

    public readonly string $responseBody;

    public function __construct(
        string $message,
        int $statusCode = 0,
        string $errorCategory = 'unknown',
        string $responseBody = '',
        ?\Throwable $previous = null
    ) {
        parent::__construct($message, $statusCode, $previous);

        $this->statusCode = $statusCode;
        $this->errorCategory = $errorCategory;
        $this->responseBody = $responseBody;
    }

    /**
     * Build a structured WolinetException from a failed HTTP response.
     */
    public static function fromResponse(Response $response, string $context = 'Wolinet AI request failed'): self
    {
        $status = $response->status();
        $body = $response->body();
        $category = self::categorizeStatus($status);

        $detail = self::extractErrorMessage($response);
        $message = $detail !== null
            ? "{$context} (HTTP {$status} [{$category}]): {$detail}"
            : "{$context} (HTTP {$status} [{$category}]).";

        return new self($message, $status, $category, $body);
    }

    /**
     * Map HTTP status codes to semantic Wolinet error categories.
     */
    public static function categorizeStatus(int $status): string
    {
        return match ($status) {
            400 => 'validation',
            401 => 'auth',
            403 => 'forbidden',
            429 => 'rate_limit',
            502, 503 => 'retry',
            default => $status >= 500
                ? 'server'
                : ($status >= 400 ? 'client' : 'network'),
        };
    }

    /**
     * Whether the failure represents a transient condition safe for retrying.
     */
    public function isRetryable(): bool
    {
        return in_array($this->errorCategory, ['retry', 'network'], true);
    }

    protected static function extractErrorMessage(Response $response): ?string
    {
        $json = $response->json();

        if (! is_array($json)) {
            return null;
        }

        $candidate = $json['error']['message']
            ?? $json['message']
            ?? $json['detail']
            ?? (is_string($json['error'] ?? null) ? $json['error'] : null);

        return is_string($candidate) && trim($candidate) !== '' ? trim($candidate) : null;
    }
}

