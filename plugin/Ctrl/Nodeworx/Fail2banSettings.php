<?php
/** Route: /nodeworx/fail2ban/settings */
class Ctrl_Nodeworx_Fail2banSettings extends Ctrl_Nodeworx_Plugin
{
    public function indexAction()
    {
        $Plugin = $this->_getPlugin();
        $status = $Plugin->getStatus();
        $state = Plugin_Fail2ban_State::load();
        $result = null;

        $op = isset($_POST['f2b_op']) ? (string)$_POST['f2b_op'] : '';
        if ($op !== '') {
            $bad = Plugin_Fail2ban_Csrf::rejectIfInvalid();
            if ($bad) {
                $result = $bad;
            } elseif ($op === 'whitelist_add' && isset($_POST['entry'])) {
                $result = $Plugin->whitelistAdd($_POST['entry']);
            } elseif ($op === 'whitelist_remove' && isset($_POST['entry'])) {
                $result = $Plugin->whitelistRemove($_POST['entry']);
            } elseif ($op === 'refresh_server_ips') {
                $result = $Plugin->refreshServerWhitelist();
            } elseif ($op === 'set_defaults') {
                $result = $Plugin->setJailDefaults(
                    isset($_POST['bantime']) ? $_POST['bantime'] : '1h',
                    isset($_POST['findtime']) ? $_POST['findtime'] : '10m',
                    isset($_POST['maxretry']) ? $_POST['maxretry'] : 5
                );
            } elseif ($op === 'sync_apf') {
                $result = $Plugin->syncApfAllow();
            }
        }

        $wl = $Plugin->getWhitelist();
        $this->getView()->assign('title', 'Fail2Ban by MK — Settings');
        $this->getView()->assign('template', 'nw-settings');
        $this->getView()->assign('status', $status);
        $this->getView()->assign('state', $state);
        $this->getView()->assign('result', $result);
        $this->getView()->assign('csrf', $Plugin->csrfToken());
        $this->getView()->assign('defaults', $Plugin->getJailDefaults());
        $this->getView()->assign('safe_mode', empty($status['fail2ban_integration']));
        $this->getView()->assign('plugin_version', $Plugin->getVersion());
        $this->getView()->assign('active_nav', 'settings');
        $this->getView()->assign('state_file', Plugin_Fail2ban_Paths::STATE_FILE);
        $this->getView()->assign('whitelist', isset($wl['entries']) ? $wl['entries'] : array());
        $this->getView()->assign('whitelist_protected', isset($wl['protected']) ? $wl['protected'] : array());
        $this->getView()->assign('whitelist_source', isset($wl['source']) ? $wl['source'] : '');
        $this->getView()->assign('whitelist_file', Plugin_Fail2ban_Paths::F2B_WHITELIST);
        $this->getView()->assign('stack', $Plugin->getSecurityStack());
    }
}
