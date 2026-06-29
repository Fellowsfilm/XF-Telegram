<?php

namespace TelegramBot\Api;

class HttpException extends Exception
{
    protected $parameters = [];

    public function __construct($message = '', $code = 0, ?\Throwable $previous = null, $parameters = [])
    {
        $this->parameters = is_array($parameters) ? $parameters : [];

        parent::__construct((string) $message, (int) $code, $previous);
    }

    public function getParameters()
    {
        return $this->parameters;
    }
}
