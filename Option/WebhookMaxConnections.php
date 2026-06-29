<?php

/**
 * This file is a part of [Telegram] Core.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Option;

use VersoBit\Telegram\Service\WebHook;
use XF\Entity\Option;
use XF\Option\AbstractOption;

class WebhookMaxConnections extends AbstractOption
{
    public static function verifyOption(&$optionValue, Option $option)
    {
        $optionValue = (int) $optionValue;

        if ($option->isInsert())
        {
            return true;
        }

        if ($optionValue < WebHook::MIN_MAX_CONNECTIONS || $optionValue > WebHook::MAX_MAX_CONNECTIONS)
        {
            $option->error(\XF::phrase('smodders_tgcore.webhook_max_connections_error'), $option->option_id);
            return false;
        }

        return true;
    }
}
