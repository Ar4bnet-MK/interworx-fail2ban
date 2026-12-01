<?php
/** Route: /siteworx/fail2ban */
class Ctrl_Siteworx_Fail2ban extends Ctrl_Siteworx_Plugin
{
    public function indexAction()
    {
        $Plugin = $this->_getPlugin();
        $status = $Plugin->getStatus();
        $this->getView()->assign('title', 'Fail2Ban by MK');
        $this->getView()->assign('template', 'sw-status');
        $this->getView()->assign('status', $status);
        $this->getView()->assign('banned', $Plugin->getBanned());
        $this->getView()->assign('safe_mode', empty($status['fail2ban_integration']));
        $this->getView()->assign('plugin_version', $Plugin->getVersion());
    }
}
