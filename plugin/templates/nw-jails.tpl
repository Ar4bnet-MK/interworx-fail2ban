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
.ms-table{width:100%;border-collapse:collapse;margin-top:12px}
.ms-table th,.ms-table td{border-bottom:1px solid #444;padding:8px;text-align:left;font-size:13px}
button{padding:4px 10px;cursor:pointer}

.ms-brand{display:inline-block;margin-left:6px;padding:1px 7px;border:1px solid #0f766e;border-radius:4px;font-size:11px;font-weight:600;letter-spacing:.06em;vertical-align:middle}
.ms-brandbar{margin:0 0 10px;font-size:13px;color:#888}
</style>
{/literal}
<div class="ms-nav">
  <a href="/nodeworx/fail2ban">Status</a>
  <a href="/nodeworx/fail2ban/jails" class="ms-active">Jails</a>
  <a href="/nodeworx/fail2ban/banned">Banned</a>
  <a href="/nodeworx/fail2ban/setup">Setup</a>
  <a href="/nodeworx/fail2ban/settings">Settings</a>
</div>
{if $result}<div class="ms-card">{if $result.ok}<span class="ms-badge ms-ok">OK</span>{else}<span class="ms-badge ms-bad">FAIL</span>{/if} {$result.message|escape}</div>{/if}
{if $safe_mode}<div class="ms-card"><span class="ms-badge ms-warn">SAFE MODE</span> Jail toggles locked until Setup.</div>{/if}
<table class="ms-table">
  <tr><th>Jail</th><th>Status</th><th>Currently banned</th><th>Total banned</th><th>Action</th></tr>
  {foreach from=$jails item=j}
    <tr>
      <td>{$j.name|escape}</td>
      <td>{if $j.enabled}<span class="ms-badge ms-ok">On</span>{else}<span class="ms-badge ms-warn">Off</span>{/if}</td>
      <td>{$j.currently_banned|escape}</td>
      <td>{$j.total_banned|escape}</td>
      <td>
        {if !$safe_mode}
          {if $j.enabled}
          <form method="post" action="/nodeworx/fail2ban/jails" style="display:inline" onsubmit="return confirm('Disable jail {$j.name|escape}?');">
            <input type="hidden" name="csrf" value="{$csrf|escape}" />
            <input type="hidden" name="f2b_op" value="jail_off" />
            <input type="hidden" name="jail" value="{$j.name|escape}" />
            <button type="submit">Disable</button>
          </form>
          {else}
          <form method="post" action="/nodeworx/fail2ban/jails" style="display:inline">
            <input type="hidden" name="csrf" value="{$csrf|escape}" />
            <input type="hidden" name="f2b_op" value="jail_on" />
            <input type="hidden" name="jail" value="{$j.name|escape}" />
            <button type="submit">Enable</button>
          </form>
          {/if}
        {else}<span class="ms-muted">locked</span>{/if}
      </td>
    </tr>
  {foreachelse}
    <tr><td colspan="5" class="ms-muted">No jails found.</td></tr>
  {/foreach}
</table>
<p class="ms-muted">Fail2Ban v{$plugin_version|escape} · by MK</p>
</div>
