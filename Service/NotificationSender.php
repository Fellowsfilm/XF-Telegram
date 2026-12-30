<?php

/**
 * This file is a part of [Telegram] Notifications.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Service;

use XF\Entity\User;
use XF\Service\AbstractService;

class NotificationSender extends AbstractService
{
    const MAX_MESSAGE_LENGTH = 4096;

    public function send(User $receiver, $text, $parseMode = 'HTML', $disablePreview = true, $replyMarkup = null)
    {
        $chatId = $this->getTelegramChatId($receiver);
        if (!$chatId)
        {
            return false;
        }

        list($text, $parseMode) = $this->prepareMessage($text, $parseMode);

        try
        {
            $this->app->get('smodders.telegram')->api()->sendMessage(
                $chatId,
                $text,
                $parseMode,
                $disablePreview,
                null,
                $replyMarkup
            );

            return true;
        }
        catch (\Exception $e)
        {
            if ($this->isPermanentFailure($e))
            {
                $this->disableTelegramNotifications($receiver);
                return false;
            }

            \XF::logException($e);
            return false;
        }
    }

    protected function getTelegramChatId(User $receiver)
    {
        $connectedAccounts = $receiver->Profile->connected_accounts;

        return array_key_exists('smodders_telegram', $connectedAccounts)
            ? $connectedAccounts['smodders_telegram']
            : null;
    }

    protected function disableTelegramNotifications(User $receiver)
    {
        $optOutActions = $this->app->repository('XF:UserAlert')->getAlertOptOutActions();

        $receiver->Option->smodders_tgnotifications_optout = array_keys($optOutActions);
        $receiver->Option->smodders_tgnotifications_on_conversation = false;
        $receiver->Option->save();
    }

    protected function isPermanentFailure(\Exception $e)
    {
        $message = strtolower($e->getMessage());
        $permanentPhrases = [
            'bot was blocked by user',
            'bot was blocked by the user',
            'chat not found',
            'user is deactivated',
            'bot can\'t initiate conversation',
        ];

        foreach ($permanentPhrases AS $phrase)
        {
            if (strpos($message, $phrase) !== false)
            {
                return true;
            }
        }

        return in_array((int) $e->getCode(), [400, 403], true)
            && strpos($message, 'forbidden') !== false;
    }

    protected function prepareMessage($text, $parseMode)
    {
        if ($this->strlen($text) <= self::MAX_MESSAGE_LENGTH)
        {
            return [$text, $parseMode];
        }

        if ($parseMode)
        {
            $text = html_entity_decode(strip_tags($text), ENT_QUOTES, 'UTF-8');
            $parseMode = null;
        }

        if ($this->strlen($text) > self::MAX_MESSAGE_LENGTH)
        {
            $text = rtrim($this->substr($text, 0, self::MAX_MESSAGE_LENGTH - 3), " \n\r\t\v\0") . '...';
        }

        return [$text, $parseMode];
    }

    protected function strlen($text)
    {
        return function_exists('mb_strlen') ? mb_strlen($text) : strlen($text);
    }

    protected function substr($text, $offset, $length)
    {
        return function_exists('mb_substr') ? mb_substr($text, $offset, $length) : substr($text, $offset, $length);
    }
}
