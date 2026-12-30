<?php

namespace TelegramBot\Api;

use Phptg\BotApi\CustomMethod;
use Phptg\BotApi\FailResult;
use Phptg\BotApi\ParseResult\TelegramParseResultException;
use Phptg\BotApi\TelegramBotApi;
use Phptg\BotApi\Transport\CurlTransport;
use Phptg\BotApi\Transport\MimeTypeResolver\ApacheMimeTypeResolver;
use TelegramBot\Api\Types\Message;
use TelegramBot\Api\Types\Update;
use TelegramBot\Api\Types\User;

class BotApi
{
    protected $token;
    protected $baseUrl = 'https://api.telegram.org';
    protected $proxy;
    protected $curlOptions = [];
    protected $api;

    public function __construct($token, $trackerToken = null)
    {
        $this->token = $token;
        $this->rebuildApi();
    }

    public function setProxy($proxy)
    {
        $this->proxy = $proxy;
        $this->rebuildApi();

        return $this;
    }

    public function setCurlOption($option, $value)
    {
        $this->curlOptions[$option] = $value;
        $this->rebuildApi();

        return $this;
    }

    public function unsetCurlOption($option)
    {
        unset($this->curlOptions[$option]);
        $this->rebuildApi();

        return $this;
    }

    public function resetCurlOptions()
    {
        $this->curlOptions = [];
        $this->rebuildApi();

        return $this;
    }

    public function call($method, ?array $data = null)
    {
        $data = $this->prepareData($data ?: []);

        try {
            $result = $this->api instanceof LegacyApi
                ? $this->api->call((string) $method, $data)
                : $this->api->call(new CustomMethod((string) $method, $data));
        } catch (TelegramParseResultException $e) {
            throw new InvalidJsonException($e->getMessage(), (int) $e->getCode(), $e);
        } catch (\Throwable $e) {
            throw new HttpException($e->getMessage(), (int) $e->getCode(), $e);
        }

        if ($result instanceof FailResult || $result instanceof LegacyFailure) {
            $status = $result instanceof FailResult ? $result->response->statusCode : $result->statusCode;
            $message = $result->description ?: 'Telegram Bot API request failed.';
            $code = $result->errorCode ?: $status;

            if ($status >= 400) {
                throw new HttpException($message, $code, null, $this->objectToArray($result->parameters));
            }

            throw new Exception($message, $code);
        }

        return $this->objectToArray($result);
    }

    public function getMe()
    {
        return User::fromResponse($this->call('getMe'));
    }

    public function sendMessage(
        $chatId,
        $text,
        $parseMode = null,
        $disablePreview = false,
        $replyToMessageId = null,
        $replyMarkup = null,
        $disableNotification = false
    ) {
        $data = [
            'chat_id' => $chatId,
            'text' => $text,
            'parse_mode' => $parseMode,
            'reply_to_message_id' => $replyToMessageId,
            'reply_markup' => $replyMarkup,
            'disable_notification' => (bool) $disableNotification,
        ];

        if ($disablePreview !== null) {
            $data['link_preview_options'] = ['is_disabled' => (bool) $disablePreview];
        }

        return Message::fromResponse($this->call('sendMessage', $data));
    }

    public function setWebhook($url, $certificate = null, $maxConnections = null, $allowedUpdates = null, $dropPendingUpdates = null, $secretToken = null)
    {
        return $this->call('setWebhook', [
            'url' => $url,
            'certificate' => $certificate,
            'max_connections' => $maxConnections,
            'allowed_updates' => is_array($allowedUpdates) ? json_encode($allowedUpdates) : $allowedUpdates,
            'drop_pending_updates' => $dropPendingUpdates,
            'secret_token' => $secretToken,
        ]);
    }

    public function deleteWebhook($dropPendingUpdates = null)
    {
        return $this->call('deleteWebhook', [
            'drop_pending_updates' => $dropPendingUpdates,
        ]);
    }

    public function getWebhookInfo()
    {
        return $this->call('getWebhookInfo');
    }

    public function getUpdates($offset = null, $limit = null, $timeout = null, $allowedUpdates = null)
    {
        $updates = $this->call('getUpdates', [
            'offset' => $offset,
            'limit' => $limit,
            'timeout' => $timeout,
            'allowed_updates' => $allowedUpdates,
        ]);

        return array_map(static function ($update) {
            return $update instanceof Update ? $update : Update::fromResponse($update);
        }, is_array($updates) ? $updates : []);
    }

    public function answerCallbackQuery($callbackQueryId, $text = null, $showAlert = false, $url = null, $cacheTime = null)
    {
        return $this->call('answerCallbackQuery', [
            'callback_query_id' => $callbackQueryId,
            'text' => $text,
            'show_alert' => $showAlert,
            'url' => $url,
            'cache_time' => $cacheTime,
        ]);
    }

    public static function jsonValidate($jsonString, $asArray)
    {
        $json = json_decode($jsonString, $asArray);

        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new InvalidJsonException(json_last_error_msg(), json_last_error());
        }

        return $json;
    }

    public function __call($name, array $arguments)
    {
        if (method_exists($this, $name)) {
            return call_user_func_array([$this, $name], $arguments);
        }

        $data = $arguments[0] ?? [];
        if (!is_array($data)) {
            throw new BadMethodCallException("Method {$name} not exists");
        }

        return $this->call($name, $data);
    }

    protected function rebuildApi()
    {
        $curl = $this->proxy || $this->curlOptions ? new ProxyCurl($this->proxy, $this->curlOptions) : null;
        if (PHP_VERSION_ID < 80200) {
            $this->api = new LegacyApi($this->token, $this->baseUrl, $curl);
            return;
        }

        $transport = $curl ? new CurlTransport(new ApacheMimeTypeResolver(), $curl) : null;
        $this->api = new TelegramBotApi($this->token, $this->baseUrl, $transport);
    }

    protected function prepareData(array $data)
    {
        if (array_key_exists('disable_web_page_preview', $data) && !array_key_exists('link_preview_options', $data)) {
            $data['link_preview_options'] = ['is_disabled' => (bool) $data['disable_web_page_preview']];
            unset($data['disable_web_page_preview']);
        }

        $prepared = [];
        foreach ($data as $key => $value) {
            if ($value === null) {
                continue;
            }

            $prepared[$key] = $this->prepareValue($key, $value);
        }

        return $prepared;
    }

    protected function prepareValue($key, $value)
    {
        if ($value instanceof BaseType) {
            return $value->toJson(true);
        }

        if (is_array($value)) {
            $prepared = [];
            foreach ($value as $childKey => $childValue) {
                if ($childValue !== null) {
                    $prepared[$childKey] = $this->prepareValue($childKey, $childValue);
                }
            }

            return $prepared;
        }

        if (is_string($value) && in_array($key, ['reply_markup', 'link_preview_options', 'reply_parameters'], true)) {
            $decoded = json_decode($value, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                return $this->prepareValue($key, $decoded);
            }
        }

        return $value;
    }

    protected function objectToArray($value)
    {
        if ($value instanceof BaseType) {
            return $value->toArray();
        }

        if ($value instanceof \DateTimeInterface) {
            return $value->getTimestamp();
        }

        if (is_array($value)) {
            $converted = [];
            foreach ($value as $key => $item) {
                $converted[$key] = $this->objectToArray($item);
            }

            return $converted;
        }

        if (is_object($value)) {
            $converted = [];
            $reflection = new \ReflectionObject($value);
            foreach ($reflection->getProperties(\ReflectionProperty::IS_PUBLIC) as $property) {
                if ($property->isStatic()) {
                    continue;
                }

                $converted[self::camelToSnake($property->getName())] = $this->objectToArray($property->getValue($value));
            }

            return $converted;
        }

        return $value;
    }

    protected static function camelToSnake($value)
    {
        $snake = preg_replace('/(?<!^)[A-Z]/', '_$0', (string) $value);

        return strtolower($snake);
    }
}
