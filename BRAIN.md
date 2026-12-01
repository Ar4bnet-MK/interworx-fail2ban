# Fail2Ban by MK — Brain plan

**Sole owner / only contributor:** [Ar4bnet-MK](https://github.com/Ar4bnet-MK) (brand **MK**)  
Outside contributors, co-authors, and pull requests are **not accepted**. Every commit and GitHub Release must be authored solely by **Ar4bnet-MK**.

## Role

Fail2Ban manager for InterWorx: jails, bans/unban, whitelist, APF-aware, ModSecurity bridge jail.

## Map (this product)

```
NodeWorx → Fail2Ban by MK
              ├─► fail2ban service (sshd, Apache jails, recidive, …)
              ├─► iptables / netfilter enforcement
              ├─► APF allow sync from whitelist (optional)
              └─► apache-modsecurity jail when ModSecurity by MK is present
```

## Comments

- **Strength:** Ban UX aligned with InterWorx + APF reality; companion stack with ModSecurity.
- **Risk:** Jail On/Off must reflect **live** jails, not only `*.local` files (sshd visibility).
- **Do not:** Merge outside PRs or publish with `Co-authored-by` (blocks sole-contributor branding).

## Related

- [interworx-secureworx](https://github.com/Ar4bnet-MK/interworx-secureworx) — hub / stack install
- [interworx-modsecurity](https://github.com/Ar4bnet-MK/interworx-modsecurity) — WAF companion
