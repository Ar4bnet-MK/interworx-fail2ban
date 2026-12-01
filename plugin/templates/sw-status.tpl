{literal}
<style>
.ms-wrap{font-family:inherit}
.ms-badge{display:inline-block;padding:2px 8px;border-radius:4px;font-size:12px}
.ms-ok{background:#e6f4ea;color:#137333}
.ms-warn{background:#fef7e0;color:#b06000}
.ms-muted{color:#888;font-size:12px}
.ms-table{width:100%;border-collapse:collapse;margin-top:12px}
.ms-table th,.ms-table td{border-bottom:1px solid #444;padding:8px;text-align:left;font-size:13px}
.ms-card{border:1px solid #444;padding:12px;margin:10px 0;background:rgba(255,255,255,.04)}

.ms-brand{display:inline-block;margin-left:6px;padding:1px 7px;border:1px solid #0f766e;border-radius:4px;font-size:11px;font-weight:600;letter-spacing:.06em;vertical-align:middle}
.ms-brandbar{margin:0 0 10px;font-size:13px;color:#888}
</style>
{/literal}
<div class="ms-wrap">
  <p>Fail2Ban: {if $status.running}<span class="ms-badge ms-ok">Running</span>{else}<span class="ms-badge ms-warn">Not running</span>{/if}</p>
  {if $safe_mode}<div class="ms-card"><span class="ms-badge ms-warn">SAFE MODE</span> Status only.</div>{/if}
  <table class="ms-table">
    <tr><th>IP</th><th>Jail</th></tr>
    {foreach from=$banned item=b}
      <tr><td>{$b.ip|escape}</td><td>{$b.jail|escape}</td></tr>
    {foreachelse}
      <tr><td colspan="2" class="ms-muted">No banned IPs visible.</td></tr>
    {/foreach}
  </table>
  <p class="ms-muted">Fail2Ban v{$plugin_version|escape} · by MK</p>
</div>
