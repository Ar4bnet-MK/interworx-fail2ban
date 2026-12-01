<?php
/**
 * MK Fail2Ban — InterWorx ban manager (branded by MK).
 *
 * @package    InterWorx
 * @subpackage Plugin
 */

require_once dirname(__DIR__) . '/lib/Paths.php';
require_once dirname(__DIR__) . '/lib/State.php';
require_once dirname(__DIR__) . '/lib/RootExec.php';
require_once dirname(__DIR__) . '/lib/Status.php';
require_once dirname(__DIR__) . '/lib/Jails.php';
require_once dirname(__DIR__) . '/lib/Installer.php';
require_once dirname(__DIR__) . '/lib/ServerIps.php';
require_once dirname(__DIR__) . '/lib/Whitelist.php';
require_once dirname(__DIR__) . '/lib/Csrf.php';
require_once dirname(__DIR__) . '/lib/JailControl.php';
require_once dirname(__DIR__) . '/lib/ApfSync.php';
require_once dirname(__DIR__) . '/lib/Preflight.php';
require_once dirname(__DIR__) . '/lib/Companion.php';

class Plugin_Fail2ban extends Plugin
{
    const VERSION = '0.4.4';

    protected function _init()
    {
        Plugin_Fail2ban_State::load();
    }

    public function updateNodeworxMenu(IWorxMenuManager $MenuMan)
    {
        $new_data = array(
            'text' => 'Fail2Ban by MK',
            'url' => '/nodeworx/fail2ban',
            'parent' => 'iw-menu-server',
            'class' => 'mdi-shield-lock',
            'disabled_for_reseller' => '1',
        );
        $MenuMan->addMenuItemAfter('iw-menu-server-firewall', 'menu-fail2ban', $new_data);
    }

    public function updateSiteworxMenu(IWorxMenuManager $MenuMan)
    {
        $state = Plugin_Fail2ban_State::load();
        if (empty($state['allow_siteworx_view'])) {
            return;
        }
        $new_data = array(
            'text' => 'Fail2Ban by MK',
            'url' => '/siteworx/fail2ban',
            'class' => 'mdi-shield-lock',
        );
        $MenuMan->addMenuItemAfter('iw-menu-features-ssl', 'menu-fail2ban', $new_data);
    }

    public function getVersion()
    {
        return self::VERSION;
    }

    public function getStatus()
    {
        return Plugin_Fail2ban_Status::collect();
    }

    public function getJails()
    {
        return Plugin_Fail2ban_JailControl::enrich(Plugin_Fail2ban_Jails::listDetailed());
    }

    public function setJailEnabled($jail, $enabled)
    {
        return Plugin_Fail2ban_JailControl::setJailEnabled($jail, (bool)$enabled);
    }

    public function getJailDefaults()
    {
        return Plugin_Fail2ban_JailControl::getDefaults();
    }

    public function setJailDefaults($bantime, $findtime, $maxretry)
    {
        return Plugin_Fail2ban_JailControl::setDefaults($bantime, $findtime, $maxretry);
    }

    public function syncApfAllow()
    {
        return Plugin_Fail2ban_ApfSync::syncFromWhitelist();
    }

    public function csrfToken()
    {
        return Plugin_Fail2ban_Csrf::token();
    }

    public function getBanned()
    {
        return Plugin_Fail2ban_Jails::allBanned();
    }

    public function unbanIp($ip)
    {
        return Plugin_Fail2ban_Jails::unban($ip);
    }

    public function getWhitelist()
    {
        return Plugin_Fail2ban_Whitelist::listEntries();
    }

    public function whitelistAdd($entry)
    {
        return Plugin_Fail2ban_Whitelist::add($entry);
    }

    public function whitelistRemove($entry)
    {
        return Plugin_Fail2ban_Whitelist::remove($entry);
    }

    public function whitelistAndUnban($ip)
    {
        return Plugin_Fail2ban_Whitelist::whitelistAndUnban($ip);
    }

    public function refreshServerWhitelist()
    {
        return Plugin_Fail2ban_Whitelist::ensureServerIps();
    }

    /**
     * Cross-plugin / firewall visibility for Settings.
     *
     * @return array
     */
    public function getSecurityStack()
    {
        $modsecPlugin = is_dir('/usr/local/interworx/plugins/modsecurity');
        $modsecIntegration = false;
        $modsecState = '/var/lib/iworx-modsecurity/state/plugin.json';
        if (is_readable($modsecState)) {
            $d = json_decode((string)@file_get_contents($modsecState), true);
            if (is_array($d) && !empty($d['apache_integration'])) {
                $modsecIntegration = true;
            }
        }
        $status = Plugin_Fail2ban_Status::collect();
        return array(
            'modsec_plugin' => $modsecPlugin,
            'modsec_integration' => $modsecIntegration,
            'apf_active' => !empty($status['apf_active']),
            'firewalld_active' => !empty($status['firewalld_active']),
            'fail2ban_integration' => !empty($status['fail2ban_integration']),
        );
    }

    public function detectSetup()
    {
        return Plugin_Fail2ban_Installer::detect();
    }

    public function getPreflight()
    {
        return Plugin_Fail2ban_Preflight::checklist();
    }

    public function runSetup($mode = 'fresh')
    {
        return Plugin_Fail2ban_Installer::setup($mode);
    }

    public function getModsecCompanionAvailability()
    {
        return Plugin_Fail2ban_Companion::availability();
    }

    public function installModsecurityCompanion($mode = 'fresh')
    {
        return Plugin_Fail2ban_Companion::installModsecurity($mode);
    }
}
