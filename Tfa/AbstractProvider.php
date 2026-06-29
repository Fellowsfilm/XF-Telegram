<?php

/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Tfa;


use XF\Entity\User;
use XF\Http\Request;
use XF\Mvc\Reply\Error;
use XF\Mvc\Reply\Exception;

abstract class AbstractProvider extends \XF\Tfa\AbstractProvider
{
    /**
     * @var \VersoBit\Telegram\Service\AbstractTfaService
     */
    protected $service;

    /**
     * @var \VersoBit\Telegram\SubContainer\Telegram
     */
    protected $telegramContainer;

    public function __construct($providerId)
    {
        $this->telegramContainer = \XF::app()->container('smodders.telegram');
        $this->service = \XF::service('VersoBit\Telegram:' . $this->getTfaType());

        parent::__construct($providerId);
    }

    public function generateInitialData(User $user, array $config = [])
    {
        return [];
    }

    /**
     * @param $context
     * @param User $user
     * @param array $config
     * @param Request $request
     * @return array
     * @throws Exception
     * @throws \Exception
     */
    public function trigger($context, User $user, array &$config, Request $request)
    {
        $this->telegramContainer->asVisitor($user, function() use ($context, $user, &$config, $request)
        {
            $config = [
                'user_id'   => $this->assertTelegramUserId($user),
                'time'      => \XF::$time,
            ];
            $this->service->updateMessage($context, $config, $user, $request);
        });

        return [];
    }

    /**
     * @param $context
     * @param User $user
     * @param array $config
     * @param array $triggerData
     * @return string
     * @throws Exception
     * @throws \Exception
     */
    public function render($context, User $user, array $config, array $triggerData)
    {
        return $this->telegramContainer->asVisitor($user, function() use ($context, $user, $config)
        {
            $telegramUser = $this->assertTelegramUser($user);

            return $this->service->renderUserTemplate($context, $user, $telegramUser);
        });
    }

    /**
     * @param $context
     * @param User $user
     * @param array $config
     * @param Request $request
     * @return mixed
     * @throws Exception
     * @throws \Exception
     */
    public function verify($context, User $user, array &$config, \XF\Http\Request $request)
    {
        return $this->telegramContainer->asVisitor($user, function() use($context, $user, &$config, $request)
        {
            $telegramUser = $this->assertTelegramUser($user);

            return $this->service->verify($context, $user, $config, $request, $telegramUser);
        });
    }

    /**
     * @param User $user
     * @return integer
     * @throws Exception
     */
    protected function assertTelegramUserId(User $user)
    {
        $connectedAccounts = $user->Profile->connected_accounts;
        if (!array_key_exists('smodders_telegram', $connectedAccounts))
        {
            throw new Exception(
                new Error(
                    [\XF::phrase('smodders_tgtwofactor.you_dont_have_account')],
                    403
                )
            );
        }

        return $connectedAccounts['smodders_telegram'];
    }

    /**
     * @param User $user
     * @return \VersoBit\Telegram\Entity\User|null
     * @throws Exception
     */
    protected function assertTelegramUser(User $user)
    {
        $userId = $this->assertTelegramUserId($user);
        return \XF::em()->find('VersoBit\Telegram:User', $userId);
    }

    /**
     * @return string
     */
    protected function getTfaType()
    {
        $className = get_called_class();
        $classParts = explode('\\', $className);

        return $classParts[count($classParts) - 1];
    }
}