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
.ms-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:8px}
.ms-row input[type=text]{min-width:180px;padding:6px 8px}
.ms-row button,.ms-table button{padding:4px 10px;cursor:pointer;margin-right:4px}

.ms-brand{display:inline-block;margin-left:6px;padding:1px 7px;border:1px solid #0f766e;border-radius:4px;font-size:11px;font-weight:600;letter-spacing:.06em;vertical-align:middle}
.ms-brandbar{margin:0 0 10px;font-size:13px;color:#888}
</style>
{/literal}
<div class="ms-nav">
  <a href="/nodeworx/fail2ban">Status</a>
  <a href="/nodeworx/fail2ban/jails">Jails</a>
  <a href="/nodeworx/fail2ban/banned" class="ms-active">Banned</a>
  <a href="/nodeworx/fail2ban/setup">Setup</a>
  <a href="/nodeworx/fail2ban/settings">Settings</a>
</div>
{if $result}<div class="ms-card">{if $result.ok}<span class="ms-badge ms-ok">OK</span>{else}<span class="ms-badge ms-bad">FAIL</span>{/if} {$result.message|escape}</div>{/if}
{if $safe_mode}<div class="ms-card"><span class="ms-badge ms-warn">SAFE MODE</span> Unban / whitelist locked until Setup.</div>{/if}
{if !$safe_mode}
<div class="ms-card">
  <strong>Manual unban</strong>
  <form method="post" action="/nodeworx/fail2ban/banned" class="ms-row">
    <input type="hidden" name="csrf" value="{$csrf|escape}" />
    <input type="hidden" name="f2b_op" value="unban" />
    <input type="text" name="unban_ip" placeholder="IP address" required />
    <button type="submit">Unban</button>
    <button type="submit" name="f2b_op" value="whitelist_unban" onclick="return confirm('Whitelist and unban this IP?');">Whitelist + Unban</button>
  </form>
</div>
{/if}
<table class="ms-table">
  <tr><th>IP</th><th>Jail</th><th>Action</th></tr>
  {foreach from=$banned item=b}
    <tr>
      <td>{$b.ip|escape}</td>
      <td>{$b.jail|escape}</td>
      <td>
        {if !$safe_mode}
        <form method="post" action="/nodeworx/fail2ban/banned" style="display:inline" onsubmit="return confirm('Unban {$b.ip|escape}?');">
          <input type="hidden" name="csrf" value="{$csrf|escape}" />
          <input type="hidden" name="f2b_op" value="unban" />
          <input type="hidden" name="unban_ip" value="{$b.ip|escape}" />
          <button type="submit">Unban</button>
        </form>
        <form method="post" action="/nodeworx/fail2ban/banned" style="display:inline" onsubmit="return confirm('Whitelist + unban {$b.ip|escape}?');">
          <input type="hidden" name="csrf" value="{$csrf|escape}" />
          <input type="hidden" name="f2b_op" value="whitelist_unban" />
          <input type="hidden" name="unban_ip" value="{$b.ip|escape}" />
          <button type="submit">Whitelist + Unban</button>
        </form>
        {else}<span class="ms-muted">locked</span>{/if}
      </td>
    </tr>
  {foreachelse}
    <tr><td colspan="3" class="ms-muted">No banned IPs.</td></tr>
  {/foreach}
</table>
<p class="ms-muted">Fail2Ban v{$plugin_version|escape} · by MK</p>
</div>
