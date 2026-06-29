<?php

namespace TelegramBot\Api\Types;

use TelegramBot\Api\BaseType;

class Message extends BaseType
{
    public function getMessageId()
    {
        return $this->getValue('message_id');
    }

    public function getFrom()
    {
        return $this->getObject('from', User::class);
    }

    public function getDate()
    {
        return $this->getValue('date');
    }

    public function getChat()
    {
        return $this->getObject('chat', Chat::class);
    }

    public function getText()
    {
        return $this->getValue('text');
    }

    public function getReplyToMessage()
    {
        return $this->getObject('reply_to_message', self::class);
    }
}
