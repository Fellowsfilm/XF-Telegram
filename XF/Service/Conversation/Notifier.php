<?php

/**
 * This file is a part of [Telegram] Notifications.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\XF\Service\Conversation;


use XF\Entity\User;

class Notifier extends XFCP_Notifier
{
    protected function _sendNotifications($actionType, array $notifyUsers, ?\XF\Entity\ConversationMessage $message = null, ?User $sender = null)
    {
        $usersNotified = parent::_sendNotifications($actionType, $notifyUsers, $message, $sender);
        if (!$sender && $message)
        {
            $sender = $message->User;
        }

        /** @var \VersoBit\Telegram\XF\Entity\User $user */
        foreach ($notifyUsers AS $user)
        {
            if (!$this->_canUserReceiveTelegramNotification($user, $sender))
            {
                continue;
            }

            /** @var \VersoBit\Telegram\Service\Conversation\Telegram $service */
            $service = $this->service('VersoBit\Telegram:Conversation\Telegram',
                $user, $message, $actionType, $sender);
            if ($service->sendNotification())
            {
                $usersNotified[$user->user_id] = $user;
            }
        }

        return $usersNotified;
    }

    protected function _canUserReceiveTelegramNotification(User $user, ?User $sender = null)
    {
        return (
            $user->canReceiveTelegramNotifications()
            && $user->Option->smodders_tgnotifications_on_conversation
            && $this->_canUserReceiveNotification($user, $sender)
        );
    }
}
