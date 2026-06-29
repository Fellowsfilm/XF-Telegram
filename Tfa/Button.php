<?php

/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Tfa;


use XF\Entity\User;

class Button extends AbstractProvider
{
    public function verify($context, User $user, array &$config, \XF\Http\Request $request)
    {
        $this->bypassFailedAttemptLog = true;

        try
        {
            return parent::verify($context, $user, $config, $request);
        }
        catch (\XF\PrintableException $e)
        {
            $this->bypassFailedAttemptLog = false;
            throw $e;
        }
    }

    /**
     * @return string
     */
    protected function getTfaType()
    {
        return 'OneClick';
    }
}