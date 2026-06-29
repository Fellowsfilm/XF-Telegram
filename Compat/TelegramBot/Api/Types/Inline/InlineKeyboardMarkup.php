<?php

namespace TelegramBot\Api\Types\Inline;

use TelegramBot\Api\BaseType;

class InlineKeyboardMarkup extends BaseType
{
    public function __construct($inlineKeyboard)
    {
        parent::__construct(
            array_key_exists('inline_keyboard', $inlineKeyboard)
                ? $inlineKeyboard
                : ['inline_keyboard' => $inlineKeyboard]
        );
    }

    public function getInlineKeyboard()
    {
        return $this->getValue('inline_keyboard');
    }

    public function setInlineKeyboard($inlineKeyboard)
    {
        $this->data['inline_keyboard'] = $inlineKeyboard;
    }
}
