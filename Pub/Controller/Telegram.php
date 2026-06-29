<?php

/**
 * This file is a part of [Telegram] Core.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Pub\Controller;

use XF\Mvc\ParameterBag;
use XF\Pub\Controller\AbstractController;
use XF\Util\Hash;

class Telegram extends AbstractController
{
    public function checkCsrfIfNeeded($action, ParameterBag $params)
    {
        if (in_array(strtolower($action), ['handlewebhook', 'telegramhandlewebhook'], true))
        {
            return;
        }

        return parent::checkCsrfIfNeeded($action, $params);
    }

    public function actionTelegramHandleWebhook(ParameterBag $params)
    {
        return $this->actionHandleWebhook($params);
    }

    public function actionHandleWebhook(ParameterBag $params)
    {
        $this->assertPostOnly();
        $this->assertWebHookToken($this->request->get('token'));

        try {
            $this->getTelegramContainer()
                ->client()->run();
        } catch (\Exception $e) {
            \XF::logException($e);
            return $this->error($e->getMessage(), 500);
        }

        return $this->message('Ok');
    }

    protected function assertWebHookToken($token)
    {
        $expectedToken = Hash::hashText($this->getTelegramContainer()->get('bot.token'));
        $headerToken = $_SERVER['HTTP_X_TELEGRAM_BOT_API_SECRET_TOKEN'] ?? '';

        if ($headerToken && hash_equals($expectedToken, $headerToken))
        {
            return;
        }

        if ($token && hash_equals($expectedToken, (string) $token))
        {
            return;
        }

        throw $this->exception($this->noPermission());
    }

    /**
     * @return \VersoBit\Telegram\SubContainer\Telegram
     */
    protected function getTelegramContainer()
    {
        return $this->app['smodders.telegram'];
    }
}
