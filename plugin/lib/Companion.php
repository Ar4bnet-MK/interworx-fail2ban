<?php
/**
 * Install / configure ModSecurity companion from Fail2Ban Setup (max security).
 */
require_once __DIR__ . '/Paths.php';
require_once __DIR__ . '/RootExec.php';

class Plugin_Fail2ban_Companion
{
    const MODSEC_DST = '/usr/local/interworx/plugins/modsecurity';

    /**
     * @return bool
     */
    public static function modsecPluginPresent()
    {
        return is_file(self::MODSEC_DST . '/plugin.ini');
    }

    /**
     * Locate an unpacked ModSecurity package directory (contains plugin/ + install.sh).
     *
     * @return string|null
     */
    public static function findModsecPackage()
    {
        $candidates = array(
            '/root/iworx-modsecurity-release/interworx-modsecurity-0.5.2',
            '/root/iworx-modsecurity-release/interworx-modsecurity-0.5.1',
            '/root/iworx-modsecurity-release/interworx-modsecurity-0.5.0',
            '/usr/local/src/interworx-modsecurity-0.5.2',
            '/usr/local/src/interworx-modsecurity-0.5.1',
            '/opt/iworx/interworx-modsecurity-0.5.2',
        );
        foreach (glob('/root/iworx-modsecurity-release/interworx-modsecurity-*') ?: array() as $d) {
            $candidates[] = $d;
        }
        foreach (glob('/usr/local/src/interworx-modsecurity-*') ?: array() as $d) {
            $candidates[] = $d;
        }
        // Sibling of this Fail2Ban plugin package (when installed from release tree)
        $sib = dirname(dirname(dirname(__DIR__))) . '/interworx-modsecurity-*';
        foreach (glob($sib) ?: array() as $d) {
            $candidates[] = $d;
        }

        $seen = array();
        foreach ($candidates as $cand) {
            $cand = rtrim((string)$cand, '/');
            if ($cand === '' || isset($seen[$cand])) {
                continue;
            }
            $seen[$cand] = true;
            if (self::isValidPackageDir($cand)) {
                return $cand;
            }
        }
        return null;
    }

    /**
     * @param string $dir
     * @return bool
     */
    public static function isValidPackageDir($dir)
    {
        return is_dir($dir . '/plugin')
            && is_file($dir . '/plugin/plugin.ini')
            && is_readable($dir . '/plugin/Plugin/Modsecurity.php');
    }

    /**
     * Can Setup offer "also install ModSecurity"?
     *
     * @return array{available:bool,present:bool,package:?string,detail:string}
     */
    public static function availability()
    {
        if (self::modsecPluginPresent()) {
            return array(
                'available' => true,
                'present' => true,
                'package' => null,
                'detail' => 'ModSecurity plugin already on disk — Setup will configure it',
            );
        }
        $pkg = self::findModsecPackage();
        if ($pkg) {
            return array(
                'available' => true,
                'present' => false,
                'package' => $pkg,
                'detail' => 'Will install from ' . $pkg,
            );
        }
        return array(
            'available' => false,
            'present' => false,
            'package' => null,
            'detail' => 'Unpack interworx-modsecurity-*.tar.gz under /root/iworx-modsecurity-release/ first',
        );
    }

    /**
     * Copy plugin files (if needed), enable InterWorx plugin, run ModSec setup.
     *
     * @param string $mode fresh|adopt
     * @return array{ok:bool,message:string,steps:array}
     */
    public static function installModsecurity($mode = 'fresh')
    {
        $mode = ($mode === 'adopt') ? 'adopt' : 'fresh';
        $steps = array();
        $ok = true;

        $avail = self::availability();
        if (!$avail['available']) {
            return array(
                'ok' => false,
                'message' => 'Cannot install ModSecurity: ' . $avail['detail'],
                'steps' => array(array('step' => 'locate_package', 'ok' => false, 'message' => $avail['detail'])),
            );
        }

        if (!self::modsecPluginPresent()) {
            $pkg = $avail['package'];
            if (!is_dir(Plugin_Fail2ban_Paths::STAGING_DIR)) {
                @mkdir(Plugin_Fail2ban_Paths::STAGING_DIR, 0755, true);
            }
            @file_put_contents(Plugin_Fail2ban_Paths::STAGING_DIR . '/companion-src.path', $pkg . "\n");
            @file_put_contents(Plugin_Fail2ban_Paths::STAGING_DIR . '/companion-mode.txt', $mode . "\n");
            $r = Plugin_Fail2ban_RootExec::run('install-companion-modsec');
            $steps[] = array(
                'step' => 'copy_modsec_plugin',
                'ok' => !empty($r['ok']) || self::modsecPluginPresent(),
                'message' => !empty($r['ok']) ? ($r['raw'] ?: 'plugin copied') : ($r['raw'] ?: $r['error'] ?? 'copy failed'),
            );
            if (empty($steps[count($steps) - 1]['ok'])) {
                return array('ok' => false, 'message' => 'Failed to copy ModSecurity plugin', 'steps' => $steps);
            }
        } else {
            $steps[] = array('step' => 'copy_modsec_plugin', 'ok' => true, 'message' => 'already present');
        }

        // Enable plugin in InterWorx (best-effort)
        $enableOut = array();
        $enableCode = 0;
        if (is_executable('/home/interworx/bin/nodeworx.pex')) {
            @exec(
                '/home/interworx/bin/nodeworx.pex -u -n -c Plugins -a edit --plugin_name modsecurity --status 1 2>&1',
                $enableOut,
                $enableCode
            );
        }
        $steps[] = array(
            'step' => 'enable_modsec_plugin',
            'ok' => true,
            'message' => $enableCode === 0 ? 'enabled' : ('enable note: ' . implode(' ', $enableOut)),
        );

        if (!is_file(self::MODSEC_DST . '/lib/Installer.php')) {
            $steps[] = array('step' => 'modsec_setup', 'ok' => false, 'message' => 'Installer.php missing after copy');
            return array('ok' => false, 'message' => 'ModSecurity plugin incomplete', 'steps' => $steps);
        }

        require_once self::MODSEC_DST . '/lib/Installer.php';
        $result = Plugin_Modsecurity_Installer::setup($mode);
        $steps[] = array(
            'step' => 'modsec_setup',
            'ok' => !empty($result['ok']),
            'message' => isset($result['message']) ? $result['message'] : '',
        );
        if (!empty($result['steps']) && is_array($result['steps'])) {
            foreach ($result['steps'] as $s) {
                $steps[] = array(
                    'step' => 'modsec:' . (isset($s['step']) ? $s['step'] : '?'),
                    'ok' => !empty($s['ok']),
                    'message' => isset($s['message']) ? $s['message'] : '',
                );
            }
        }
        $ok = !empty($result['ok']);

        return array(
            'ok' => $ok,
            'message' => $ok
                ? "ModSecurity companion installed/configured ($mode)."
                : 'ModSecurity companion setup failed.',
            'steps' => $steps,
        );
    }
}
