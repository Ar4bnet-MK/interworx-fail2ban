#!/bin/bash
# Fail2Ban plugin smoke test (run as root after install).
set -euo pipefail
P=/usr/local/interworx/plugins/fail2ban
echo "== f2b smoke =="
test -x "$P/bin/f2b-priv"
test -x "$P/bin/f2b-ctl"
php "$P/bin/f2b-ctl" status >/tmp/f2b-status.json
php -r '$j=json_decode(file_get_contents("/tmp/f2b-status.json"),true); exit(!empty($j["fail2ban_integration"])?0:1);'
php "$P/bin/f2b-ctl" whitelist list >/tmp/f2b-wl.json
php -r '$j=json_decode(file_get_contents("/tmp/f2b-wl.json"),true); $e=$j["entries"]; exit((in_array("127.0.0.1/8",$e)||in_array("127.0.0.1",$e))?0:1);'
fail2ban-client ping | grep -qi pong
echo "OK fail2ban smoke"
