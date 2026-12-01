<?php
require_once __DIR__ . '/Paths.php';
require_once __DIR__ . '/State.php';
require_once __DIR__ . '/RootExec.php';
require_once __DIR__ . '/ServerIps.php';
require_once __DIR__ . '/Staging.php';

/**
 * Global Fail2Ban ignoreip (whitelist) management.
 * Always keeps loopback + all server public/global NIC IPs.
 * Stored in 99-iworx-whitelist.local so Fresh install does not overwrite user extras.
 */
class Plugin_Fail2ban_Whitelist
{
    /** @return string[] */
    public static function alwaysKeep()
    {
        return Plugin_Fail2ban_ServerIps::protectedEntries();
    }

    /**
     * Ensure loopback + server IPs are present (Setup / refresh).
     *
     * @return array
     */
    public static function ensureServerIps()
    {
        $cur = self::listEntries();
        return self::setEntries($cur['entries']);
    }

    /**
     * @return array{ok:bool,entries:string[],source:string,protected?:string[],message?:string}
     */
    public static function listEntries()
    {
        $file = Plugin_Fail2ban_Paths::F2B_WHITELIST;
        $entries = self::alwaysKeep();
        $source = 'defaults';
        if (is_readable($file)) {
            $parsed = self::parseIgnoreipFromFile($file);
            if ($parsed !== null) {
                foreach ($parsed as $e) {
                    if (!in_array($e, $entries, true)) {
                        $entries[] = $e;
                    }
                }
                $source = $file;
            }
        } else {
            $pluginJail = Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL;
            if (is_readable($pluginJail)) {
                $parsed = self::parseIgnoreipFromFile($pluginJail);
                if ($parsed !== null) {
                    foreach ($parsed as $e) {
                        if (!in_array($e, $entries, true)) {
                            $entries[] = $e;
                        }
                    }
                    $source = $pluginJail;
                }
            }
        }
        return array(
            'ok' => true,
            'entries' => $entries,
            'source' => $source,
            'protected' => self::alwaysKeep(),
        );
    }

    /**
     * @param string[] $entries
     * @return array{ok:bool,message:string,entries?:string[]}
     */
    public static function setEntries(array $entries)
    {
        if (!Plugin_Fail2ban_State::integrationEnabled()) {
            return array('ok' => false, 'message' => 'Refused: fail2ban_integration is false — run Setup first');
        }

        $normalized = self::normalize($entries);
        if (empty($normalized['ok'])) {
            return $normalized;
        }
        $list = $normalized['entries'];

        Plugin_Fail2ban_Staging::ensureDirs();
        $staged = Plugin_Fail2ban_Paths::IGNOREIP_STAGING;
        // Global whitelist: written to staging, then applied to
        // /etc/fail2ban/jail.d/99-iworx-whitelist.local [DEFAULT] ignoreip (all jails).
        if (!Plugin_Fail2ban_Staging::writeFile($staged, implode("\n", $list) . "\n")) {
            return array('ok' => false, 'message' => 'Could not write staging ignoreip.txt');
        }

        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $content = "; Managed by InterWorx Fail2Ban plugin — global whitelist\n"
                . "; Always includes loopback + this server's NIC IPs; Fresh setup does not wipe user extras.\n"
                . "[DEFAULT]\n"
                . 'ignoreip = ' . implode(' ', $list) . "\n";
            @file_put_contents(Plugin_Fail2ban_Paths::F2B_WHITELIST, $content);
            @chmod(Plugin_Fail2ban_Paths::F2B_WHITELIST, 0644);
            $out = array();
            $code = 0;
            @exec('/usr/bin/fail2ban-client reload 2>&1', $out, $code);
            return array(
                'ok' => true,
                'message' => 'Whitelist updated (' . count($list) . ' entries)',
                'entries' => $list,
                'method' => 'root-direct',
            );
        }

        $r = Plugin_Fail2ban_RootExec::run('apply-whitelist');
        $ok = !empty($r['ok']) || is_readable(Plugin_Fail2ban_Paths::F2B_WHITELIST);

        return array(
            'ok' => $ok,
            'message' => $ok
                ? ('Whitelist updated (' . count($list) . ' entries)')
                : ('Whitelist apply failed: ' . ($r['raw'] !== '' ? $r['raw'] : ($r['error'] ?? 'unknown'))),
            'entries' => $list,
            'method' => isset($r['method']) ? $r['method'] : null,
        );
    }

    /**
     * @param string $entry
     * @return array
     */
    public static function add($entry)
    {
        $cur = self::listEntries();
        $entries = $cur['entries'];
        $entries[] = trim((string)$entry);
        return self::setEntries($entries);
    }

    /**
     * @param string $entry
     * @return array
     */
    public static function remove($entry)
    {
        $entry = trim((string)$entry);
        if (in_array($entry, self::alwaysKeep(), true)) {
            return array('ok' => false, 'message' => 'Cannot remove required entry: ' . $entry);
        }
        $cur = self::listEntries();
        $entries = array_values(array_filter($cur['entries'], function ($e) use ($entry) {
            return $e !== $entry;
        }));
        return self::setEntries($entries);
    }

    /**
     * @param string $ip
     * @return array
     */
    public static function whitelistAndUnban($ip)
    {
        require_once __DIR__ . '/Jails.php';
        $add = self::add($ip);
        if (empty($add['ok'])) {
            return $add;
        }
        $unban = Plugin_Fail2ban_Jails::unban($ip);
        $unbanOk = !empty($unban['ok']);
        return array(
            'ok' => true,
            'message' => 'Whitelisted ' . $ip
                . ($unbanOk ? '; unbanned' : ('; unban note: ' . ($unban['message'] ?? 'skipped'))),
            'whitelist' => $add,
            'unban' => $unban,
        );
    }

    /**
     * @param string $file
     * @return string[]|null
     */
    private static function parseIgnoreipFromFile($file)
    {
        $raw = @file_get_contents($file);
        if ($raw === false) {
            return null;
        }
        if (!preg_match('/^\s*ignoreip\s*=\s*(.+)$/mi', $raw, $m)) {
            return null;
        }
        $parts = preg_split('/\s+/', trim($m[1]));
        return array_values(array_filter($parts, function ($p) {
            return $p !== '';
        }));
    }

    /**
     * @param string[] $entries
     * @return array{ok:bool,entries?:string[],message?:string}
     */
    private static function normalize(array $entries)
    {
        $out = self::alwaysKeep();
        foreach ($entries as $e) {
            $e = trim((string)$e);
            if ($e === '') {
                continue;
            }
            if (!self::isValidEntry($e)) {
                return array('ok' => false, 'message' => 'Invalid IP/CIDR: ' . $e);
            }
            if (!in_array($e, $out, true)) {
                $out[] = $e;
            }
        }
        return array('ok' => true, 'entries' => $out);
    }

    /**
     * @param string $e
     * @return bool
     */
    public static function isValidEntry($e)
    {
        if (strpos($e, '/') !== false) {
            $parts = explode('/', $e, 2);
            if (count($parts) !== 2) {
                return false;
            }
            list($ip, $mask) = $parts;
            if (!filter_var($ip, FILTER_VALIDATE_IP) || !ctype_digit($mask)) {
                return false;
            }
            $mask = (int)$mask;
            $max = (strpos($ip, ':') !== false) ? 128 : 32;
            return $mask >= 0 && $mask <= $max;
        }
        return (bool)filter_var($e, FILTER_VALIDATE_IP);
    }
}
