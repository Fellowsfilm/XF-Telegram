<?php

/**
 * This file is a part of [Telegram] Core.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Admin\Controller;


use TelegramBot\Api\BotApi;
use TelegramBot\Api\Exception;
use XF\Mvc\Reply\AbstractReply;
use XF\PrintableException;

class Telegram extends \XF\Admin\Controller\AbstractController
{
    public function actionTelegramVerifyConnection()
    {
        return $this->actionVerifyConnection();
    }

    /**
     * @return \XF\Mvc\Reply\Message
     */
    public function actionVerifyConnection()
    {
        if ($this->isConnectionExists($error))
        {
            return $this->message(\XF::phrase('action_completed_successfully'));
        }

        return $this->message(\XF::phrase('smodders_tgcore.failure_connection', ['message' => $error]));
    }

    public function actionTelegramGetWebhookInfo()
    {
        return $this->actionGetWebhookInfo();
    }

    public function actionGetWebhookInfo()
    {
        $this->assertTokenExists();
        $apiResult = $this->assertSuccessRun(function (BotApi $api)
        {
            return $api->call('getWebhookInfo');
        }, null, true);

        // If connection failed - we got an AbstractReply body.
        if ($apiResult instanceof AbstractReply)
        {
            return $apiResult;
        }

        return $this->view('VersoBit\Telegram:Misc\ViewWebhookInfo', 'smodders_tgcore__webhook_info', ['info' => $apiResult]);
    }

    public function actionTelegramUpdateWebhookDetails()
    {
        return $this->actionUpdateWebhookDetails();
    }

    public function actionUpdateWebhookDetails()
    {
        $this->assertTokenExists();
        $success = $this->service('VersoBit\Telegram:WebHook')
            ->update($this->options()->smodders_tgcore__updateMode == 'webhook');

        if (!$success)
        {
            throw $this->exception($this->message(\XF::phrase('smodders_tgcore.webhook_update_failed')));
        }

        return $this->message(\XF::phrase('action_completed_successfully'));
    }

    public function actionTelegramSyncBotDetails()
    {
        return $this->actionSyncBotDetails();
    }

    public function actionSyncBotDetails()
    {
        $this->assertTokenExists();

        try {
            $this->service('VersoBit\Telegram:BotSetup')->sync();
        }
        catch (Exception $e)
        {
            throw $this->exception($this->message(\XF::phrase('smodders_tgcore.failure_connection', ['message' => $e->getMessage()])));
        }

        return $this->message(\XF::phrase('action_completed_successfully'));
    }

    /**
     * @param null|string $message
     * @param null|int $code
     * @return bool
     */
    protected function isConnectionExists(&$message = null, &$code = null)
    {
        try
        {
            $this->telegram()->api('1:TEST')->getMe();
            return true;
        }
        catch (Exception $e)
        {
            if ($this->isConnectionExistsByException($e))
            {
                return true;
            }

            $code = $e->getCode();
            $message = $e->getMessage();
            return false;
        }
    }

    /**
     * @param Exception $exception
     * @param null|string $message
     * @param null|int $code
     * @return bool
     */
    protected function isConnectionExistsByException(Exception $exception, &$message = null, &$code = null)
    {
        $code = $exception->getCode();
        $message = $exception->getMessage();

        if (in_array($code, [0, 401, 404], true)
            || in_array($message, ['Unauthorized', 'Not Found'], true)
        )
        {
            return true;
        }

        return false;
    }


    /**
     * @param \Closure $call
     * @param null|string $token
     * @param bool $onlyPrintable
     * @return bool|mixed
     * @throws Exception
     * @throws \XF\Mvc\Reply\Exception
     * @throws PrintableException
     */
    protected function assertSuccessRun(\Closure $call, $token = null, $onlyPrintable = false)
    {
        // Next code can throw exception.
        try {
            $api = $this->telegram()->api($token);

            return $call($api);
        }
        catch (Exception $e)
        {
            if (!$this->isConnectionExistsByException($e, $error))
            {
                throw $this->exception($this->message(\XF::phrase('smodders_tgcore.failure_connection', ['message' => $error])));
            }

            throw $onlyPrintable ? new PrintableException($e->getMessage(), 500) : $e;
        }
    }

    protected function assertTokenExists()
    {
        $token = $this->telegram()->get('bot.token');
        if (empty($token))
        {
            throw $this->exception($this->message(\XF::phrase('smodders_tgcore.no_token')));
        }
    }

    /**
     * @return \VersoBit\Telegram\SubContainer\Telegram
     */
    protected function telegram()
    {
        return $this->app->get('smodders.telegram');
    }
}
