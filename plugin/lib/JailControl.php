<?php
require_once __DIR__ . '/Paths.php';
require_once __DIR__ . '/State.php';
require_once __DIR__ . '/RootExec.php';
require_once __DIR__ . '/Status.php';

/**
 * Enable/disable jails + DEFAULT timing settings.
 */
class Plugin_Fail2ban_JailControl
{
    const TOGGLES = '/etc/fail2ban/jail.d/60-iworx-jail-toggles.local';
    const DEFAULTS = '/etc/fail2ban/jail.d/10-iworx-defaults.local';
    const STAGING_TOGGLES = '/var/lib/iworx-fail2ban/staging/60-iworx-jail-toggles.local';
    const STAGING_DEFAULTS = '/var/lib/iworx-fail2ban/staging/10-iworx-defaults.local';

    /**
     * @return array{bantime:string,findtime:string,maxretry:int}
     */
    public static function getDefaults()
    {
        $d = array('bantime' => '1h', 'findtime' => '10m', 'maxretry' => 5);
        $file = is_readable(self::DEFAULTS) ? self::DEFAULTS : Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL;
        if (!is_readable($file)) {
            return $d;
        }
        $raw = (string)@file_get_contents($file);
        if (preg_match('/^\s*bantime\s*=\s*(\S+)/mi', $raw, $m)) {
            $d['bantime'] = $m[1];
        }
        if (preg_match('/^\s*findtime\s*=\s*(\S+)/mi', $raw, $m)) {
            $d['findtime'] = $m[1];
        }
        if (preg_match('/^\s*maxretry\s*=\s*(\d+)/mi', $raw, $m)) {
            $d['maxretry'] = (int)$m[1];
        }
        return $d;
    }

    /**
     * @param string $bantime
     * @param string $findtime
     * @param int $maxretry
     * @return array
     */
    public static function setDefaults($bantime, $findtime, $maxretry)
    {
        if (!Plugin_Fail2ban_State::integrationEnabled()) {
            return array('ok' => false, 'message' => 'Refused: fail2ban_integration is false');
        }
        $bantime = self::sanitizeDuration($bantime);
        $findtime = self::sanitizeDuration($findtime);
        $maxretry = max(1, min(50, (int)$maxretry));
        if ($bantime === null || $findtime === null) {
            return array('ok' => false, 'message' => 'Invalid bantime/findtime (use e.g. 1h, 10m, 3600)');
        }
        $content = "; Managed by InterWorx Fail2Ban plugin — DEFAULT timings\n"
            . "[DEFAULT]\n"
            . "bantime  = {$bantime}\n"
            . "findtime = {$findtime}\n"
            . "maxretry = {$maxretry}\n";
        return self::writeAndReload(self::DEFAULTS, self::STAGING_DEFAULTS, $content, 'defaults updated');
    }

    /**
     * @param string $jail
     * @param bool $enabled
     * @return array
     */
    public static function setJailEnabled($jail, $enabled)
    {
        if (!Plugin_Fail2ban_State::integrationEnabled()) {
            return array('ok' => false, 'message' => 'Refused: fail2ban_integration is false');
        }
        $jail = trim($jail);
        if (!preg_match('/^[A-Za-z0-9_-]+$/', $jail)) {
            return array('ok' => false, 'message' => 'Invalid jail name');
        }

        $map = self::readToggleMap();
        $map[$jail] = (bool)$enabled;
        $content = "; Managed by InterWorx Fail2Ban plugin — per-jail toggles\n";
        foreach ($map as $name => $on) {
            $content .= "[{$name}]\nenabled = " . ($on ? 'true' : 'false') . "\n\n";
        }
        $r = self::writeAndReload(self::TOGGLES, self::STAGING_TOGGLES, $content, ($enabled ? 'enabled' : 'disabled') . ' jail ' . $jail);
        return $r;
    }

    /**
     * @return array<string,bool>
     */
    public static function readToggleMap()
    {
        $map = array();
        // Seed from currently active jails as enabled
        foreach (Plugin_Fail2ban_Status::jailNames() as $j) {
            $map[$j] = true;
        }
        if (is_readable(self::TOGGLES)) {
            $raw = (string)@file_get_contents(self::TOGGLES);
            if (preg_match_all('/\[([A-Za-z0-9_-]+)\]\s*enabled\s*=\s*(true|false)/i', $raw, $m, PREG_SET_ORDER)) {
                foreach ($m as $row) {
                    $map[$row[1]] = (strtolower($row[2]) === 'true');
                }
            }
        }
        return $map;
    }

    /**
     * Enrich jail list with enabled flag.
     *
     * @param array $jails
     * @return array
     */
    public static function enrich(array $jails)
    {
        $map = self::readToggleMap();
        $active = Plugin_Fail2ban_Status::jailNames();
        foreach ($jails as &$j) {
            $name = $j['name'];
            $j['enabled'] = in_array($name, $active, true);
            if (isset($map[$name])) {
                $j['configured_enabled'] = $map[$name];
            } else {
                $j['configured_enabled'] = $j['enabled'];
            }
        }
        unset($j);
        return $jails;
    }

    /**
     * @param string $dest
     * @param string $staging
     * @param string $content
     * @param string $okMsg
     * @return array
     */
    private static function writeAndReload($dest, $staging, $content, $okMsg)
    {
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @file_put_contents($dest, $content);
            @chmod($dest, 0644);
            $out = array();
            $code = 0;
            @exec('/usr/bin/fail2ban-client reload 2>&1', $out, $code);
            return array(
                'ok' => ($code === 0),
                'message' => ($code === 0) ? $okMsg : implode("\n", $out),
            );
        }
        require_once __DIR__ . '/Staging.php';
        Plugin_Fail2ban_Staging::ensureDirs();
        if (!Plugin_Fail2ban_Staging::writeFile($staging, $content)) {
            return array('ok' => false, 'message' => 'Could not write staging jail config');
        }
        $r = Plugin_Fail2ban_RootExec::run('apply-jail-config');
        return array(
            'ok' => !empty($r['ok']) || is_file($dest),
            'message' => !empty($r['ok']) ? $okMsg : ($r['raw'] ?: 'apply-jail-config failed'),
        );
    }

    /**
     * @param string $v
     * @return string|null
     */
    private static function sanitizeDuration($v)
    {
        $v = trim((string)$v);
        if (preg_match('/^\d+[smhdw]?$/i', $v)) {
            return $v;
        }
        return null;
    }
}
