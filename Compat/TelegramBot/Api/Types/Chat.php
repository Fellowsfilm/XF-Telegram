<?php

namespace TelegramBot\Api\Types;

use TelegramBot\Api\BaseType;

class Chat extends BaseType
{
    public function getId()
    {
        return $this->getValue('id');
    }

    public function getType()
    {
        return $this->getValue('type');
    }

    public function getTitle()
    {
        return $this->getValue('title');
    }

    public function getUsername()
    {
        return $this->getValue('username');
    }

    public function getFirstName()
    {
        return $this->getValue('first_name');
    }

    public function getLastName()
    {
        return $this->getValue('last_name');
    }
}
