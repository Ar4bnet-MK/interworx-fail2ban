<?php
/**
 * Privileged runner for Fail2Ban plugin probes/actions.
 */

require_once __DIR__ . '/Paths.php';

class Plugin_Fail2ban_RootExec
{
    /**
     * @param string $cmd alias or full command
     * @return array{ok:bool,output:array,raw:string,method:string,error?:string}
     */
    public static function run($cmd)
    {
        $cmd = trim((string)$cmd);
        if ($cmd === '') {
            return self::fail('none', 'Empty command');
        }

        $priv = self::mapToPriv($cmd);

        if (class_exists('Command')) {
            $full = $priv ? (Plugin_Fail2ban_Paths::PRIV . ' ' . $priv) : $cmd;
            $result = self::viaCommand($full);
            if ($result !== null) {
                return $result;
            }
        }

        if ($priv && is_executable(Plugin_Fail2ban_Paths::PRIV)) {
            $sudo = self::viaSudoPriv($priv);
            if ($sudo !== null) {
                return $sudo;
            }
        }

        if (function_exists('posix_geteuid') && posix_geteuid() === 0) {
            if ($priv) {
                $output = array();
                $code = 0;
                @exec(escapeshellarg(Plugin_Fail2ban_Paths::PRIV) . ' ' . escapeshellarg($priv) . ' 2>&1', $output, $code);
                return array(
                    'ok' => ($code === 0),
                    'output' => $output,
                    'raw' => implode("\n", $output),
                    'method' => 'root-priv',
                );
            }
            $output = array();
            $code = 0;
            @exec($cmd . ' 2>&1', $output, $code);
            return array(
                'ok' => ($code === 0),
                'output' => $output,
                'raw' => implode("\n", $output),
                'method' => 'root-exec',
            );
        }

        return self::fail('unavailable', 'No privileged execution path available');
    }

    private static function mapToPriv($cmd)
    {
        $allowed = array(
            'status', 'ping', 'jails', 'banned', 'reload', 'restart',
            'install-packages', 'apply-setup', 'apply-whitelist', 'apply-modsec-bridge',
            'apply-jail-config', 'apply-apf-allow', 'install-companion-modsec',
            'start', 'enable',
        );
        if (in_array($cmd, $allowed, true)) {
            return $cmd;
        }
        // unban:<ip>
        if (preg_match('/^unban:[0-9a-fA-F\.:]+$/', $cmd)) {
            return $cmd;
        }
        // baninfo:<jail>
        if (preg_match('/^baninfo:[A-Za-z0-9_-]+$/', $cmd)) {
            return $cmd;
        }
        return null;
    }

    private static function viaCommand($fullCmd)
    {
        try {
            $Cmd = new Command($fullCmd);
            if (method_exists($Cmd, 'runAsRoot')) {
                $Cmd->runAsRoot();
            }
            if (method_exists($Cmd, 'exec')) {
                $Cmd->exec();
            }
            $output = method_exists($Cmd, 'getOutput') ? (array)$Cmd->getOutput() : array();
            $ok = method_exists($Cmd, 'wasSuccessful') ? (bool)$Cmd->wasSuccessful() : true;
            return array(
                'ok' => $ok,
                'output' => $output,
                'raw' => implode("\n", $output),
                'method' => 'iworx-command',
            );
        } catch (Exception $e) {
            try {
                $Cmd = new Command();
                if (method_exists($Cmd, 'runAsRoot')) {
                    $Cmd->runAsRoot();
                }
                if (method_exists($Cmd, 'setCmd')) {
                    $Cmd->setCmd($fullCmd);
                }
                if (method_exists($Cmd, 'exec')) {
                    $Cmd->exec();
                }
                $output = method_exists($Cmd, 'getOutput') ? (array)$Cmd->getOutput() : array();
                $ok = method_exists($Cmd, 'wasSuccessful') ? (bool)$Cmd->wasSuccessful() : true;
                return array(
                    'ok' => $ok,
                    'output' => $output,
                    'raw' => implode("\n", $output),
                    'method' => 'iworx-command-setcmd',
                );
            } catch (Exception $e2) {
                return null;
            }
        }
    }

    private static function viaSudoPriv($priv)
    {
        $output = array();
        $code = 0;
        // priv may contain "unban:1.2.3.4" — pass as single arg
        @exec('sudo -n ' . escapeshellarg(Plugin_Fail2ban_Paths::PRIV) . ' ' . escapeshellarg($priv) . ' 2>&1', $output, $code);
        $raw = implode("\n", $output);
        if (stripos($raw, 'a password is required') !== false) {
            return null;
        }
        return array(
            'ok' => ($code === 0),
            'output' => $output,
            'raw' => $raw,
            'method' => 'sudo-priv',
        );
    }

    private static function fail($method, $error)
    {
        return array(
            'ok' => false,
            'output' => array(),
            'raw' => '',
            'method' => $method,
            'error' => $error,
        );
    }
}
