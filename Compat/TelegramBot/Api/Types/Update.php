<?php

namespace TelegramBot\Api\Types;

use TelegramBot\Api\BaseType;

class Update extends BaseType
{
    public function getUpdateId()
    {
        return $this->getValue('update_id');
    }

    public function getMessage()
    {
        return $this->getObject('message', Message::class);
    }

    public function getEditedMessage()
    {
        return $this->getObject('edited_message', Message::class);
    }

    public function getChannelPost()
    {
        return $this->getObject('channel_post', Message::class);
    }

    public function getEditedChannelPost()
    {
        return $this->getObject('edited_channel_post', Message::class);
    }

    public function getCallbackQuery()
    {
        return $this->getObject('callback_query', CallbackQuery::class);
    }

    public function getInlineQuery()
    {
        return $this->getValue('inline_query');
    }

    public function getChosenInlineResult()
    {
        return $this->getValue('chosen_inline_result');
    }

    public function getShippingQuery()
    {
        return $this->getValue('shipping_query');
    }

    public function getPreCheckoutQuery()
    {
        return $this->getValue('pre_checkout_query');
    }
}
