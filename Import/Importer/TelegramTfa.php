<?php

/**
 * This file is a part of [Telegram] Two Factor Authentication.
 * All rights reserved.
 *
 * Developed by SourceModders.
 */

namespace VersoBit\Telegram\Import\Importer;


use XF\Import\Importer\AbstractImporter;
use XF\Import\StepState;

class TelegramTfa extends AbstractImporter
{
    /**
     * @return array
     */
    public static function getListInfo()
    {
        return [
            'target'    => '[Telegram] Two Factor Authentication 2.x',
            'source'    => '[Telegram] Two Factor 1.x',
            'beta'      => true,
        ];
    }

    protected function getBaseConfigDefault()
    {
        return [];
    }

    public function renderBaseConfigOptions(array $vars)
    {
    }

    public function validateBaseConfig(array &$baseConfig, array &$errors)
    {
        return true;
    }

    protected function getStepConfigDefault()
    {
        return [];
    }

    public function renderStepConfigOptions(array $vars)
    {
        return '';
    }

    public function validateStepConfig(array $steps, array &$stepConfig, array &$errors)
    {
        return true;
    }

    public function canRetainIds()
    {
        return false;
    }

    public function resetDataForRetainIds()
    {
    }

    public function getSteps()
    {
        return [
            'telegramTwoFactors' => [
                'title' => \XF::phrase('smtgtfa.connected_tfa_providers')
            ],
        ];
    }

    protected function doInitializeSource()
    {
    }

    public function getFinalizeJobs(array $stepsRun)
    {
        return [];
    }

    protected function migrateProvider($from, $to)
    {
        $db = \XF::db();
        $queryParams = [
            $to,    // new provider_id
            '',     // new provider_data
            $from   // old provider_id
        ];

        return $db->query('
            UPDATE
                xf_user_tfa
            SET
                provider_id = ?,
                provider_data = ?
            WHERE
                provider_id = ?
        ', $queryParams)->rowsAffected();
    }

    // ############### STEPS FOR IMPORTING DATA FROM OLD ADD-ON ###############
    public function stepTelegramTwoFactors(StepState $state)
    {
        $buttonMembers = $this->migrateProvider('telegram_buttons', 'smtgtfa_click');
        $codeMembers = $this->migrateProvider('telegram_code', 'smtgtfa_code');
        $state->imported = $buttonMembers + $codeMembers;

        return $state->complete();
    }
}