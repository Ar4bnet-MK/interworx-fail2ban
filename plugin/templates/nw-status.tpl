<div class="ms-wrap">
{literal}
<style>
.ms-wrap{font-family:inherit}
.ms-nav{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.ms-nav a{padding:6px 10px;border:1px solid #555;border-radius:4px;text-decoration:none}
.ms-nav a.ms-active{background:#2b6cb0;border-color:#2b6cb0;color:#fff}
.ms-badge{display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px}
.ms-ok{background:#e6f4ea;color:#137333}
.ms-warn{background:#fef7e0;color:#b06000}
.ms-bad{background:#fce8e6;color:#c5221f}
.ms-muted{color:#888;font-size:12px}
.ms-card{border:1px solid #444;padding:12px;margin:10px 0;background:rgba(255,255,255,.04)}
.ms-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
.ms-kpi{border:1px solid #444;padding:10px;border-radius:4px}
.ms-kpi .v{font-size:18px;font-weight:600;margin-top:4px}
.ms-table{width:100%;border-collapse:collapse;margin-top:12px}
.ms-table th,.ms-table td{border-bottom:1px solid #444;padding:8px;text-align:left;font-size:13px}

.ms-brand{display:inline-block;margin-left:6px;padding:1px 7px;border:1px solid #0f766e;border-radius:4px;font-size:11px;font-weight:600;letter-spacing:.06em;vertical-align:middle}
.ms-brandbar{margin:0 0 10px;font-size:13px;color:#888}
</style>
{/literal}
<div class="ms-nav">
  <a href="/nodeworx/fail2ban" class="ms-active">Status</a>
  <a href="/nodeworx/fail2ban/jails">Jails</a>
  <a href="/nodeworx/fail2ban/banned">Banned</a>
  <a href="/nodeworx/fail2ban/setup">Setup</a>
  <a href="/nodeworx/fail2ban/settings">Settings</a>
</div>

{if $safe_mode}
<div class="ms-card"><span class="ms-badge ms-warn">SAFE MODE</span> Run Setup to install/configure Fail2Ban.</div>
{/if}

<div class="ms-grid">
  <div class="ms-kpi"><div class="ms-muted">Package</div><div class="v">{if $status.installed}<span class="ms-badge ms-ok">Installed</span>{else}<span class="ms-badge ms-bad">Missing</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Service</div><div class="v">{if $status.running}<span class="ms-badge ms-ok">Running</span>{else}<span class="ms-badge ms-warn">Stopped</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Jails</div><div class="v">{$status.jail_count|escape}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Integration</div><div class="v">{if $status.fail2ban_integration}<span class="ms-badge ms-ok">On</span>{else}<span class="ms-badge ms-warn">Off</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">APF</div><div class="v">{if $status.apf_active}<span class="ms-badge ms-ok">Active</span>{else}<span class="ms-badge ms-warn">Off</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Ban backend</div><div class="v">{$status.backend|escape}</div></div>
</div>

{if $status.warnings|@count}
<div class="ms-card"><strong>Warnings</strong><ul>{foreach from=$status.warnings item=w}<li>{$w|escape}</li>{/foreach}</ul></div>
{/if}

<table class="ms-table">
  <tr><th>Package</th><td>{$status.package|escape}</td></tr>
</table>
<p class="ms-muted">Fail2Ban v{$plugin_version|escape} · by MK</p>
</div>
