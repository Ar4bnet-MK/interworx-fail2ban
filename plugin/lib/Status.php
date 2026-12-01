<?php
require_once __DIR__ . '/Paths.php';
require_once __DIR__ . '/State.php';
require_once __DIR__ . '/RootExec.php';

class Plugin_Fail2ban_Status
{
    public static function collect()
    {
        $state = Plugin_Fail2ban_State::load();
        $pkg = self::packageVersion();
        $installed = (strpos($pkg, 'not installed') === false);
        $running = self::isRunning();
        $jails = self::jailNames();

        return array(
            'plugin_version' => '0.4.3',
            'package' => $pkg,
            'installed' => $installed,
            'running' => $running,
            'client' => is_executable(Plugin_Fail2ban_Paths::F2B_CLIENT),
            'jail_local' => is_file(Plugin_Fail2ban_Paths::F2B_LOCAL) || is_file(Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL),
            'plugin_jail' => is_file(Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL),
            'jails' => $jails,
            'jail_count' => count($jails),
            'fail2ban_integration' => !empty($state['fail2ban_integration']),
            'allow_siteworx_view' => !empty($state['allow_siteworx_view']),
            'apf_active' => self::isApfActive(),
            'firewalld_active' => self::isFirewalldActive(),
            'backend' => 'iptables',
            'warnings' => self::warnings($state, $installed, $running),
        );
    }

    public static function packageVersion()
    {
        $out = array();
        @exec('rpm -q fail2ban 2>/dev/null', $out);
        return isset($out[0]) ? $out[0] : 'not installed';
    }

    public static function isRunning()
    {
        $r = Plugin_Fail2ban_RootExec::run('ping');
        if (!empty($r['ok']) || stripos($r['raw'], 'pong') !== false) {
            return true;
        }
        $out = array();
        $code = 0;
        @exec('systemctl is-active fail2ban 2>/dev/null', $out, $code);
        return (isset($out[0]) && trim($out[0]) === 'active');
    }

    public static function jailNames()
    {
        $r = Plugin_Fail2ban_RootExec::run('jails');
        if (empty($r['raw'])) {
            return array();
        }
        // expect comma-separated or lines
        $raw = trim($r['raw']);
        if ($raw === '') {
            return array();
        }
        if (strpos($raw, ',') !== false) {
            $parts = array_map('trim', explode(',', $raw));
        } else {
            $parts = preg_split('/\s+/', $raw);
        }
        $parts = array_values(array_filter($parts, function ($j) {
            return $j !== '' && $j !== 'Jail' && $j !== 'list:';
        }));
        return $parts;
    }

    public static function isApfActive()
    {
        $out = array();
        @exec('systemctl is-active apf 2>/dev/null', $out);
        return (isset($out[0]) && trim($out[0]) === 'active');
    }

    public static function isFirewalldActive()
    {
        $out = array();
        @exec('systemctl is-active firewalld 2>/dev/null', $out);
        return (isset($out[0]) && trim($out[0]) === 'active');
    }

    private static function warnings(array $state, $installed, $running)
    {
        $w = array();
        if (empty($state['fail2ban_integration'])) {
            $w[] = 'fail2ban_integration is OFF. Run Setup to install/configure.';
        }
        if (!$installed) {
            $w[] = 'Fail2Ban package is not installed.';
        } elseif (!$running) {
            $w[] = 'Fail2Ban is installed but not running.';
        }
        if (self::isApfActive()) {
            $w[] = 'InterWorx APF is active. Plugin uses iptables banactions (usual on IW hosts).';
        }
        return $w;
    }
}
