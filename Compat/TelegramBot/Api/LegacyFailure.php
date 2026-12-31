<?php

declare(strict_types=1);

namespace TelegramBot\Api;

/** @internal Mirrors the fields read from phptg 0.21.1 FailResult and ResponseParameters. */
final class LegacyFailure
{
    public ?string $description;
    public ?int $errorCode;
    public ?array $parameters = null;

    public function __construct(public int $statusCode, array $body)
    {
        $this->description = is_string($body['description'] ?? null) ? $body['description'] : null;
        $this->errorCode = is_int($body['error_code'] ?? null) ? $body['error_code'] : null;

        $parameters = $body['parameters'] ?? null;
        if (is_array($parameters)) {
            $chatId = $parameters['migrate_to_chat_id'] ?? null;
            $retryAfter = $parameters['retry_after'] ?? null;
            $this->parameters = [
                'migrate_to_chat_id' => is_int($chatId) ? $chatId : null,
                'retry_after' => is_int($retryAfter) ? $retryAfter : null,
            ];
        }
    }
}
