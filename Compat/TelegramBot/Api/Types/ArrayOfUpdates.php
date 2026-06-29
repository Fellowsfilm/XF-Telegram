<?php

namespace TelegramBot\Api\Types;

use TelegramBot\Api\BaseType;

class ArrayOfUpdates extends BaseType
{
    public static function fromResponse($data)
    {
        if (!is_array($data)) {
            return [];
        }

        return array_map(static function ($update) {
            return $update instanceof Update ? $update : Update::fromResponse($update);
        }, $data);
    }
}
