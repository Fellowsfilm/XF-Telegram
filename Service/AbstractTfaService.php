<?php

/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Service;


use TelegramBot\Api\Client;
use TelegramBot\Api\Types\Message;
use XF\Entity\User;
use XF\Http\Request;
use XF\Service\AbstractService;

abstract class AbstractTfaService extends AbstractService
{
    /** @var \XF\Session\Session */
    protected $session;

    /**
     * OneClick constructor.
     * @param \XF\App $app
     * @param \TelegramBot\Api\Client $client
     */
    public function __construct(\XF\App $app)
    {
        parent::__construct($app);
        $this->session = $app['session.public'];
    }

    /**
     * @param $sessionId
     * @return $this
     * @throws \Exception
     */
    public function setSessionById($ip, $sessionId)
    {
        $className = \XF::extendClass('XF\Session\Session');

        $this->session = new $className($this->app['session.public.storage']);
        $this->session->start($ip, $sessionId);

        return $this;
    }

    /**
     * Verifies the authentication try.
     *
     * @param $context
     * @param User $user
     * @param array $config
     * @param \XF\Http\Request $request
     * @param \VersoBit\Telegram\Entity\User $telegramUser
     */
    public function verify($context, User $user, array &$config, \XF\Http\Request $request, \VersoBit\Telegram\Entity\User $telegramUser)
    {
        throw new \RuntimeException('This method should be implemented manually in service');
    }

    /**
     * @return $this
     */
    public function saveSession()
    {
        $this->session->save();
        return $this;
    }

    /**
     * Called when message should be updated.
     *
     * @param $context
     * @param array $config
     * @param User $user
     */
    public function updateMessage($context, array &$config, User $user, Request $request)
    {
        $this->beforeMessageUpdate($config);

        $messageText = $this->renderMessage($context, $config, $user);
        $this->sendMessage($context, $config, $user, $messageText, $request);

        $this->afterMessageUpdate($config);

        return $this;
    }

    protected function sendMessage($context, array &$config, User $user, $messageText, $request)
    {
        $messageId = array_key_exists('message_id', $config) ? $config['message_id'] : null;
        $action = $messageId == null ? 'sendMessage' : 'editMessageText';

        $params = [
            'chat_id'                   => $config['user_id'],
            'message_id'                => $messageId,
            'text'                      => $messageText,
            'parse_mode'                => 'HTML',
            'disable_web_page_preview'  => true,
        ];

        $this->beforeMessageSend($context, $config, $user, $params, $action, $request);
        $params = array_filter($params, function($val)
        {
            return !is_null($val);
        });

        $message = $this->apiMessageAction($action, $params);
        $config['message_id'] = $message->getMessageId();
    }

    /**
     * Called before message will be sended/updated.
     *
     * @param $context
     * @param array $config
     * @param User $user
     * @param array $params
     * @param $action
     */
    protected function beforeMessageSend($context, array &$config, User $user, array &$params, &$action, Request $request)
    {
    }

    /**
     * Called before message will be updated.
     *
     * @param array $config
     */
    protected function beforeMessageUpdate(array &$config)
    {
    }

    /**
     * Called after message updated.
     *
     * @param array $config
     */
    protected function afterMessageUpdate(array &$config)
    {
    }

    /**
     * Renders the message text.
     *
     * @param $context
     * @param array $config
     * @param User $user
     * @return string
     */
    protected function renderMessage($context, array $config, User $user)
    {
        $templateName = $this->getMessageTemplateName($context, $config, $user);
        $viewParams = $this->getMessageViewParams($context, $config, $user);

        return $this->app->templater()
            ->renderTemplate($templateName, $viewParams);
    }

    /**
     * Renders the template for user on Pub/Admin controller.
     *
     * @param $context
     * @param User $user
     * @param \VersoBit\Telegram\Entity\User $telegramUser
     * @return string
     */
    public function renderUserTemplate($context, User $user, \VersoBit\Telegram\Entity\User $telegramUser)
    {
        $templateName = $this->getUserTemplateName($context, $user, $telegramUser);
        $viewParams = $this->getUserViewParams($context, $user, $telegramUser);

        return $this->app->templater()
            ->renderTemplate($templateName, $viewParams);
    }

    /**
     * @param $context
     * @param User $user
     * @param \VersoBit\Telegram\Entity\User $telegramUser
     * @return string
     */
    protected function getUserTemplateName($context, User $user, \VersoBit\Telegram\Entity\User $telegramUser)
    {
        return 'public:sm_tgtfa__view_' . strtolower($this->getTfaType());
    }

    protected function getUserViewParams($context, User $user, \VersoBit\Telegram\Entity\User $telegramUser)
    {
        return [
            'context'   => $context,
            'user'      => $user,
        ];
    }

    /**
     * @param $context
     * @param array $config
     * @param User $user
     *
     * @return string
     */
    protected function getMessageTemplateName($context, array $config, User $user)
    {
        return 'public:sm_tgtfa__message_' . strtolower($this->getTfaType());
    }

    /**
     * @param $context
     * @param array $config
     * @param User $user
     *
     * @return array
     */
    protected function getMessageViewParams($context, array $config, User $user)
    {
        return [
            'context'       => $context,
            'user'          => $user,

            'boardUrl'      => $this->app->options()->boardUrl,
            'boardTitle'    => $this->app->options()->boardTitle
        ];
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

    /**
     * @return \TelegramBot\Api\BotApi
     */
    protected function api()
    {
        return $this->app->get('smodders.telegram')
            ->api();
    }

    /**
     * @param $method
     * @param array $params
     * @return bool|Message
     * @throws \TelegramBot\Api\Exception
     * @throws \TelegramBot\Api\HttpException
     * @throws \TelegramBot\Api\InvalidJsonException
     */
    protected function apiMessageAction($method, array $params)
    {
        return Message::fromResponse($this->api()->call($method, $params));
    }
}