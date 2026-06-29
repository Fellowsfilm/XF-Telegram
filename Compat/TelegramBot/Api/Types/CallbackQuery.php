<?php

namespace TelegramBot\Api\Types;

use TelegramBot\Api\BaseType;

class CallbackQuery extends BaseType
{
    public function getId()
    {
        return $this->getValue('id');
    }

    public function getFrom()
    {
        return $this->getObject('from', User::class);
    }

    public function getMessage()
    {
        return $this->getObject('message', Message::class);
    }

    public function getInlineMessageId()
    {
        return $this->getValue('inline_message_id');
    }

    public function getChatInstance()
    {
        return $this->getValue('chat_instance');
    }

    public function getData()
    {
        return $this->getValue('data');
    }
}
