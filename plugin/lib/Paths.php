<?php
/**
 * Paths for InterWorx Fail2Ban plugin.
 */

class Plugin_Fail2ban_Paths
{
    const PLUGIN_DIR = '/usr/local/interworx/plugins/fail2ban';
    const STATE_DIR = '/var/lib/iworx-fail2ban/state';
    const STATE_FILE = '/var/lib/iworx-fail2ban/state/plugin.json';
    const STAGING_DIR = '/var/lib/iworx-fail2ban/staging';

    const PRIV = '/usr/local/interworx/plugins/fail2ban/bin/f2b-priv';
    const SUDOERS = '/etc/sudoers.d/iworx-fail2ban';

    const F2B_DIR = '/etc/fail2ban';
    const F2B_LOCAL = '/etc/fail2ban/jail.local';
    const F2B_JAIL_D = '/etc/fail2ban/jail.d';
    const F2B_PLUGIN_JAIL = '/etc/fail2ban/jail.d/00-iworx-fail2ban.conf';
    /** User/global whitelist — separate so Fresh setup does not wipe it. */
    const F2B_WHITELIST = '/etc/fail2ban/jail.d/99-iworx-whitelist.local';
    const F2B_CLIENT = '/usr/bin/fail2ban-client';
    const IGNOREIP_STAGING = '/var/lib/iworx-fail2ban/staging/ignoreip.txt';
}
