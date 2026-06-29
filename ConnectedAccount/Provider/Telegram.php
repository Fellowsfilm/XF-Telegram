<?php

/**
 * This file is a part of [Telegram] Core.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\ConnectedAccount\Provider;

use VersoBit\Telegram\AuthToken\TelegramToken;
use TelegramBot\Api\Client;
use XF\ConnectedAccount\Provider\AbstractProvider;
use XF\ConnectedAccount\Storage\StorageState;
use XF\Entity\ConnectedAccountProvider;
use XF\Http\Request;
use XF\Mvc\Controller;

class Telegram extends AbstractProvider
{
    const AUTH_DATE_TTL = 86400;
    const AUTH_DATE_FUTURE_SKEW = 300;

    public function getOAuthServiceName()
    {
        return 'Telegram';
    }

    public function getDefaultOptions()
    {
        return [
            'name'      => '',
            'token'     => '',
            'method'    => 'direct',
        ];
    }

    public function getProviderDataClass()
    {
        return 'VersoBit\Telegram:ProviderData\\' . $this->getOAuthServiceName();
    }

    public function getOAuthConfig(ConnectedAccountProvider $provider, $redirectUri = null)
    {
        return [
            'name'      => $provider->options['name'],
            'token'     => $provider->options['token'],
            'method'    => $provider->options['method'],
        ];
    }

    public function handleAuthorization(Controller $controller, ConnectedAccountProvider $provider, $returnUrl)
    {
        $app = \XF::app();
        $session = $app['session.public'];
        $session->set('connectedAccountRequest', [
            'provider'  => $this->providerId,
            'returnUrl' => $returnUrl,
            'test'      => $this->testMode,
        ]);
        $session->save();

        /** @var \VersoBit\Telegram\SubContainer\Telegram $telegram */
        $telegram = $app['smodders.telegram'];

        $viewParams = [
            'botName'       => $provider->options['name'],
            'redirectUri'   => $this->getRedirectUri($provider),
        ];

        return $controller->view('VersoBit\Telegram:AuthMethod\OAuth', 'public:smodders_tgcore__auth_page', $viewParams);
    }

    public function requestProviderToken(StorageState $storageState, Request $request, &$error = null, $skipStoredToken = false)
    {
        $data = [];
        foreach (['id', 'first_name', 'last_name', 'username', 'photo_url', 'auth_date', 'hash'] as $key)
        {
            $data[$key] = $request->filter($key, 'string', '');
        }

        if (!$this->isValidHash($data) || !$this->isFreshAuthDate($data['auth_date']))
        {
            $error = \XF::phraseDeferred('smodders_tgcore.invalid_hash');
            return false;
        }

        $em = \XF::em();

        /** @var \VersoBit\Telegram\Entity\User $user */
        $user = $em->find('VersoBit\Telegram:User', $data['id']);
        if (!$user)
        {
            $user = $em->create('VersoBit\Telegram:User');
        }

        $user->bulkSetIgnore($data);
        $user->updated_at = \XF::$time;
        $user->save();

        $token = new TelegramToken($data['id']);
        $storageState->storeToken($token);
        return $token;
    }

    public function verifyConfig(array &$options, &$error = null)
    {
        if (empty($options['token']))
        {
            $options = [];
            return true;
        }

        $app = \XF::app();

        try {
            /** @var \TelegramBot\Api\BotApi $api */
            $api = $app['smodders.telegram']->api($options['token']);
            $bot = $api->getMe();
            $options['name'] = $bot->getUsername();
        } catch (\Exception $e) {
            $message = $e->getMessage();
            if ($message == 'Not Found')
            {
                $message = \XF::phraseDeferred('smodders_tgcore.invalid_token');
            }

            $error = $message;
            return false;
        }

        return true;
    }

    protected function isValidHash(array $data)
    {
        // First, prepare all data for hashing.
        $hashdata = [];
        foreach (array_keys($data) as $key)
        {
            if ($key == 'hash' || empty($data[$key]) || is_null($data[$key]))
            {
                continue;
            }

            $hashdata[] = "{$key}={$data[$key]}";
        }

        sort($hashdata);
        $hashdata = implode("\n", $hashdata);

        // Second, prepare secret key.
        $secretKey = hash('sha256', \XF::app()->get('smodders.telegram')->get('bot.token'), true);

        // Third, verify hash.
        return hash_equals($data['hash'], hash_hmac('sha256', $hashdata, $secretKey));
    }

    protected function isFreshAuthDate($authDate)
    {
        if (!ctype_digit((string) $authDate))
        {
            return false;
        }

        $authTime = (int) $authDate;

        return $authTime >= (\XF::$time - self::AUTH_DATE_TTL)
            && $authTime <= (\XF::$time + self::AUTH_DATE_FUTURE_SKEW);
    }
}
