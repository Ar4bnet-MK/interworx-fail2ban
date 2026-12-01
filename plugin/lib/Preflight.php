<?php
require_once __DIR__ . '/Paths.php';
require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/ServerIps.php';
require_once __DIR__ . '/State.php';

/**
 * Pre-install checklist shown on Setup before Fresh/Adopt.
 */
class Plugin_Fail2ban_Preflight
{
    /**
     * @return array{items:array,server_ips:string[],ready:bool,notes:string[]}
     */
    public static function checklist()
    {
        $status = Plugin_Fail2ban_Status::collect();
        $ips = Plugin_Fail2ban_ServerIps::protectedEntries();
        $modsecPlugin = is_dir('/usr/local/interworx/plugins/modsecurity');
        $modsecOn = false;
        $modsecState = '/var/lib/iworx-modsecurity/state/plugin.json';
        if (is_readable($modsecState)) {
            $d = json_decode((string)@file_get_contents($modsecState), true);
            $modsecOn = is_array($d) && !empty($d['apache_integration']);
        }

        $items = array(
            array(
                'id' => 'root_or_sudo',
                'label' => 'Privileged helper / sudoers path',
                'ok' => is_executable(Plugin_Fail2ban_Paths::PRIV),
                'detail' => is_executable(Plugin_Fail2ban_Paths::PRIV) ? 'f2b-priv present' : 'Will be installed by Setup',
                'required' => false,
            ),
            array(
                'id' => 'fail2ban_pkg',
                'label' => 'Fail2Ban package',
                'ok' => !empty($status['installed']),
                'detail' => $status['package'],
                'required' => false,
            ),
            array(
                'id' => 'fail2ban_running',
                'label' => 'Fail2Ban service',
                'ok' => !empty($status['running']),
                'detail' => !empty($status['running']) ? 'running' : 'will be started by Setup',
                'required' => false,
            ),
            array(
                'id' => 'apf',
                'label' => 'InterWorx APF firewall',
                'ok' => !empty($status['apf_active']),
                'detail' => !empty($status['apf_active'])
                    ? 'Active — Fail2Ban will use iptables alongside APF'
                    : 'Not active',
                'required' => false,
            ),
            array(
                'id' => 'firewalld',
                'label' => 'firewalld',
                'ok' => empty($status['firewalld_active']), // prefer off on IW+APF
                'detail' => !empty($status['firewalld_active'])
                    ? 'Active (usually disabled on InterWorx+APF hosts)'
                    : 'Off (expected with APF)',
                'required' => false,
            ),
            array(
                'id' => 'modsec_plugin',
                'label' => 'ModSecurity plugin',
                'ok' => $modsecPlugin,
                'detail' => $modsecPlugin
                    ? ($modsecOn ? 'Installed + integrated (bridge jail will enable)' : 'Installed (bridge when both Setups run)')
                    : 'Not installed — optional; install for WAF→ban bridge',
                'required' => false,
            ),
            array(
                'id' => 'server_ips',
                'label' => 'Server IPs auto-whitelist',
                'ok' => count($ips) >= 2,
                'detail' => 'Will whitelist on Setup: ' . implode(', ', $ips),
                'required' => true,
            ),
            array(
                'id' => 'integration',
                'label' => 'Plugin integration flag',
                'ok' => !empty($status['fail2ban_integration']),
                'detail' => !empty($status['fail2ban_integration']) ? 'Already On' : 'Will be set true by Setup',
                'required' => false,
            ),
        );

        $ready = true;
        $notes = array(
            'Fresh/Adopt Setup automatically whitelists loopback + all server NIC/public IPs.',
            'No need to click Refresh server IPs after a successful first Setup.',
        );
        if (!$modsecPlugin) {
            $notes[] = 'ModSecurity missing — check “Also install & configure ModSecurity” on this Setup page (recommended).';
            $notes[] = 'Or shell: bash /root/iworx-security-stack-install.sh fresh   /   ./install.sh stack';
        }
        if (!empty($status['firewalld_active']) && !empty($status['apf_active'])) {
            $notes[] = 'Both APF and firewalld are active — review which firewall should own the host.';
        }

        return array(
            'items' => $items,
            'server_ips' => $ips,
            'ready' => $ready,
            'notes' => $notes,
        );
    }
}
