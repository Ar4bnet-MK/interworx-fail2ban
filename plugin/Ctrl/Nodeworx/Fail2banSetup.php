<?php
/** Route: /nodeworx/fail2ban/setup */
class Ctrl_Nodeworx_Fail2banSetup extends Ctrl_Nodeworx_Plugin
{
    public function indexAction()
    {
        $Plugin = $this->_getPlugin();
        $detect = $Plugin->detectSetup();
        $result = null;

        if (isset($_POST['setup_mode'])) {
            $csrfFail = Plugin_Fail2ban_Csrf::rejectIfInvalid();
            if ($csrfFail) {
                $result = array(
                    'ok' => false,
                    'message' => $csrfFail['message'],
                    'steps' => array(),
                );
            } else {
                $mode = ($_POST['setup_mode'] === 'adopt') ? 'adopt' : 'fresh';
                $withModsec = !empty($_POST['with_modsecurity']);
                $result = $Plugin->runSetup($mode);
                if ($withModsec && !empty($result['ok'])) {
                    $companion = $Plugin->installModsecurityCompanion($mode);
                    $result['steps'] = array_merge(
                        isset($result['steps']) ? $result['steps'] : array(),
                        isset($companion['steps']) ? $companion['steps'] : array()
                    );
                    if (empty($companion['ok'])) {
                        $result['ok'] = false;
                        $result['message'] = rtrim($result['message'], '.')
                            . '; ModSecurity companion failed: ' . $companion['message'];
                    } else {
                        $result['message'] = rtrim($result['message'], '.')
                            . '; ' . $companion['message'];
                    }
                } elseif ($withModsec && empty($result['ok'])) {
                    $result['message'] = rtrim($result['message'], '.')
                        . '; skipped ModSecurity companion because Fail2Ban setup failed.';
                }
                $detect = $Plugin->detectSetup();
            }
        }

        $status = $Plugin->getStatus();
        $companion = $Plugin->getModsecCompanionAvailability();
        $this->getView()->assign('title', 'Fail2Ban by MK — Setup');
        $this->getView()->assign('template', 'nw-setup');
        $this->getView()->assign('detect', $detect);
        $this->getView()->assign('preflight', $Plugin->getPreflight());
        $this->getView()->assign('companion', $companion);
        $this->getView()->assign('csrf', Plugin_Fail2ban_Csrf::token());
        $this->getView()->assign('result', $result);
        $this->getView()->assign('safe_mode', empty($status['fail2ban_integration']));
        $this->getView()->assign('plugin_version', $Plugin->getVersion());
        $this->getView()->assign('active_nav', 'setup');
    }
}
