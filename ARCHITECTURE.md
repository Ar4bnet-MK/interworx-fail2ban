# Fail2Ban by MK — Architecture

**Sole owner / only contributor:** [Ar4bnet-MK](https://github.com/Ar4bnet-MK) (brand **MK**)  
**Latest:** v0.4.5 · Homepage: https://addons.ar4bnet.com/product/interworx-fail2ban  

Outside contributors, co-authors, and pull requests are **not accepted**. Every commit and GitHub Release must be authored solely by **Ar4bnet-MK** (`info@ar4bnet.com`).

## Role

Fail2Ban manager for InterWorx: jails, bans/unban, whitelist, APF-aware, ModSecurity bridge jail, MK branded blocked page.

## Map (this product)

```
NodeWorx → Fail2Ban by MK v0.4.5
              ├─► fail2ban service (sshd, Apache jails, recidive, …)
              ├─► iptables / netfilter enforcement
              ├─► APF allow sync from whitelist (optional)
              ├─► apache-modsecurity jail when ModSecurity by MK is present
              └─► MK blocked page
                    /usr/share/iworx-mk-security/blocked.html
                    ErrorDocument 403/406/429/503 (English)
```

## Comments

- **Strength:** Ban UX aligned with InterWorx + APF; stack companion with ModSecurity; English MK blocked page on install.
- **Risk:** Jail On/Off must reflect **live** jails, not only `*.local` (sshd visibility).
- **SEO:** Topics include interworx, fail2ban, firewall, iptables, apf, nodeworx.
- **Next:** Panel smoke-test button; recidive / bridge tuning presets.
- **Do not:** Merge outside PRs or publish with `Co-authored-by`.

## Related

- [interworx-secureworx](https://github.com/Ar4bnet-MK/interworx-secureworx) — hub / stack · v0.1.3
- [interworx-modsecurity](https://github.com/Ar4bnet-MK/interworx-modsecurity) — WAF companion · v0.5.5

## Fix notes (v0.4.5)

- Panel whitelist writes staging as `iworx`; root-owned `ignoreip.txt` leftovers are replaced safely.
- Global whitelist applies via `/etc/fail2ban/jail.d/99-iworx-whitelist.local` `[DEFAULT] ignoreip`.
