<?php
/** Route: /nodeworx/fail2ban/banned */
class Ctrl_Nodeworx_Fail2banBanned extends Ctrl_Nodeworx_Plugin
{
    public function indexAction()
    {
        $Plugin = $this->_getPlugin();
        $status = $Plugin->getStatus();
        $result = null;

        $op = isset($_POST['f2b_op']) ? (string)$_POST['f2b_op'] : '';
        $ip = isset($_POST['unban_ip']) ? (string)$_POST['unban_ip'] : '';
        if ($op === '' && $ip !== '') {
            $op = 'unban';
        }

        if ($op !== '') {
            $bad = Plugin_Fail2ban_Csrf::rejectIfInvalid();
            if ($bad) {
                $result = $bad;
            } elseif ($op === 'unban' && $ip !== '') {
                $result = $Plugin->unbanIp($ip);
            } elseif ($op === 'whitelist_unban' && $ip !== '') {
                $result = $Plugin->whitelistAndUnban($ip);
            }
        }

        $this->getView()->assign('title', 'Fail2Ban by MK — Banned');
        $this->getView()->assign('template', 'nw-banned');
        $this->getView()->assign('banned', $Plugin->getBanned());
        $this->getView()->assign('result', $result);
        $this->getView()->assign('csrf', $Plugin->csrfToken());
        $this->getView()->assign('safe_mode', empty($status['fail2ban_integration']));
        $this->getView()->assign('plugin_version', $Plugin->getVersion());
        $this->getView()->assign('active_nav', 'banned');
    }
}
