<?php
/**
 * Install / configure / integrate Fail2Ban for InterWorx.
 * Defaults are stock jails only (sshd, apache/httpd auth, recidive).
 */

require_once __DIR__ . '/Paths.php';
require_once __DIR__ . '/State.php';
require_once __DIR__ . '/RootExec.php';
require_once __DIR__ . '/Status.php';

class Plugin_Fail2ban_Installer
{
    public static function detect()
    {
        $status = Plugin_Fail2ban_Status::collect();
        return array(
            'installed' => $status['installed'],
            'running' => $status['running'],
            'package' => $status['package'],
            'plugin_jail' => $status['plugin_jail'],
            'fail2ban_integration' => $status['fail2ban_integration'],
            'apf_active' => $status['apf_active'],
            'recommended_mode' => $status['installed'] ? 'adopt' : 'fresh',
            'jails' => $status['jails'],
        );
    }

    public static function setup($mode = 'fresh')
    {
        $mode = ($mode === 'adopt') ? 'adopt' : 'fresh';
        $log = array();
        $ok = true;

        $step = function ($name, $fn) use (&$log, &$ok) {
            if (!$ok) {
                $log[] = array('step' => $name, 'ok' => false, 'message' => 'skipped');
                return;
            }
            try {
                $r = $fn();
                if (!is_array($r)) {
                    $r = array('ok' => (bool)$r, 'message' => '');
                }
                $log[] = array('step' => $name, 'ok' => !empty($r['ok']), 'message' => isset($r['message']) ? $r['message'] : '');
                if (empty($r['ok'])) {
                    $ok = false;
                }
            } catch (Exception $e) {
                $ok = false;
                $log[] = array('step' => $name, 'ok' => false, 'message' => $e->getMessage());
            } catch (Throwable $e) {
                $ok = false;
                $log[] = array('step' => $name, 'ok' => false, 'message' => $e->getMessage());
            }
        };

        $step('ensure_dirs', array(__CLASS__, 'ensureDirs'));
        $step('ensure_priv_helper', array(__CLASS__, 'ensurePrivHelper'));
        $step('ensure_sudoers', array(__CLASS__, 'ensureSudoers'));

        if ($mode === 'fresh') {
            $step('install_packages', array(__CLASS__, 'installPackages'));
        }

        $step('write_stock_jails', array(__CLASS__, 'writeStockJails'));
        $step('enable_service', array(__CLASS__, 'enableService'));
        $step('start_service', array(__CLASS__, 'startService'));
        $step('enable_integration', array(__CLASS__, 'enableIntegration'));
        $step('ensure_server_whitelist', array(__CLASS__, 'ensureServerWhitelist'));
        $step('bridge_modsecurity', array(__CLASS__, 'bridgeModsecurity'));

        return array(
            'ok' => $ok,
            'mode' => $mode,
            'message' => $ok
                ? "Fail2Ban setup complete ($mode)."
                : "Fail2Ban setup failed ($mode).",
            'steps' => $log,
            'detect' => self::detect(),
        );
    }

    public static function ensureDirs()
    {
        foreach (array(
            '/var/lib/iworx-fail2ban',
            Plugin_Fail2ban_Paths::STATE_DIR,
            Plugin_Fail2ban_Paths::STAGING_DIR,
        ) as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }

        // Setup from NodeWorx runs as iworx; state must be writable by iworx.
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @chown('/var/lib/iworx-fail2ban', 'iworx');
            @chgrp('/var/lib/iworx-fail2ban', 'iworx');
            @chown(Plugin_Fail2ban_Paths::STATE_DIR, 'iworx');
            @chgrp(Plugin_Fail2ban_Paths::STATE_DIR, 'iworx');
            @chown(Plugin_Fail2ban_Paths::STAGING_DIR, 'iworx');
            @chgrp(Plugin_Fail2ban_Paths::STAGING_DIR, 'iworx');
        } else {
            // Ask privileged helper to fix ownership.
            Plugin_Fail2ban_RootExec::run('apply-setup');
        }

        $writable = is_writable(Plugin_Fail2ban_Paths::STATE_DIR);
        return array(
            'ok' => $writable,
            'message' => $writable ? 'dirs ready (iworx-writable)' : 'state dir not writable by current user',
        );
    }

    public static function ensurePrivHelper()
    {
        $src = Plugin_Fail2ban_Paths::PRIV;
        if (!is_file($src)) {
            return array('ok' => false, 'message' => 'f2b-priv missing');
        }
        @chmod($src, 0755);
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @chown($src, 'root');
            @chgrp($src, 'root');
        }
        return array('ok' => is_executable($src), 'message' => $src);
    }

    public static function ensureSudoers()
    {
        $priv = Plugin_Fail2ban_Paths::PRIV;
        $content = "# InterWorx Fail2Ban plugin\n"
            . "Defaults:iworx !requiretty\n"
            . "iworx ALL=(root) NOPASSWD: "
            . "$priv status, $priv ping, $priv jails, $priv banned, $priv reload, $priv restart, "
            . "$priv install-packages, $priv apply-setup, $priv start, $priv enable, "
            . "$priv unban:*, $priv baninfo:*\n";

        // Note: sudoers wildcards for unban/baninfo — use explicit Cmnd_Alias style if needed.
        // RHEL sudoers may not expand unban:* the way we want. Prefer a wrapper that parses argv.

        $content = "# InterWorx Fail2Ban plugin\n"
            . "Defaults:iworx !requiretty\n"
            . "iworx ALL=(root) NOPASSWD: $priv\n";

        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @file_put_contents(Plugin_Fail2ban_Paths::SUDOERS, $content);
            @chmod(Plugin_Fail2ban_Paths::SUDOERS, 0440);
            $out = array();
            $code = 0;
            @exec('visudo -cf ' . escapeshellarg(Plugin_Fail2ban_Paths::SUDOERS) . ' 2>&1', $out, $code);
            return array('ok' => ($code === 0), 'message' => ($code === 0) ? 'sudoers ok' : implode("\n", $out));
        }

        $staged = Plugin_Fail2ban_Paths::STAGING_DIR . '/sudoers';
        @file_put_contents($staged, $content);
        $r = Plugin_Fail2ban_RootExec::run('apply-setup');
        if (!empty($r['ok']) || is_file(Plugin_Fail2ban_Paths::SUDOERS)) {
            return array('ok' => true, 'message' => 'sudoers available');
        }
        return array('ok' => false, 'message' => 'Run setup as root once to install sudoers');
    }

    public static function installPackages()
    {
        $pkg = Plugin_Fail2ban_Status::packageVersion();
        if (strpos($pkg, 'not installed') === false) {
            return array('ok' => true, 'message' => 'fail2ban already installed');
        }
        $r = Plugin_Fail2ban_RootExec::run('install-packages');
        if (!empty($r['ok'])) {
            return array('ok' => true, 'message' => 'fail2ban installed');
        }
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $out = array();
            $code = 0;
            @exec('dnf -y install fail2ban fail2ban-firewalld 2>&1 || yum -y install fail2ban 2>&1', $out, $code);
            // firewalld backend package optional; we use iptables action
            return array('ok' => ($code === 0), 'message' => implode("\n", array_slice($out, -10)));
        }
        return array('ok' => false, 'message' => $r['raw'] ?: 'install failed');
    }

    public static function writeStockJails()
    {
        // Stock defaults for InterWorx hosts (APF + httpd + sshd)
        $content = "; Managed by InterWorx Fail2Ban plugin — stock defaults only\n"
            . "[DEFAULT]\n"
            . "bantime  = 1h\n"
            . "findtime = 10m\n"
            . "maxretry = 5\n"
            . "backend  = systemd\n"
            . "banaction = iptables-multiport\n"
            . "banaction_allports = iptables-allports\n"
            . "ignoreip = 127.0.0.1/8 ::1\n"
            . "\n"
            . "[sshd]\n"
            . "enabled = true\n"
            . "port    = ssh\n"
            . "logpath = %(sshd_log)s\n"
            . "backend = %(sshd_backend)s\n"
            . "\n"
            . "[apache-auth]\n"
            . "enabled = true\n"
            . "port    = http,https\n"
            . "logpath = %(apache_error_log)s\n"
            . "\n"
            . "[apache-badbots]\n"
            . "enabled = true\n"
            . "port    = http,https\n"
            . "logpath = %(apache_access_log)s\n"
            . "bantime = 48h\n"
            . "maxretry = 1\n"
            . "\n"
            . "[apache-botsearch]\n"
            . "enabled = true\n"
            . "port    = http,https\n"
            . "logpath = %(apache_error_log)s\n"
            . "\n"
            . "[apache-overflows]\n"
            . "enabled = true\n"
            . "port    = http,https\n"
            . "logpath = %(apache_error_log)s\n"
            . "maxretry = 2\n"
            . "\n"
            . "[recidive]\n"
            . "enabled = true\n"
            . "logpath = /var/log/fail2ban.log\n"
            . "banaction = %(banaction_allports)s\n"
            . "bantime = 1w\n"
            . "findtime = 1d\n"
            . "maxretry = 5\n"
            . "\n"
            . "; apache-modsecurity is enabled via 50-iworx-modsecurity.local when ModSec plugin is present\n";

        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            if (!is_dir(Plugin_Fail2ban_Paths::F2B_JAIL_D)) {
                @mkdir(Plugin_Fail2ban_Paths::F2B_JAIL_D, 0755, true);
            }
            // Idempotent: rewrite stock 00- file only; never touch 99 whitelist / 50 modsec bridge / toggles.
            @file_put_contents(Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL, $content);
            @chmod(Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL, 0644);
            return array('ok' => is_file(Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL), 'message' => 'stock jails written (whitelist/bridge preserved)');
        }

        $staged = Plugin_Fail2ban_Paths::STAGING_DIR . '/00-iworx-fail2ban.conf';
        @file_put_contents($staged, $content);
        $r = Plugin_Fail2ban_RootExec::run('apply-setup');
        return array(
            'ok' => !empty($r['ok']) || is_file(Plugin_Fail2ban_Paths::F2B_PLUGIN_JAIL),
            'message' => !empty($r['ok']) ? 'stock jails applied' : ($r['raw'] ?: 'need root for jail write'),
        );
    }

    public static function enableService()
    {
        $r = Plugin_Fail2ban_RootExec::run('enable');
        if (!empty($r['ok'])) {
            return array('ok' => true, 'message' => 'fail2ban enabled on boot');
        }
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $out = array();
            $code = 0;
            @exec('systemctl enable fail2ban 2>&1', $out, $code);
            return array('ok' => ($code === 0), 'message' => implode("\n", $out));
        }
        return array('ok' => true, 'message' => 'enable skipped/non-fatal');
    }

    public static function startService()
    {
        $r = Plugin_Fail2ban_RootExec::run('restart');
        if (!empty($r['ok'])) {
            return array('ok' => true, 'message' => 'fail2ban restarted');
        }
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            $out = array();
            $code = 0;
            @exec('systemctl restart fail2ban 2>&1', $out, $code);
            return array('ok' => ($code === 0), 'message' => implode("\n", $out));
        }
        return array('ok' => false, 'message' => $r['raw'] ?: 'start failed');
    }

    public static function enableIntegration()
    {
        // Ensure state path is writable before save (panel user = iworx).
        self::ensureDirs();

        $s = Plugin_Fail2ban_State::load();
        $s['fail2ban_integration'] = true;
        $s['setup_completed_at'] = gmdate('c');
        $s['notes'] = 'Integration enabled by setup.';
        $s['version'] = '0.4.5';
        $saved = Plugin_Fail2ban_State::save($s);
        return array(
            'ok' => $saved,
            'message' => $saved
                ? 'fail2ban_integration=true'
                : 'failed writing state file (check /var/lib/iworx-fail2ban/state ownership)',
        );
    }

    /**
     * Whitelist loopback + all server NIC/public IPs in Fail2Ban ignoreip.
     *
     * @return array
     */
    public static function ensureServerWhitelist()
    {
        require_once __DIR__ . '/Whitelist.php';
        require_once __DIR__ . '/ServerIps.php';
        $r = Plugin_Fail2ban_Whitelist::ensureServerIps();
        $ips = Plugin_Fail2ban_ServerIps::detectGlobalIps();
        if (!empty($r['ok'])) {
            return array(
                'ok' => true,
                'message' => 'server whitelist ok (' . implode(', ', array_merge(array('127.0.0.1/8', '::1'), $ips)) . ')',
            );
        }
        return array(
            'ok' => true, // non-fatal
            'message' => 'server whitelist deferred: ' . ($r['message'] ?? 'unknown'),
        );
    }

    /**
     * If ModSecurity plugin is installed, enable apache-modsecurity jail automatically.
     *
     * @return array
     */
    public static function bridgeModsecurity()
    {
        if (!is_dir('/usr/local/interworx/plugins/modsecurity')) {
            return array('ok' => true, 'message' => 'ModSecurity plugin not installed — skip bridge');
        }

        $content = "; Auto-enabled by InterWorx Fail2Ban ↔ ModSecurity bridge\n"
            . "[apache-modsecurity]\n"
            . "enabled = true\n"
            . "port    = http,https\n"
            . "filter  = apache-modsecurity\n"
            . "logpath = %(apache_error_log)s\n"
            . "maxretry = 3\n"
            . "findtime = 10m\n"
            . "bantime  = 1h\n";

        $dest = '/etc/fail2ban/jail.d/50-iworx-modsecurity.local';
        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @file_put_contents($dest, $content);
            @chmod($dest, 0644);
            $out = array();
            $code = 0;
            @exec('/usr/bin/fail2ban-client reload 2>&1', $out, $code);
            $s = Plugin_Fail2ban_State::load();
            $s['modsec_bridge'] = true;
            Plugin_Fail2ban_State::save($s);
            return array(
                'ok' => true,
                'message' => ($code === 0)
                    ? 'apache-modsecurity jail enabled'
                    : ('jail written; reload note: ' . implode(' ', $out)),
            );
        }

        $staged = Plugin_Fail2ban_Paths::STAGING_DIR . '/50-iworx-modsecurity.local';
        @file_put_contents($staged, $content);
        $r = Plugin_Fail2ban_RootExec::run('apply-modsec-bridge');
        $ok = !empty($r['ok']) || is_file($dest);
        if ($ok) {
            $s = Plugin_Fail2ban_State::load();
            $s['modsec_bridge'] = true;
            Plugin_Fail2ban_State::save($s);
        }
        return array(
            'ok' => true, // non-fatal for overall setup
            'message' => $ok
                ? 'apache-modsecurity jail enabled'
                : ('bridge deferred: ' . ($r['raw'] ?: 'run as root once')),
        );
    }
}
