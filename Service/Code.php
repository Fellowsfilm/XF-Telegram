<?php

/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Service;


use XF\Entity\User;
use XF\Http\Request;

class Code extends AbstractTfaService
{
    public function verify($context, User $user, array &$config, Request $request, \VersoBit\Telegram\Entity\User $telegramUser)
    {
        $result = ((\XF::$time - $config['time']) < 900 && $config['code'] === $request->filter('code', 'str'));
        if ($result)
        {
            $config = [];
        }

        return $result;
    }

    public function beforeMessageUpdate(array &$config)
    {
        if (array_key_exists('code', $config))
        {
            return;
        }

        $config['code'] = \XF::generateRandomString(10, false);
    }

    protected function getMessageViewParams($context, array $config, User $user)
    {
        $viewParams = [
            'code'  => $config['code'],
        ];

        return parent::getMessageViewParams($context, $config, $user) + $viewParams;
    }
}