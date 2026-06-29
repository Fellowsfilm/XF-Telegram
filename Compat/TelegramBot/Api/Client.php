<?php

namespace TelegramBot\Api;

use Closure;
use ReflectionFunction;
use TelegramBot\Api\Types\Update;

class Client
{
    const REGEXP = '/^(?:@\w+\s)?\/([^\s@]+)(@\S+)?\s?(.*)$/';

    protected $api;
    protected $events = [];

    public function __construct($token, $trackerToken = null)
    {
        $this->api = new BotApi($token);
    }

    public function command($name, Closure $action)
    {
        return $this->on(self::getCommandEvent($action), self::getCommandChecker($name));
    }

    public function callbackQuery(Closure $action)
    {
        return $this->on(self::getFieldEvent('getCallbackQuery', $action), self::getFieldChecker('getCallbackQuery'));
    }

    public function editedMessage(Closure $action)
    {
        return $this->on(self::getFieldEvent('getEditedMessage', $action), self::getFieldChecker('getEditedMessage'));
    }

    public function channelPost(Closure $action)
    {
        return $this->on(self::getFieldEvent('getChannelPost', $action), self::getFieldChecker('getChannelPost'));
    }

    public function editedChannelPost(Closure $action)
    {
        return $this->on(self::getFieldEvent('getEditedChannelPost', $action), self::getFieldChecker('getEditedChannelPost'));
    }

    public function inlineQuery(Closure $action)
    {
        return $this->on(self::getFieldEvent('getInlineQuery', $action), self::getFieldChecker('getInlineQuery'));
    }

    public function chosenInlineResult(Closure $action)
    {
        return $this->on(self::getFieldEvent('getChosenInlineResult', $action), self::getFieldChecker('getChosenInlineResult'));
    }

    public function shippingQuery(Closure $action)
    {
        return $this->on(self::getFieldEvent('getShippingQuery', $action), self::getFieldChecker('getShippingQuery'));
    }

    public function preCheckoutQuery(Closure $action)
    {
        return $this->on(self::getFieldEvent('getPreCheckoutQuery', $action), self::getFieldChecker('getPreCheckoutQuery'));
    }

    public function on(Closure $event, ?Closure $checker = null)
    {
        $this->events[] = [$event, $checker];

        return $this;
    }

    public function handle(array $updates)
    {
        foreach ($updates as $update) {
            if (!$update instanceof Update) {
                $update = Update::fromResponse($update);
            }

            foreach ($this->events as [$event, $checker]) {
                if ($checker === null || $checker($update) === true) {
                    if ($event($update) === false) {
                        break;
                    }
                }
            }
        }
    }

    public function run()
    {
        if ($data = BotApi::jsonValidate($this->getRawBody(), true)) {
            $this->handle([Update::fromResponse($data)]);
        }
    }

    public function getRawBody()
    {
        return file_get_contents('php://input');
    }

    public function __call($name, array $arguments)
    {
        if (method_exists($this, $name)) {
            return call_user_func_array([$this, $name], $arguments);
        }

        if (method_exists($this->api, $name)) {
            return call_user_func_array([$this->api, $name], $arguments);
        }

        throw new BadMethodCallException("Method {$name} not exists");
    }

    protected static function getCommandEvent(Closure $action)
    {
        return function (Update $update) use ($action) {
            $message = $update->getMessage();
            if (!$message) {
                return true;
            }

            preg_match(self::REGEXP, (string) $message->getText(), $matches);

            $parameters = [];
            if (isset($matches[3]) && $matches[3] !== '') {
                $parameters = str_getcsv($matches[3], chr(32), '"', '\\');
            }
            array_unshift($parameters, $message);

            $reflection = new ReflectionFunction($action);
            if (count($parameters) >= $reflection->getNumberOfRequiredParameters()) {
                $reflection->invokeArgs($parameters);
            }

            return false;
        };
    }

    protected static function getCommandChecker($name)
    {
        return function (Update $update) use ($name) {
            $message = $update->getMessage();
            if ($message === null || !strlen((string) $message->getText())) {
                return false;
            }

            preg_match(self::REGEXP, (string) $message->getText(), $matches);

            return !empty($matches) && $matches[1] === $name;
        };
    }

    protected static function getFieldEvent($getter, Closure $action)
    {
        return function (Update $update) use ($getter, $action) {
            $value = $update->{$getter}();
            if (!$value) {
                return true;
            }

            $reflection = new ReflectionFunction($action);
            $reflection->invokeArgs([$value]);

            return false;
        };
    }

    protected static function getFieldChecker($getter)
    {
        return function (Update $update) use ($getter) {
            return $update->{$getter}() !== null;
        };
    }
}
