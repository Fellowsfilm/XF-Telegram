<?php

declare(strict_types=1);

use Phptg\BotApi\Curl\Curl;
use Phptg\BotApi\Curl\CurlException;
use Phptg\BotApi\Curl\CurlInterface;
use Phptg\BotApi\ParseResult\TelegramParseResultException;
use Phptg\BotApi\TelegramBotApi;
use TelegramBot\Api\BotApi;
use TelegramBot\Api\Client;
use TelegramBot\Api\HttpException;
use TelegramBot\Api\InvalidJsonException;
use TelegramBot\Api\LegacyApi;
use TelegramBot\Api\Types\Inline\InlineKeyboardMarkup;

if (PHP_SAPI !== 'cli') {
    exit;
}

$root = dirname(__DIR__);
if (($argv[1] ?? '') === 'xf') {
    // Use the local XF loader without booting the application or reading site configuration.
    $src = dirname($root, 3);
    require $src . '/XF.php';
    XF::$autoLoader = require $src . '/vendor/autoload.php';
    $app = (new ReflectionClass(XF\App::class))->newInstanceWithoutConstructor();
    $manifest = json_decode(file_get_contents($root . '/addon.json'), true, flags: JSON_THROW_ON_ERROR);
    (new XF\ComposerAutoload($app, $root . '/' . $manifest['composer_autoload']))->autoloadAll();
} else {
    require $root . '/vendor/autoload.php';
}

function same(mixed $expected, mixed $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Expected ' . var_export($expected, true) . ', got ' . var_export($actual, true));
    }
}

same(true, in_array(realpath($root . '/Compat/platform.php'), get_included_files(), true));

if (!extension_loaded('curl')) {
    if (!ini_get('allow_url_fopen')) {
        try {
            new BotApi('offline');
        } catch (LogicException $e) {
            same('Failed to initialize the default transport. Enable cURL PHP extension or provide a transport manually.', $e->getMessage());
            echo PHP_VERSION . " no transport passed\n";
            exit;
        }
        throw new RuntimeException('Expected initialization failure.');
    }

    final class OfflineStream
    {
        public $context;
        public static int $status = 200;
        private string $body;

        public function stream_open($url, $mode, $options, &$opened): bool
        {
            $http = stream_context_get_options($this->context)['http'];
            same('https://api.telegram.org/botoffline/getWebhookInfo', $url);
            same('POST', $http['method']);
            same('[]', $http['content']);
            same(true, $http['ignore_errors']);
            $GLOBALS['http_response_header'] = ['HTTP/1.1 ' . self::$status];
            $this->body = self::$status === 200 ? '{"ok":true,"result":9}' : '{"ok":false}';
            return true;
        }

        public function stream_read($count): string
        {
            $body = $this->body;
            $this->body = '';
            return $body;
        }

        public function stream_stat(): array
        {
            return [];
        }

        public function stream_eof(): bool
        {
            return $this->body === '';
        }
    }

    if (in_array('https', stream_get_wrappers(), true)) {
        same(true, stream_wrapper_unregister('https'));
    }
    same(true, stream_wrapper_register('https', OfflineStream::class));
    $api = new BotApi('offline');
    same(9, $api->getWebhookInfo());
    OfflineStream::$status = 503;
    try {
        $api->getWebhookInfo();
    } catch (HttpException $e) {
        same(503, $e->getCode());
        echo PHP_VERSION . " streams passed\n";
        exit;
    }
    throw new RuntimeException('Expected HTTP error.');
}

// Replace the SDK's lowest-level cURL adapter before either implementation can load it.
final class OfflineCurl implements CurlInterface
{
    public static array $options;
    public static string $body = '{"ok":true,"result":true}';
    public static int $status = 200;
    public static bool $fail = false;

    public function init(): CurlHandle
    {
        return curl_init();
    }

    public function share_setopt(CurlShareHandle $handle, int $option, mixed $value): void
    {
        same(CURLSHOPT_SHARE, $option);
    }

    public function setopt_array(CurlHandle $handle, array $options): void
    {
        self::$options = $options;
    }

    public function exec(CurlHandle $handle): ?string
    {
        if (self::$fail) {
            throw new CurlException('CURL error: offline', 28);
        }
        return self::$body;
    }

    public function getinfo(CurlHandle $handle, ?int $option = null): mixed
    {
        same(CURLINFO_HTTP_CODE, $option);
        return self::$status;
    }
}

if (!class_alias(OfflineCurl::class, Curl::class)) {
    throw new RuntimeException('Could not install offline cURL adapter.');
}

$api = new class('offline') extends BotApi {
    public function implementation(): string
    {
        return get_class($this->api);
    }
};
same(PHP_VERSION_ID < 80200 ? LegacyApi::class : TelegramBotApi::class, $api->implementation());

OfflineCurl::$body = '{"ok":true,"result":{"id":5000000001,"is_bot":true}}';
same(5000000001, $api->getMe()->getId());
same('[]', OfflineCurl::$options[CURLOPT_POSTFIELDS]);
same(false, isset(OfflineCurl::$options[CURLOPT_PROXY]));

$api->setProxy('proxy.invalid')->setCurlOption(CURLOPT_TIMEOUT, 15);
OfflineCurl::$body = '{"ok":true,"result":{"message_id":9,"chat":{"id":7}}}';
$buttons = [[['text' => 'Yes', 'callback_data' => 'approve']]];
$message = $api->sendMessage(7, 'Hello', null, true, null, new InlineKeyboardMarkup($buttons));
same(7, $message->getChat()->getId());
$body = json_encode([
    'chat_id' => 7, 'text' => 'Hello', 'reply_markup' => ['inline_keyboard' => $buttons],
    'disable_notification' => false, 'link_preview_options' => ['is_disabled' => true],
], JSON_THROW_ON_ERROR);
$options = OfflineCurl::$options;
same('https://api.telegram.org/botoffline/sendMessage', $options[CURLOPT_URL]);
same(true, $options[CURLOPT_POST]);
same($body, $options[CURLOPT_POSTFIELDS]);
same(['Content-Length: ' . strlen($body), 'Content-Type: application/json; charset=utf-8'], $options[CURLOPT_HTTPHEADER]);
same(true, $options[CURLOPT_RETURNTRANSFER]);
same(true, $options[CURLOPT_SHARE] instanceof CurlShareHandle);
same('proxy.invalid', $options[CURLOPT_PROXY]);
same(15, $options[CURLOPT_TIMEOUT]);

OfflineCurl::$body = '{"ok":true,"result":true}';
$api->unsetCurlOption(CURLOPT_TIMEOUT)->setCurlOption(CURLOPT_PROXY, 'override.invalid');
same(true, $api->setWebhook('https://example.invalid', null, 20, ['message'], false));
same('override.invalid', OfflineCurl::$options[CURLOPT_PROXY]);
same(false, isset(OfflineCurl::$options[CURLOPT_TIMEOUT]));
same('["message"]', json_decode(OfflineCurl::$options[CURLOPT_POSTFIELDS], true)['allowed_updates']);
same(true, $api->resetCurlOptions()->answerCallbackQuery('cb'));
same('proxy.invalid', OfflineCurl::$options[CURLOPT_PROXY]);
same(true, $api->setProxy(null)->deleteWebhook());
same(false, isset(OfflineCurl::$options[CURLOPT_PROXY]));

OfflineCurl::$body = '{"ok":true,"result":[{"update_id":8,"callback_query":{"id":"cb","data":"approve"}}]}';
$client = new Client('offline');
$updates = $client->getUpdates(8, 55, 1, '["callback_query"]');
same(8, $updates[0]->getUpdateId());
$client->callbackQuery(static function ($query) use (&$callback) {
    $callback = $query->getData();
})->handle($updates);
same('approve', $callback);

OfflineCurl::$body = '{"ok":true,"result":null}';
same(null, $api->call('setMyCommands', ['commands' => []]));

function failure(BotApi $api, int $status, string $body, string $type, string $message, int $code = 0, array $parameters = []): void
{
    OfflineCurl::$status = $status;
    OfflineCurl::$body = $body;
    try {
        $api->getWebhookInfo();
    } catch (TelegramBot\Api\Exception $e) {
        same($type, get_class($e));
        same($message, $e->getMessage());
        same($code, $e->getCode());
        if ($e instanceof HttpException) {
            same($parameters, $e->getParameters());
        } elseif ($e instanceof InvalidJsonException) {
            same(true, $e->getPrevious() instanceof TelegramParseResultException);
        }
        return;
    }
    throw new RuntimeException('Expected ' . $type);
}

failure($api, 502, '{', InvalidJsonException::class, 'Failed to decode JSON response. Status code: 502.');
failure($api, 200, 'null', InvalidJsonException::class, 'Expected telegram response as array. Got "null".');
failure($api, 200, '{"ok":1}', InvalidJsonException::class, 'Incorrect "ok" field in response. Status code: 200.');
failure($api, 200, '{"ok":true}', InvalidJsonException::class, 'Not found "result" field in response. Status code: 200.');
failure($api, 200, '{"ok":false,"error_code":400,"description":"bad"}', TelegramBot\Api\Exception::class, 'bad', 400);
failure($api, 503, '{"ok":false,"error_code":"bad"}', HttpException::class, 'Telegram Bot API request failed.', 503);
failure($api, 400, '{"ok":false,"description":"slow","error_code":429,"parameters":{"migrate_to_chat_id":-5000000001,"retry_after":12}}',
    HttpException::class, 'slow', 429, ['migrate_to_chat_id' => -5000000001, 'retry_after' => 12]);
failure($api, 429, '{"ok":false,"parameters":{"retry_after":"12"}}', HttpException::class,
    'Telegram Bot API request failed.', 429, ['migrate_to_chat_id' => null, 'retry_after' => null]);
OfflineCurl::$fail = true;
failure($api, 0, '', HttpException::class, 'CURL error: offline', 28);

echo PHP_VERSION . ' ' . ($argv[1] ?? 'composer') . ' ' . $api->implementation() . " passed\n";
