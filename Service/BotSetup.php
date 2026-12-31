<?php

/**
 * This file is a part of [Telegram] Core.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Service;

use XF\Service\AbstractService;

class BotSetup extends AbstractService
{
    const COMMANDS = [
        [
            'command' => 'start',
            'description' => 'Show Telegram integration help',
        ],
        [
            'command' => 'auth',
            'description' => 'Log in to the forum',
        ],
        [
            'command' => 'help',
            'description' => 'Show login and notification help',
        ],
        [
            'command' => 'settings',
            'description' => 'Open forum account settings',
        ],
    ];

    public function sync()
    {
        $api = $this->app->get('smodders.telegram')->api();

        $api->call('setMyCommands', [
            'commands' => self::COMMANDS,
        ]);

        $api->call('setChatMenuButton', [
            'menu_button' => [
                'type' => 'commands',
            ],
        ]);

        $api->call('setMyShortDescription', [
            'short_description' => $this->limitText(
                sprintf('Log in and receive forum alerts from %s.', $this->app->options()->boardTitle),
                120
            ),
        ]);

        $api->call('setMyDescription', [
            'description' => $this->limitText(
                sprintf(
                    'Use this bot to log in to %s, approve Telegram two-step verification requests, and receive forum notifications.',
                    $this->app->options()->boardTitle
                ),
                512
            ),
        ]);

        return true;
    }

    protected function limitText($text, $maxLength)
    {
        if ($this->strlen($text) <= $maxLength)
        {
            return $text;
        }

        return rtrim($this->substr($text, 0, max(0, $maxLength - 3)), " \n\r\t\v\0") . '...';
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
