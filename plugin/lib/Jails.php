<?php
require_once __DIR__ . '/RootExec.php';
require_once __DIR__ . '/Status.php';
require_once __DIR__ . '/State.php';

class Plugin_Fail2ban_Jails
{
    /**
     * @return array
     */
    public static function listDetailed()
    {
        $out = array();
        foreach (Plugin_Fail2ban_Status::jailNames() as $jail) {
            $out[] = self::describe($jail);
        }
        return $out;
    }

    /**
     * @param string $jail
     * @return array
     */
    public static function describe($jail)
    {
        $r = Plugin_Fail2ban_RootExec::run('baninfo:' . $jail);
        $banned = array();
        $currently = 0;
        $total = 0;
        if (!empty($r['raw'])) {
            if (preg_match('/Currently banned:\s*(\d+)/i', $r['raw'], $m)) {
                $currently = (int)$m[1];
            }
            if (preg_match('/Total banned:\s*(\d+)/i', $r['raw'], $m)) {
                $total = (int)$m[1];
            }
            if (preg_match('/Banned IP list:\s*(.*)$/im', $r['raw'], $m)) {
                $list = trim($m[1]);
                if ($list !== '') {
                    $banned = preg_split('/\s+/', $list);
                }
            }
        }
        return array(
            'name' => $jail,
            'currently_banned' => $currently,
            'total_banned' => $total,
            'banned_ips' => $banned,
            'raw' => $r['raw'],
        );
    }

    /**
     * Flatten banned IPs across jails.
     *
     * @return array
     */
    public static function allBanned()
    {
        $rows = array();
        foreach (self::listDetailed() as $jail) {
            foreach ($jail['banned_ips'] as $ip) {
                $rows[] = array(
                    'ip' => $ip,
                    'jail' => $jail['name'],
                );
            }
        }
        return $rows;
    }

    /**
     * @param string $ip
     * @return array
     */
    public static function unban($ip)
    {
        $ip = trim($ip);
        if (!filter_var($ip, FILTER_VALIDATE_IP)) {
            return array('ok' => false, 'message' => 'Invalid IP');
        }
        if (!Plugin_Fail2ban_State::integrationEnabled()) {
            return array('ok' => false, 'message' => 'Refused: fail2ban_integration is false');
        }
        $r = Plugin_Fail2ban_RootExec::run('unban:' . $ip);
        return array(
            'ok' => !empty($r['ok']),
            'message' => $r['raw'] !== '' ? $r['raw'] : ($r['error'] ?? 'unban finished'),
            'method' => $r['method'],
        );
    }
}
