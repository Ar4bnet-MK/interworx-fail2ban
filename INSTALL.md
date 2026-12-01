# Install — Fail2Ban by MK

**Owner:** Ar4bnet-MK (MK)  
**Requires:** root shell on InterWorx 8; works with APF (iptables banactions)

## 1. Get the package

### Option A — Git clone

```bash
cd /root
git clone https://github.com/Ar4bnet-MK/interworx-fail2ban.git
cd interworx-fail2ban
```

### Option B — Release tarball

```bash
mkdir -p /root/iworx-fail2ban-release
cd /root/iworx-fail2ban-release
curl -L -O https://github.com/Ar4bnet-MK/interworx-fail2ban/releases/latest/download/interworx-fail2ban-0.4.3.tar.gz
tar -xzf interworx-fail2ban-0.4.3.tar.gz
cd interworx-fail2ban-0.4.3
```

## 2. Run installer

| Mode | Command | When to use |
|------|---------|-------------|
| Fresh | `./install.sh fresh` | Install fail2ban package + stock jails + integrate |
| Adopt | `./install.sh adopt` | fail2ban already present; apply plugin jails |
| Plugin only | `./install.sh plugin-only` | Files only; finish in NodeWorx Setup |
| Stack | `./install.sh stack` | Also install **ModSecurity by MK** |

```bash
chmod +x install.sh
./install.sh fresh
```

## 3. Verify

```bash
fail2ban-client status
fail2ban-client status sshd
```

In NodeWorx: **Fail2Ban by MK → Jails / Banned / Settings**.

## 4. Notes with APF

InterWorx APF can stay active. This plugin uses **iptables** banactions alongside APF. Optional: Settings → sync whitelist into APF allow hosts.

## Ownership

Sole maintainer: **Ar4bnet-MK**. No third-party contributions.
