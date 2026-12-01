<?php
require_once __DIR__ . '/State.php';
require_once __DIR__ . '/Whitelist.php';
require_once __DIR__ . '/RootExec.php';

/**
 * Sync Fail2Ban whitelist entries into APF allow_hosts.rules (optional).
 */
class Plugin_Fail2ban_ApfSync
{
    const ALLOW = '/etc/apf/allow_hosts.rules';
    const MARK_BEGIN = '# BEGIN iworx-fail2ban-whitelist';
    const MARK_END = '# END iworx-fail2ban-whitelist';

    /**
     * @return array
     */
    public static function syncFromWhitelist()
    {
        if (!Plugin_Fail2ban_State::integrationEnabled()) {
            return array('ok' => false, 'message' => 'Refused: fail2ban_integration is false');
        }
        if (!is_dir('/etc/apf')) {
            return array('ok' => true, 'message' => 'APF not installed — skip');
        }

        $wl = Plugin_Fail2ban_Whitelist::listEntries();
        $lines = array(self::MARK_BEGIN);
        foreach ($wl['entries'] as $e) {
            // APF allow file wants IP or CIDR; skip bare ::1 quirks if needed
            $lines[] = $e;
        }
        $lines[] = self::MARK_END;
        $block = implode("\n", $lines) . "\n";

        require_once __DIR__ . '/Staging.php';
        $staging = '/var/lib/iworx-fail2ban/staging/apf-allow-block.txt';
        if (!Plugin_Fail2ban_Staging::writeFile($staging, $block)) {
            return array('ok' => false, 'message' => 'Could not write staging APF allow block');
        }

        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            return self::applyBlock($block);
        }
        $r = Plugin_Fail2ban_RootExec::run('apply-apf-allow');
        return array(
            'ok' => !empty($r['ok']),
            'message' => !empty($r['ok']) ? 'APF allow_hosts synced from Fail2Ban whitelist' : ($r['raw'] ?: 'APF sync failed'),
        );
    }

    /**
     * @param string $block
     * @return array
     */
    public static function applyBlock($block)
    {
        $file = self::ALLOW;
        $dir = dirname($file);
        if (!is_dir($dir)) {
            return array('ok' => false, 'message' => 'APF dir missing');
        }
        $raw = is_file($file) ? (string)@file_get_contents($file) : '';
        if (strpos($raw, self::MARK_BEGIN) !== false && strpos($raw, self::MARK_END) !== false) {
            $raw = preg_replace(
                '/' . preg_quote(self::MARK_BEGIN, '/') . '.*?' . preg_quote(self::MARK_END, '/') . '\s*/s',
                '',
                $raw
            );
        }
        $raw = rtrim($raw) . "\n\n" . $block;
        @file_put_contents($file, $raw);
        @chmod($file, 0600);
        $out = array();
        $code = 0;
        if (is_executable('/usr/local/sbin/apf')) {
            @exec('/usr/local/sbin/apf -r 2>&1', $out, $code);
        } elseif (is_executable('/etc/apf/apf')) {
            @exec('/etc/apf/apf -r 2>&1', $out, $code);
        }
        return array(
            'ok' => true,
            'message' => 'APF allow_hosts synced' . ($code === 0 ? ' + reloaded' : ' (reload skipped/non-fatal)'),
        );
    }
}
