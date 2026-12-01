<?php
/** Route: /nodeworx/fail2ban/jails */
class Ctrl_Nodeworx_Fail2banJails extends Ctrl_Nodeworx_Plugin
{
    public function indexAction()
    {
        $Plugin = $this->_getPlugin();
        $status = $Plugin->getStatus();
        $result = null;

        $op = isset($_POST['f2b_op']) ? (string)$_POST['f2b_op'] : '';
        if ($op !== '') {
            $bad = Plugin_Fail2ban_Csrf::rejectIfInvalid();
            if ($bad) {
                $result = $bad;
            } elseif ($op === 'jail_on' && isset($_POST['jail'])) {
                $result = $Plugin->setJailEnabled($_POST['jail'], true);
            } elseif ($op === 'jail_off' && isset($_POST['jail'])) {
                $result = $Plugin->setJailEnabled($_POST['jail'], false);
            }
        }

        $this->getView()->assign('title', 'Fail2Ban by MK — Jails');
        $this->getView()->assign('template', 'nw-jails');
        $this->getView()->assign('jails', $Plugin->getJails());
        $this->getView()->assign('result', $result);
        $this->getView()->assign('csrf', $Plugin->csrfToken());
        $this->getView()->assign('safe_mode', empty($status['fail2ban_integration']));
        $this->getView()->assign('plugin_version', $Plugin->getVersion());
        $this->getView()->assign('active_nav', 'jails');
    }
}
