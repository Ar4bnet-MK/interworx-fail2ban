<?php
/**
 * Detect this host's loopback + global (public/server) IP addresses.
 */
class Plugin_Fail2ban_ServerIps
{
    /**
     * Always-protected entries: loopback + every global address on the NICs.
     *
     * @return string[]
     */
    public static function protectedEntries()
    {
        $out = array('127.0.0.1/8', '::1');
        foreach (self::detectGlobalIps() as $ip) {
            if (!in_array($ip, $out, true)) {
                $out[] = $ip;
            }
        }
        return $out;
    }

    /**
     * @return string[] bare IPs (no CIDR suffix)
     */
    public static function detectGlobalIps()
    {
        $found = array();

        $cmds = array(
            "ip -4 -o addr show scope global 2>/dev/null | awk '{print \$4}'",
            "ip -6 -o addr show scope global 2>/dev/null | awk '{print \$4}'",
            'hostname -I 2>/dev/null',
        );
        foreach ($cmds as $cmd) {
            $out = array();
            @exec($cmd, $out);
            foreach ($out as $line) {
                foreach (preg_split('/\s+/', trim($line)) as $token) {
                    $ip = self::normalizeToken($token);
                    if ($ip !== null && !in_array($ip, $found, true)) {
                        $found[] = $ip;
                    }
                }
            }
        }

        return $found;
    }

    /**
     * @param string $token
     * @return string|null
     */
    private static function normalizeToken($token)
    {
        $token = trim($token);
        if ($token === '') {
            return null;
        }
        // Strip /cidr
        if (strpos($token, '/') !== false) {
            $token = explode('/', $token, 2)[0];
        }
        // Strip zone id (fe80::1%eth0)
        if (strpos($token, '%') !== false) {
            $token = explode('%', $token, 2)[0];
        }
        if (!filter_var($token, FILTER_VALIDATE_IP)) {
            return null;
        }
        // Skip loopback (covered by always entries) and link-local
        if (filter_var($token, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            return $token; // public
        }
        // Keep private/global NIC addresses too (additional server IPs on LAN/VPC)
        if (strpos($token, '127.') === 0 || $token === '::1') {
            return null;
        }
        if (stripos($token, 'fe80:') === 0) {
            return null;
        }
        return $token;
    }
}
