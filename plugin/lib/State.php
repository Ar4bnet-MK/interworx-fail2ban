<?php
require_once __DIR__ . '/Paths.php';

class Plugin_Fail2ban_State
{
    public static function defaults()
    {
        return array(
            'version' => '0.2.0',
            'fail2ban_integration' => false,
            'allow_siteworx_view' => true,
            'created_at' => gmdate('c'),
            'updated_at' => gmdate('c'),
            'setup_completed_at' => null,
            'notes' => 'Read-only until Setup enables fail2ban_integration.',
        );
    }

    public static function load()
    {
        $file = Plugin_Fail2ban_Paths::STATE_FILE;
        if (!is_file($file)) {
            $data = self::defaults();
            self::save($data);
            return $data;
        }
        $data = json_decode((string)@file_get_contents($file), true);
        if (!is_array($data)) {
            $data = self::defaults();
            self::save($data);
            return $data;
        }
        return array_merge(self::defaults(), $data);
    }

    public static function save(array $data)
    {
        $dir = Plugin_Fail2ban_Paths::STATE_DIR;
        if (!is_dir($dir)) {
            @mkdir($dir, 0755, true);
        }
        // Panel runs as iworx; ensure writable when possible.
        if (is_dir($dir) && function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @chown($dir, 'iworx');
            @chgrp($dir, 'iworx');
        }
        $data['updated_at'] = gmdate('c');
        $tmp = $dir . '/plugin.json.tmp.' . getmypid();
        if (@file_put_contents($tmp, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)) === false) {
            return false;
        }
        $ok = @rename($tmp, Plugin_Fail2ban_Paths::STATE_FILE);
        if ($ok && function_exists('posix_geteuid') && posix_geteuid() === 0) {
            @chown(Plugin_Fail2ban_Paths::STATE_FILE, 'iworx');
            @chgrp(Plugin_Fail2ban_Paths::STATE_FILE, 'iworx');
            @chmod(Plugin_Fail2ban_Paths::STATE_FILE, 0644);
        }
        return $ok;
    }

    public static function integrationEnabled()
    {
        $s = self::load();
        return !empty($s['fail2ban_integration']);
    }
}
