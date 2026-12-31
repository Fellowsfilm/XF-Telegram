<?php

declare(strict_types=1);

namespace TelegramBot\Api;

use Phptg\BotApi\Curl\Curl;
use Phptg\BotApi\Curl\CurlInterface;
use Phptg\BotApi\ParseResult\TelegramParseResultException;

/**
 * PHP 8.0/8.1 backport of the raw JSON CustomMethod path only.
 * Adapted from phptg/bot-api 0.21.1 Api, CurlTransport and NativeTransport.
 * Copyright (c) 2025-2026 Sergei Predvoditelev. See vendor/phptg/bot-api/LICENSE.
 *
 * @internal
 */
final class LegacyApi
{
    private ?\CurlShareHandle $share = null;

    public function __construct(
        private string $token,
        private string $baseUrl,
        private ?CurlInterface $curl = null
    ) {
        if ($this->curl || extension_loaded('curl')) {
            $this->curl ??= new Curl();
            $this->share = curl_share_init();
            foreach ([CURL_LOCK_DATA_COOKIE, CURL_LOCK_DATA_DNS, CURL_LOCK_DATA_SSL_SESSION] as $option) {
                $this->curl->share_setopt($this->share, CURLSHOPT_SHARE, $option);
            }
        } elseif (!ini_get('allow_url_fopen')) {
            throw new \LogicException(
                'Failed to initialize the default transport. Enable cURL PHP extension or provide a transport manually.'
            );
        }
    }

    public function call(string $method, array $data): mixed
    {
        $url = $this->baseUrl . '/bot' . $this->token . '/' . $method;
        $body = json_encode($data, JSON_THROW_ON_ERROR);
        $headers = [
            'Content-Length: ' . strlen($body),
            'Content-Type: application/json; charset=utf-8',
        ];
        [$status, $response] = $this->curl
            ? $this->postCurl($url, $body, $headers)
            : $this->postStream($url, $body, $headers);

        try {
            $decoded = json_decode($response, true, flags: JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            throw new TelegramParseResultException(
                "Failed to decode JSON response. Status code: $status.",
                previous: $e
            );
        }

        if (!is_array($decoded)) {
            throw new TelegramParseResultException(
                'Expected telegram response as array. Got "' . get_debug_type($decoded) . '".'
            );
        }
        if (!is_bool($decoded['ok'] ?? null)) {
            throw new TelegramParseResultException('Incorrect "ok" field in response. Status code: ' . $status . '.');
        }
        if (!$decoded['ok']) {
            return new LegacyFailure($status, $decoded);
        }
        if (!array_key_exists('result', $decoded)) {
            throw new TelegramParseResultException('Not found "result" field in response. Status code: ' . $status . '.');
        }

        return $decoded['result'];
    }

    private function postCurl(string $url, string $body, array $headers): array
    {
        $handle = $this->curl->init();
        $this->curl->setopt_array($handle, [
            CURLOPT_POST => true,
            CURLOPT_URL => $url,
            CURLOPT_POSTFIELDS => $body,
            CURLOPT_HTTPHEADER => $headers,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SHARE => $this->share,
        ]);
        $response = $this->curl->exec($handle);
        $status = $this->curl->getinfo($handle, CURLINFO_HTTP_CODE);

        return [is_int($status) ? $status : 0, $response];
    }

    private function postStream(string $url, string $body, array $headers): array
    {
        $context = stream_context_create(['http' => [
            'method' => 'POST',
            'header' => $headers,
            'content' => $body,
            'ignore_errors' => true,
        ]]);
        set_error_handler(static function (int $number, string $message) {
            throw new \RuntimeException($message);
        });
        try {
            $response = file_get_contents($url, false, $context);
        } finally {
            restore_error_handler();
        }

        $responseHeaders = function_exists('http_get_last_response_headers')
            ? http_get_last_response_headers()
            : ($http_response_header ?? []);
        $status = preg_match('#HTTP/\d+\.\d+ (\d+)#', $responseHeaders[0] ?? '', $matches) ? (int) $matches[1] : 0;

        return [$status, $response];
    }
}
