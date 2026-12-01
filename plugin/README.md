# InterWorx Fail2Ban Plugin

Fail2Ban manager for InterWorx: install, jails, bans, whitelist, timings, ModSecurity/APF integration.

**Version:** `0.4.0`

## Fresh install (NodeWorx → Fail2Ban → Setup)

1. Installs Fail2Ban package if needed
2. Writes stock jails (sshd/httpd/recidive)
3. Whitelists `127.0.0.1/8`, `::1`, and all server NIC/public IPs
4. Sets `fail2ban_integration=true`
5. If ModSecurity plugin exists → enables `apache-modsecurity` jail

## Features

- Jail enable/disable
- Unban / Whitelist + Unban
- Global ignoreip whitelist (server IPs required)
- DEFAULT bantime / findtime / maxretry
- Sync whitelist → APF allow_hosts
- CSRF + confirm on destructive actions

## Install package

```bash
cd /root && tar -xzf interworx-fail2ban-0.4.0.tar.gz
bash interworx-fail2ban-0.4.0/install.sh fresh
bash /usr/local/interworx/plugins/fail2ban/bin/smoke-test.sh
```

## Smoke test

```bash
bash /usr/local/interworx/plugins/fail2ban/bin/smoke-test.sh
```
