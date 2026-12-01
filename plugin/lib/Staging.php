<?php
require_once __DIR__ . '/Paths.php';

/**
 * Write files under /var/lib/iworx-fail2ban/staging as the NodeWorx (iworx) user.
 * Root-owned leftover files from setup/priv helpers must not block updates.
 */
class Plugin_Fail2ban_Staging
{
    /**
     * @param string $path Absolute path under staging (or any path we manage).
     * @param string $content
     * @return bool
     */
    public static function writeFile($path, $content)
    {
        $dir = dirname($path);
        if (!is_dir($dir)) {
            if (!@mkdir($dir, 0755, true) && !is_dir($dir)) {
                return false;
            }
        }

        // Directory is iworx-owned: unlink root-owned non-writable leftovers, then rewrite.
        if (is_file($path) && !is_writable($path)) {
            @unlink($path);
        }

        $tmp = $path . '.tmp.' . getmypid();
        if (@file_put_contents($tmp, $content) === false) {
            // Fallback: direct write after unlink
            @unlink($tmp);
            if (@file_put_contents($path, $content) === false) {
                return false;
            }
            @chmod($path, 0664);
            return true;
        }

        if (!@rename($tmp, $path)) {
            @unlink($path);
            if (!@rename($tmp, $path)) {
                @unlink($tmp);
                return false;
            }
        }
        @chmod($path, 0664);
        return true;
    }

    /**
     * Ensure state/staging trees are present for the panel user.
     *
     * @return void
     */
    public static function ensureDirs()
    {
        foreach (array(
            Plugin_Fail2ban_Paths::STATE_DIR,
            Plugin_Fail2ban_Paths::STAGING_DIR,
        ) as $dir) {
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
        }
    }
}
