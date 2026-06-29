<?php

namespace TelegramBot\Api;

use CurlHandle;
use CurlShareHandle;
use Phptg\BotApi\Curl\Curl;
use Phptg\BotApi\Curl\CurlInterface;

class ProxyCurl implements CurlInterface
{
    protected $proxy;
    protected $options;
    protected $inner;

    public function __construct($proxy = null, array $options = [], ?CurlInterface $inner = null)
    {
        $this->proxy = $proxy;
        $this->options = $options;
        $this->inner = $inner ?: new Curl();
    }

    public function exec(CurlHandle $handle): ?string
    {
        return $this->inner->exec($handle);
    }

    public function getinfo(CurlHandle $handle, ?int $option = null): mixed
    {
        return $this->inner->getinfo($handle, $option);
    }

    public function init(): CurlHandle
    {
        return $this->inner->init();
    }

    public function setopt_array(CurlHandle $handle, array $options): void
    {
        if ($this->proxy) {
            $options[CURLOPT_PROXY] = $this->proxy;
        }

        foreach ($this->options as $option => $value) {
            $options[$option] = $value;
        }

        $this->inner->setopt_array($handle, $options);
    }

    public function share_setopt(CurlShareHandle $handle, int $option, mixed $value): void
    {
        $this->inner->share_setopt($handle, $option, $value);
    }
}
