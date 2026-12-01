<?php
/**
 * Route: /nodeworx/fail2ban
 */
class Ctrl_Nodeworx_Fail2ban extends Ctrl_Nodeworx_Plugin
{
    public function indexAction()
    {
        $Plugin = $this->_getPlugin();
        $status = $Plugin->getStatus();
        $this->getView()->assign('title', 'Fail2Ban by MK');
        $this->getView()->assign('template', 'nw-status');
        $this->getView()->assign('status', $status);
        $this->getView()->assign('safe_mode', empty($status['fail2ban_integration']));
        $this->getView()->assign('plugin_version', $Plugin->getVersion());
        $this->getView()->assign('active_nav', 'status');
    }
}
