# Fail2Ban by MK (InterWorx)

**Author / Owner:** [Ar4bnet-MK](https://github.com/Ar4bnet-MK) (MK)  
**Version:** 0.4.5  
**Platform:** InterWorx 8 (NodeWorx / SiteWorx)

[![Release](https://img.shields.io/github/v/release/Ar4bnet-MK/interworx-fail2ban?style=flat-square)](https://github.com/Ar4bnet-MK/interworx-fail2ban/releases)
[![License](https://img.shields.io/badge/license-Proprietary-blue?style=flat-square)](LICENSE)
[![Owner](https://img.shields.io/badge/owner-Ar4bnet--MK_only-0f766e?style=flat-square)](https://github.com/Ar4bnet-MK)
[![Website](https://img.shields.io/badge/addons-ar4bnet.com-111827?style=flat-square)](https://addons.ar4bnet.com)

Fail2Ban manager for InterWorx: install, stock jails, bans/unban, global whitelist, jail toggles, APF-aware, ModSecurity bridge.

> Maintained **only** by **Ar4bnet-MK**. This project does **not** accept outside contributors or pull requests.

---

## System map

Part of the **MK InterWorx** stack: SecureWorx (hub) → ModSecurity (WAF) + Fail2Ban (bans) → Apache/CRS, bridge jail, MK blocked page, iptables.

![MK InterWorx system map](docs/assets/system-map.png)

```mermaid
flowchart TB
  OP["Operator<br/><small>NodeWorx / root</small>"]
  SW["SecureWorx by MK<br/><small>hub · v0.2.0</small>"]
  MS["ModSecurity by MK<br/><small>WAF · v0.5.4</small>"]
  F2B["Fail2Ban by MK<br/><small>bans · v0.4.5</small>"]
  AP["Apache + ModSec"]
  CRS["OWASP CRS"]
  BR["apache-modsecurity<br/><small>bridge jail</small>"]
  APF["APF optional"]
  BL["MK blocked page<br/><small>403/406/429/503 EN</small>"]
  SVC["fail2ban service"]
  IPT["iptables / netfilter"]

  OP --> SW
  SW --> MS
  SW --> F2B
  MS --> AP
  MS --> CRS
  MS --> BR
  MS --> BL
  F2B --> SVC
  F2B --> BR
  F2B --> BL
  F2B --> APF
  AP --> BL
  BR --> SVC
  SVC --> IPT
  APF --> IPT
```

---

## Screenshot

![Fail2Ban by MK](docs/assets/fail2ban.png)

---

## Features

- Fresh / Adopt setup with auto server-IP whitelist (loopback + NIC/public IPs)
- Stock jails: `sshd`, Apache auth/bots/overflows, `recidive`
- Ban list + unban + whitelist+unban
- Per-jail On/Off + default bantime/findtime/maxretry
- Optional APF allow sync from whitelist
- Auto `apache-modsecurity` jail when ModSecurity by MK is present
- Optional stack install: Fail2Ban + ModSecurity together

---

## Quick install

```bash
git clone https://github.com/Ar4bnet-MK/interworx-fail2ban.git
cd interworx-fail2ban
./install.sh fresh
```

### Maximum security (also install ModSecurity by MK)

```bash
./install.sh stack
# or:
./install.sh fresh --with-modsecurity ../interworx-modsecurity
```

---

## Install from release tarball

```bash
curl -L -o interworx-fail2ban.tar.gz \
  https://github.com/Ar4bnet-MK/interworx-fail2ban/releases/latest/download/interworx-fail2ban-0.4.5.tar.gz
tar -xzf interworx-fail2ban.tar.gz
cd interworx-fail2ban-0.4.5
./install.sh fresh
```

---

## After install

1. Open **NodeWorx → Server → Fail2Ban by MK**
2. Check **Jails**, **Banned**, **Settings**
3. Confirm SSH (`sshd`) jail is On

Full steps: see [INSTALL.md](INSTALL.md).

---

## Related projects (same author)

| Repo | Role |
|------|------|
| [interworx-secureworx](https://github.com/Ar4bnet-MK/interworx-secureworx) | Security hub — install both + On/Off dashboard |
| [interworx-modsecurity](https://github.com/Ar4bnet-MK/interworx-modsecurity) | ModSecurity WAF manager |

---

## Ownership

Copyright © 2026 **Ar4bnet-MK (MK)**. All rights reserved.  
See [LICENSE](LICENSE). Outside contributions are not accepted.

---

## Branded blocked page

Installers deploy an MK security page at `/usr/share/iworx-mk-security/blocked.html` and configure Apache `ErrorDocument` for **403 / 406 / 429 / 503** (replacing the AlmaLinux default test page). Links: [InterWorx stack](https://addons.ar4bnet.com/platform/interworx) · [GitHub](https://github.com/Ar4bnet-MK).
