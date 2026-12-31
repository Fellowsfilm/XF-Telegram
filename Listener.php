<?php

namespace VersoBit\Telegram;

use TelegramBot\Api\Client;
use TelegramBot\Api\Types\CallbackQuery;
use TelegramBot\Api\Types\Message;
use XF\App;
use XF\Container;
use XF\Entity\UserAlert;
use XF\SubContainer\Import;
use XF\Util\Ip;

class Listener
{
    public static function app_setup(App $app)
    {
        $container = $app->container();

        $container['smodders.telegram'] = function (Container $c) use ($app) {
            $class = $app->extendClass('VersoBit\Telegram\SubContainer\Telegram');
            return new $class($c, $app);
        };
    }

    public static function smodders_tgcore__client_setup(Client $client)
    {
        self::registerAuthCommands($client);
        self::registerTwoFactorCallbacks($client);
    }

    public static function import_importer_classes(Import $container, Container $parentContainer, array &$importers)
    {
        $importers[] = 'VersoBit\\Telegram:Telegram';
        $importers[] = 'VersoBit\\Telegram:TelegramTfa';
    }

    public static function entity_post_save(UserAlert $alert)
    {
        if (!$alert->isInsert()) {
            return;
        }

        $user = $alert->Receiver;
        if (!$alert->canView() || !$alert->isAlertRenderable() || !$user->Option->doesReceiveTelegram($alert->content_type, $alert->action)) {
            return;
        }

        $app = $alert->app();
        $telegramContainer = $app->container('smodders.telegram');

        $text = $telegramContainer->asVisitor($user, function () use ($alert, $app) {
            $purifier = $app->service('VersoBit\Telegram:HtmlPurifier', [
                'a' => ['href'],
                'b' => [],
                'strong' => [],
                'i' => [],
                'em' => [],
                'pre' => [],
                'code' => [],
            ]);

            return $purifier->purify($alert->render(), sprintf('%s_%s', $alert->content_type, $alert->action));
        });

        $boardUrl = parse_url(\XF::app()->options()->boardUrl);
        $baseUrl = sprintf('%s://%s', $boardUrl['scheme'], $boardUrl['host']);
        if (array_key_exists('port', $boardUrl)) {
            $baseUrl .= sprintf(':%d', $boardUrl['port']);
        }

        $text = str_replace('href="/', sprintf('href="%s/', $baseUrl), $text);

        $sender = $app->service('VersoBit\Telegram:NotificationSender');
        $sender->send($user, $text, 'HTML', true);
    }

    protected static function registerAuthCommands(Client $client)
    {
        $options = \XF::options();
        $templater = \XF::app()->templater();

        $sendAuthMessage = function (Message $message) use ($client, $options, $templater) {
            if (!self::isPrivateMessage($message)) {
                return;
            }

            $telegramContainer = \XF::app()->container('smodders.telegram');
            $userId = $message->getChat()->getId();

            $telegramContainer->asTelegramVisitorById($userId, function () use ($client, $options, $templater, $userId, $message) {
                self::sendBotMessage($client, $userId, $templater->renderTemplate('public:smodders_tgcore__directauth_message', [
                    'message' => $message,
                    'board' => [
                        'url' => $options->boardUrl,
                        'title' => $options->boardTitle,
                    ],
                ]), self::getLoginKeyboard($options));
            });
        };

        $sendHelpMessage = function (Message $message) use ($client, $options, $templater) {
            if (!self::isPrivateMessage($message)) {
                return;
            }

            self::sendBotMessage($client, $message->getChat()->getId(), $templater->renderTemplate('public:smodders_tgcore__bot_help_message', [
                'board' => [
                    'url' => $options->boardUrl,
                    'title' => $options->boardTitle,
                ],
            ]), self::getHelpKeyboard($options));
        };

        $sendSettingsMessage = function (Message $message) use ($client, $options, $templater) {
            if (!self::isPrivateMessage($message)) {
                return;
            }

            self::sendBotMessage($client, $message->getChat()->getId(), $templater->renderTemplate('public:smodders_tgcore__bot_settings_message', [
                'board' => [
                    'url' => $options->boardUrl,
                    'title' => $options->boardTitle,
                ],
            ]), self::getSettingsKeyboard($options));
        };

        $client->command('auth', function (Message $message) use ($sendAuthMessage) {
            $sendAuthMessage($message);
        });

        $client->command('start', function (Message $message) use ($sendAuthMessage, $sendHelpMessage) {
            if (self::isAuthStartMessage($message)) {
                $sendAuthMessage($message);
                return;
            }

            $sendHelpMessage($message);
        });

        $client->command('help', function (Message $message) use ($sendHelpMessage) {
            $sendHelpMessage($message);
        });

        $client->command('settings', function (Message $message) use ($sendSettingsMessage) {
            $sendSettingsMessage($message);
        });
    }

    protected static function isAuthStartMessage(Message $message)
    {
        return (bool) preg_match('/^\/start(?:@\S+)?\s+smodders_tgcore__authenticate$/', trim((string) $message->getText(), " \n\r\t\v\0"));
    }

    protected static function isPrivateMessage(Message $message)
    {
        return $message->getChat() && $message->getChat()->getType() === 'private';
    }

    protected static function sendBotMessage(Client $client, $chatId, $text, array $keyboard)
    {
        try {
            $client->call('sendMessage', [
                'chat_id' => $chatId,
                'parse_mode' => 'HTML',
                'disable_web_page_preview' => true,
                'reply_markup' => json_encode([
                    'inline_keyboard' => $keyboard,
                ]),
                'text' => $text,
            ]);
        } catch (\Exception $e) {
            if (strpos($e->getMessage(), 'bot was blocked by user') !== false) {
                return;
            }

            \XF::logException($e);
        }
    }

    protected static function getLoginKeyboard($options)
    {
        return [
            [
                [
                    'text' => \XF::phraseDeferred('button.login'),
                    'login_url' => [
                        'url' => $options->boardUrl . '/connected_account.php',
                        'request_write_access' => true,
                    ],
                ],
            ],
        ];
    }

    protected static function getHelpKeyboard($options)
    {
        return array_merge(self::getLoginKeyboard($options), self::getSettingsKeyboard($options));
    }

    protected static function getSettingsKeyboard($options)
    {
        return [
            [
                [
                    'text' => \XF::phraseDeferred('account_preferences'),
                    'url' => $options->boardUrl . '/account/preferences',
                ],
            ],
        ];
    }

    protected static function registerTwoFactorCallbacks(Client $client)
    {
        $client->callbackQuery(function (CallbackQuery $query) use ($client) {
            $data = explode(':', (string) $query->getData(), 4);
            if ($data[0] !== 'stfa') {
                return;
            }

            $telegram = \XF::app()->container('smodders.telegram');
            $telegram->asTelegramVisitorById($query->getFrom()->getId(), function ($telegramUser = null) use ($query, $client, $data) {
                if (!$telegramUser) {
                    self::answerCallbackQuery($client, $query, \XF::phrase('smtgtfa.callback_invalid'), true);
                    return;
                }

                if (count($data) !== 4 || !in_array($data[1], ['Y', 'N'], true) || $data[2] === '' || $data[3] === '') {
                    self::answerCallbackQuery($client, $query, \XF::phrase('smtgtfa.callback_invalid'), true);
                    return;
                }

                $ipBinary = base64_decode($data[3], true);
                if ($ipBinary === false) {
                    self::answerCallbackQuery($client, $query, \XF::phrase('smtgtfa.callback_invalid'), true);
                    return;
                }

                $result = ($data[1] === 'Y');
                $ip = Ip::convertIpBinaryToString($ipBinary);
                $message = $query->getMessage();
                if (!$message) {
                    self::answerCallbackQuery($client, $query, \XF::phrase('smtgtfa.callback_invalid'), true);
                    return;
                }

                $config = [
                    'user_id' => $query->getFrom()->getId(),
                    'message_id' => $message->getMessageId(),
                ];

                $service = \XF::app()->service('VersoBit\Telegram:OneClick');
                try {
                    $service->updateMessage('listener', $config, \XF::visitor(), \XF::app()->request())
                        ->setSessionById($ip, $data[2])
                        ->setTwoFactorResult($result)
                        ->saveSession();
                    self::answerCallbackQuery(
                        $client,
                        $query,
                        $result ? \XF::phrase('smtgtfa.callback_approved') : \XF::phrase('smtgtfa.callback_denied')
                    );
                } catch (\Exception $e) {
                    \XF::logException($e);
                    self::answerCallbackQuery($client, $query, \XF::phrase('smtgtfa.callback_invalid'), true);
                }
            });
        });
    }

    protected static function answerCallbackQuery(Client $client, CallbackQuery $query, $text = null, $showAlert = false)
    {
        try {
            $client->answerCallbackQuery($query->getId(), $text ? (string) $text : null, (bool) $showAlert);
        } catch (\Exception $e) {
            \XF::logException($e);
        }
    }
}