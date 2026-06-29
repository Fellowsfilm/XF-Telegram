<?php

namespace TelegramBot\Api\Types;

use TelegramBot\Api\BaseType;

class User extends BaseType
{
    public function getId()
    {
        return $this->getValue('id');
    }

    public function getIsBot()
    {
        return $this->getValue('is_bot');
    }

    public function getFirstName()
    {
        return $this->getValue('first_name');
    }

    public function getLastName()
    {
        return $this->getValue('last_name');
    }

    public function getUsername()
    {
        return $this->getValue('username');
    }
}
