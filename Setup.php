<?php

namespace VersoBit\Telegram;

use XF\AddOn\AbstractSetup;
use XF\AddOn\StepRunnerInstallTrait;
use XF\AddOn\StepRunnerUninstallTrait;
use XF\AddOn\StepRunnerUpgradeTrait;
use XF\Db\Schema\Alter;
use XF\Db\Schema\Create;

class Setup extends AbstractSetup
{
    use StepRunnerInstallTrait;
    use StepRunnerUpgradeTrait;
    use StepRunnerUninstallTrait;

    public function installStep1()
    {
        $this->createTelegramUserTable();
        $this->ensureNotificationColumns();
        $this->ensureConnectedAccountProvider();
        $this->ensureTfaProviders();
    }

    public function installStep2()
    {
        $this->applyGlobalPermission('smtgn', 'smtgn_use');
    }

    public function upgrade3000070Step1()
    {
        $this->createTelegramUserTable();
        $this->ensureNotificationColumns();
        $this->ensureConnectedAccountProvider();
        $this->ensureTfaProviders();
        $this->upgradeUserIdToLong();
    }

    public function postInstall(array &$stateChanges)
    {
        $this->migrateProviderClasses();
    }

    public function postUpgrade($previousVersion, array &$stateChanges)
    {
        $this->migrateProviderClasses();
        $this->refreshWebhook();
    }

    public function uninstallStep1()
    {
        $this->destroyTfaProvider('smtgtfa_click');
        $this->destroyTfaProvider('smtgtfa_code');
    }

    public function uninstallStep2()
    {
        $this->db()->delete('xf_user_connected_account', 'provider = ?', 'smodders_telegram');
        $this->db()->delete('xf_connected_account_provider', 'provider_id = ?', 'smodders_telegram');
    }

    public function uninstallStep3()
    {
        $this->alterTable('xf_user_option', function (Alter $table) {
            $table->dropColumns([
                'smodders_tgnotifications_optout',
                'smodders_tgnotifications_on_conversation',
            ]);
        });
    }

    public function uninstallStep4()
    {
        $this->dropTable('xf_smodders_tgcore_user');
    }

    protected function createTelegramUserTable()
    {
        if ($this->schemaManager()->tableExists('xf_smodders_tgcore_user')) {
            return;
        }

        $this->createTable('xf_smodders_tgcore_user', function (Create $table) {
            $table->addColumn('id', 'bigint')->primaryKey();
            $table->addColumn('first_name', 'varchar', 64)->setDefault('');
            $table->addColumn('last_name', 'varchar', 64)->setDefault('');
            $table->addColumn('username', 'varchar', 32)->nullable();
            $table->addColumn('updated_at', 'int');
        });
    }

    protected function ensureNotificationColumns()
    {
        $sm = $this->schemaManager();

        $this->alterTable('xf_user_option', function (Alter $table) use ($sm) {
            if (!$sm->columnExists('xf_user_option', 'smodders_tgnotifications_optout')) {
                $table->addColumn('smodders_tgnotifications_optout', 'text')
                    ->comment('Comma-separated list of alerts from which the user has opted out.')
                    ->after('push_optout');
            }

            if (!$sm->columnExists('xf_user_option', 'smodders_tgnotifications_on_conversation')) {
                $table->addColumn('smodders_tgnotifications_on_conversation', 'bool')
                    ->comment('Receive a Telegram notification upon receiving a conversation message')
                    ->after('push_on_conversation');
            }
        });
    }

    protected function ensureConnectedAccountProvider()
    {
        $provider = $this->app->em()->find('XF:ConnectedAccountProvider', 'smodders_telegram');
        if (!$provider) {
            $provider = $this->app->em()->create('XF:ConnectedAccountProvider');
            $provider->bulkSet([
                'provider_id' => 'smodders_telegram',
                'display_order' => 175,
                'options' => [],
            ]);
        }

        $provider->provider_class = 'VersoBit\Telegram:Provider\Telegram';
        $provider->saveIfChanged();
    }

    protected function ensureTfaProviders()
    {
        $this->registerTfaProvider('smtgtfa_code', 'VersoBit\Telegram:Code', 500);
        $this->registerTfaProvider('smtgtfa_click', 'VersoBit\Telegram:Button', 500);
    }

    protected function migrateProviderClasses()
    {
        $this->db()->update(
            'xf_connected_account_provider',
            ['provider_class' => 'VersoBit\Telegram:Provider\Telegram'],
            'provider_id = ?',
            'smodders_telegram'
        );

        $this->db()->update(
            'xf_tfa_provider',
            ['provider_class' => 'VersoBit\Telegram:Code'],
            'provider_id = ?',
            'smtgtfa_code'
        );

        $this->db()->update(
            'xf_tfa_provider',
            ['provider_class' => 'VersoBit\Telegram:Button'],
            'provider_id = ?',
            'smtgtfa_click'
        );
    }

    protected function refreshWebhook()
    {
        if ($this->app->options()->smodders_tgcore__updateMode != 'webhook') {
            return;
        }

        try {
            $telegram = $this->app->get('smodders.telegram');
            if (!$telegram->isInstalled()) {
                return;
            }

            $this->app->service('VersoBit\Telegram:WebHook')->update(true);
        } catch (\Exception $e) {
            \XF::logException($e, false, '[VersoBit] Telegram webhook refresh failed: ');
        }
    }

    protected function registerTfaProvider($id, $handler, $priority, $isActive = true)
    {
        $provider = $this->app()->em()->find('XF:TfaProvider', $id);
        if (!$provider) {
            $provider = $this->app()->em()->create('XF:TfaProvider');
            $provider->provider_id = $id;
        }

        $provider->bulkSet([
            'provider_class' => $handler,
            'priority' => $priority,
            'active' => (int) $isActive,
        ]);

        return $provider->saveIfChanged();
    }

    protected function destroyTfaProvider($id)
    {
        $provider = $this->app()->em()->find('XF:TfaProvider', $id);
        if (!$provider) {
            return true;
        }

        return $provider->delete();
    }

    protected function upgradeUserIdToLong()
    {
        if (!$this->schemaManager()->tableExists('xf_smodders_tgcore_user')) {
            return;
        }

        $this->alterTable('xf_smodders_tgcore_user', function (Alter $table) {
            $table->changeColumn('id', 'bigint');
        });
    }
}