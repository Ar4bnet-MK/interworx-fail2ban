<div class="ms-wrap">
{literal}
<style>
.ms-wrap{font-family:inherit}
.ms-nav{display:flex;flex-wrap:wrap;gap:8px;margin:0 0 14px}
.ms-nav a{padding:6px 10px;border:1px solid #555;border-radius:4px;text-decoration:none}
.ms-nav a.ms-active{background:#2b6cb0;border-color:#2b6cb0;color:#fff}
.ms-badge{display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px}
.ms-ok{background:#e6f4ea;color:#137333}
.ms-bad{background:#fce8e6;color:#c5221f}
.ms-warn{background:#fef7e0;color:#b06000}
.ms-muted{color:#888;font-size:12px}
.ms-card{border:1px solid #444;padding:12px;margin:10px 0;background:rgba(255,255,255,.04)}
.ms-table{width:100%;border-collapse:collapse;margin-top:12px}
.ms-table th,.ms-table td{border-bottom:1px solid #444;padding:8px;text-align:left;font-size:13px}
.ms-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(150px,1fr));gap:10px}
.ms-kpi{border:1px solid #444;padding:10px;border-radius:4px}
.ms-kpi .v{font-size:18px;font-weight:600;margin-top:4px}
.ms-code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px}
.ms-check{margin:12px 0;padding:10px;border:1px solid #2b6cb0;background:rgba(43,108,176,.12)}
button{padding:8px 12px;cursor:pointer;margin-right:8px;margin-top:8px}

.ms-brand{display:inline-block;margin-left:6px;padding:1px 7px;border:1px solid #0f766e;border-radius:4px;font-size:11px;font-weight:600;letter-spacing:.06em;vertical-align:middle}
.ms-brandbar{margin:0 0 10px;font-size:13px;color:#888}
</style>
{/literal}
<div class="ms-nav">
  <a href="/nodeworx/fail2ban">Status</a>
  <a href="/nodeworx/fail2ban/jails">Jails</a>
  <a href="/nodeworx/fail2ban/banned">Banned</a>
  <a href="/nodeworx/fail2ban/setup" class="ms-active">Setup</a>
  <a href="/nodeworx/fail2ban/settings">Settings</a>
</div>

<div class="ms-card">
  <strong>Pre-install checklist</strong>
  <p class="ms-muted">Review this before Fresh/Adopt. Server IPs are whitelisted <b>automatically</b> during Setup (loopback + all NIC/public IPs).</p>
  <table class="ms-table">
    <tr><th>Check</th><th>Status</th><th>Detail</th></tr>
    {foreach from=$preflight.items item=i}
    <tr>
      <td>{$i.label|escape}{if $i.required} *{/if}</td>
      <td>{if $i.ok}<span class="ms-badge ms-ok">OK</span>{else}<span class="ms-badge ms-warn">Note</span>{/if}</td>
      <td class="ms-muted">{$i.detail|escape}</td>
    </tr>
    {/foreach}
  </table>
  <p class="ms-muted"><b>Auto-whitelist:</b> <span class="ms-code">{foreach from=$preflight.server_ips item=ip name=ips}{$ip|escape}{if !$smarty.foreach.ips.last}, {/if}{/foreach}</span></p>
  {foreach from=$preflight.notes item=n}
  <p class="ms-muted">• {$n|escape}</p>
  {/foreach}
</div>

<div class="ms-card">
  <strong>Install / Configure Fail2Ban</strong>
  <p class="ms-muted">Fresh = install package + stock jails. Adopt = keep package, apply plugin jails + integrate.</p>
</div>

<div class="ms-grid">
  <div class="ms-kpi"><div class="ms-muted">Installed</div><div class="v">{if $detect.installed}<span class="ms-badge ms-ok">Yes</span>{else}<span class="ms-badge ms-bad">No</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Running</div><div class="v">{if $detect.running}<span class="ms-badge ms-ok">Yes</span>{else}<span class="ms-badge ms-warn">No</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Integration</div><div class="v">{if $detect.fail2ban_integration}<span class="ms-badge ms-ok">On</span>{else}<span class="ms-badge ms-warn">Off</span>{/if}</div></div>
  <div class="ms-kpi"><div class="ms-muted">Recommended</div><div class="v">{$detect.recommended_mode|escape}</div></div>
  <div class="ms-kpi"><div class="ms-muted">ModSecurity</div><div class="v">{if $companion.present}<span class="ms-badge ms-ok">Present</span>{elseif $companion.available}<span class="ms-badge ms-warn">Package ready</span>{else}<span class="ms-badge ms-bad">Missing</span>{/if}</div></div>
</div>

<form method="post" action="/nodeworx/fail2ban/setup" onsubmit="var c=this.with_modsecurity; var both=c&&c.checked; return confirm(both ? 'Install/configure Fail2Ban AND ModSecurity? Server IPs will be auto-whitelisted.' : 'Run Fail2Ban setup? Server IPs will be auto-whitelisted.');">
  <input type="hidden" name="csrf" value="{$csrf|escape}" />
  <div class="ms-check">
    <label>
      <input type="checkbox" name="with_modsecurity" value="1"{if $companion.available} checked="checked"{/if}{if !$companion.available} disabled="disabled"{/if} />
      <strong>Also install &amp; configure ModSecurity</strong> (maximum security — WAF + bans)
    </label>
    <p class="ms-muted">{$companion.detail|escape}</p>
  </div>
  <button type="submit" name="setup_mode" value="fresh">Fresh install &amp; Configure</button>
  <button type="submit" name="setup_mode" value="adopt">Adopt existing &amp; Integrate</button>
</form>

{if $result}
<div class="ms-card">
  {if $result.ok}<span class="ms-badge ms-ok">SUCCESS</span>{else}<span class="ms-badge ms-bad">FAILED</span>{/if}
  {$result.message|escape}
  <table class="ms-table">
    <tr><th>Step</th><th>OK</th><th>Message</th></tr>
    {foreach from=$result.steps item=s}
      <tr><td>{$s.step|escape}</td><td>{if $s.ok}<span class="ms-badge ms-ok">yes</span>{else}<span class="ms-badge ms-bad">no</span>{/if}</td><td class="ms-muted">{$s.message|escape}</td></tr>
    {/foreach}
  </table>
</div>
{/if}
<p class="ms-muted">Fail2Ban v{$plugin_version|escape} · by MK</p>
</div>
