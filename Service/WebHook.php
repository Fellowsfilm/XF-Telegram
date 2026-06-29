<?php

/**
 * This file is a part of [Telegram] Core.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Service;


use XF\PrintableException;
use XF\Service\AbstractService;
use XF\Util\Hash;

class WebHook extends AbstractService
{
    const ALLOWED_UPDATES = ['message', 'callback_query'];
    const DEFAULT_MAX_CONNECTIONS = 40;
    const MIN_MAX_CONNECTIONS = 1;
    const MAX_MAX_CONNECTIONS = 100;

    public static function update($setup)
    {
        try {
            if (!$setup)
            {
                self::telegram()->api()->call('deleteWebhook', [
                    'drop_pending_updates' => self::dropPendingUpdates(),
                ]);
                return true;
            }

            self::telegram()->api()->call('setWebhook', [
                'url' => self::getWebhookUrl(),
                'allowed_updates' => json_encode(self::allowedUpdates()),
                'drop_pending_updates' => self::dropPendingUpdates(),
                'max_connections' => self::getMaxConnections(),
                'secret_token' => self::getSecretToken(),
            ]);
        } catch (\Exception $e) {
            \XF::logException($e); // :thinking:
            return false;
        }

        return true;
    }

    protected static function getWebhookUrl()
    {
        $app = \XF::app();
        $options = $app->options();

        $link = \XF::app()->router('public')->buildLink('canonical:auth-providers/telegram/handle-webhook', null, [
            'token' => Hash::hashText($app->get('smodders.telegram')->get('bot.token'))
        ]);

        $webProxy = $options['smodders_tgcore__webHookProxy'];
        if (!empty($webProxy))
        {
            $link = str_replace('{webHook}', urlencode($link), $webProxy);
        }

        return self::assertWebHookIsHttps($link);
    }

    public static function getSecretToken()
    {
        return Hash::hashText(self::telegram()->get('bot.token'));
    }

    public static function allowedUpdates()
    {
        return self::ALLOWED_UPDATES;
    }

    protected static function dropPendingUpdates()
    {
        return (bool) \XF::options()->smodders_tgcore__dropPendingUpdates;
    }

    protected static function getMaxConnections()
    {
        $maxConnections = (int) \XF::options()->smodders_tgcore__webhookMaxConnections;
        if (!$maxConnections)
        {
            $maxConnections = self::DEFAULT_MAX_CONNECTIONS;
        }

        return max(self::MIN_MAX_CONNECTIONS, min(self::MAX_MAX_CONNECTIONS, $maxConnections));
    }

    /**
     * Triggers internal link checking.
     * Checking is just verifies URL protocol.
     *
     * @param string $link
     * @return string
     * @throws PrintableException
     */
    protected static function assertWebHookIsHttps($link)
    {
        if (strncmp($link, 'https', 5) != 0)
        {
            throw new PrintableException(\XF::phrase("smodders_tgcore.invalid_webhook_url"));
        }

        return $link;
    }

    /**
     * @return \VersoBit\Telegram\SubContainer\Telegram
     */
    protected static function telegram()
    {
        return \XF::app()->get('smodders.telegram');
    }
}
