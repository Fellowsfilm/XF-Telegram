<?php

/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Service;


use TelegramBot\Api\Types\Inline\InlineKeyboardMarkup;
use XF\Entity\User;
use XF\Http\Request;
use XF\PrintableException;
use XF\Util\Ip;

class OneClick extends AbstractTfaService
{
    const SUCCESS = 0;
    const FAILURE = 1;
    const UNKNOWN = 2;

    public function verify($context, User $user, array &$config, \XF\Http\Request $request, \VersoBit\Telegram\Entity\User $telegramUser)
    {
        $status = (\XF::$time - $config['time']) < 900 ? $this->getTwoFactorResult() : self::FAILURE;
        if ($status == self::UNKNOWN)
        {
            return false;
        }

        $config = [];
        $this->session->remove('smtgtfa.result');

        if ($status == self::FAILURE)
        {
            throw new PrintableException(
                'smtgtfa_denied'
            );
        }

        return true;
    }

    /**
     * @return int
     */
    public function getTwoFactorResult()
    {
        $session = $this->session;
        if (($result = $session['smtgtfa.result']) !== null)
        {
            return $result ? self::SUCCESS : self::FAILURE;
        }

        return self::UNKNOWN;
    }

    /**
     * @param $result
     * @return $this
     */
    public function setTwoFactorResult($result)
    {
        $this->session->set('smtgtfa.result', $result);
        return $this;
    }

    protected function beforeMessageSend($context, array &$config, User $user, array &$params, &$action, Request $request)
    {
        if ($action != 'sendMessage')
        {
            return;
        }

        $buttonCallback = function($result) use ($request)
        {
            return implode(':', [
                'stfa',                                                         // our unique identifier for requests by this addon
                ($result ? 'Y' : 'N'),                                          // user selection
                $this->session->getSessionId(),                                 // user session id
                base64_encode(Ip::convertIpStringToBinary($request->getIp())),  // user ip
            ]);
        };

        $params['reply_markup'] = (new InlineKeyboardMarkup(
            [
                [
                    [
                        'text'          => \XF::phrase('accept'),
                        'callback_data' => $buttonCallback(true),
                    ],
                    [
                        'text'          => \XF::phrase('reject'),
                        'callback_data' => $buttonCallback(false),
                    ]
                ]
            ]
        ))->toJSON();
    }
}