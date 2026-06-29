<?php

namespace TelegramBot\Api;

abstract class BaseType implements TypeInterface
{
    protected static $requiredParams = [];

    protected $data = [];

    public function __construct(array $data = [])
    {
        $this->data = $data;
    }

    public static function validate($data)
    {
        if (!is_array($data)) {
            throw new InvalidArgumentException('Telegram type response must be an array.');
        }

        return true;
    }

    public static function fromResponse($data)
    {
        if ($data === true) {
            return true;
        }

        static::validate($data);

        return new static($data);
    }

    public function toJson($inner = false)
    {
        $data = self::normalizeForJson($this->data);

        return $inner === false
            ? json_encode($data, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            : $data;
    }

    public function toArray()
    {
        return self::normalizeForJson($this->data);
    }

    public function __call($name, array $arguments)
    {
        if (str_starts_with($name, 'get')) {
            return $this->getValue(self::camelToSnake(substr($name, 3)));
        }

        if (str_starts_with($name, 'set')) {
            $this->data[self::camelToSnake(substr($name, 3))] = $arguments[0] ?? null;
            return $this;
        }

        throw new BadMethodCallException("Method {$name} not exists");
    }

    protected function getValue($key, $default = null)
    {
        return array_key_exists($key, $this->data) ? $this->data[$key] : $default;
    }

    protected function getObject($key, $class)
    {
        $value = $this->getValue($key);
        if ($value === null || $value instanceof $class) {
            return $value;
        }

        return $class::fromResponse($value);
    }

    protected static function camelToSnake($value)
    {
        $snake = preg_replace('/(?<!^)[A-Z]/', '_$0', (string) $value);

        return strtolower($snake);
    }

    protected static function normalizeForJson($value)
    {
        if ($value instanceof self) {
            return $value->toJson(true);
        }

        if (is_array($value)) {
            $normalized = [];
            foreach ($value as $key => $item) {
                $normalized[$key] = self::normalizeForJson($item);
            }

            return $normalized;
        }

        return $value;
    }
}
