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
.ms-code{font-family:ui-monospace,Menlo,Consolas,monospace;font-size:12px}
.ms-row{display:flex;flex-wrap:wrap;gap:8px;align-items:center;margin-top:8px}
.ms-row input[type=text]{min-width:220px;padding:6px 8px}
.ms-row button,.ms-table button{padding:4px 10px;cursor:pointer}

.ms-brand{display:inline-block;margin-left:6px;padding:1px 7px;border:1px solid #0f766e;border-radius:4px;font-size:11px;font-weight:600;letter-spacing:.06em;vertical-align:middle}
.ms-brandbar{margin:0 0 10px;font-size:13px;color:#888}
</style>
{/literal}
<div class="ms-nav">
  <a href="/nodeworx/fail2ban">Status</a>
  <a href="/nodeworx/fail2ban/jails">Jails</a>
  <a href="/nodeworx/fail2ban/banned">Banned</a>
  <a href="/nodeworx/fail2ban/setup">Setup</a>
  <a href="/nodeworx/fail2ban/settings" class="ms-active">Settings</a>
</div>

{if $result}
<div class="ms-card">{if $result.ok}<span class="ms-badge ms-ok">OK</span>{else}<span class="ms-badge ms-bad">FAIL</span>{/if} {$result.message|escape}</div>
{/if}

{if $safe_mode}
<div class="ms-card"><span class="ms-badge ms-warn">SAFE MODE</span> Run Setup and enable integration before changing whitelist or unban.</div>
{/if}

<div class="ms-card">
  <strong>Global whitelist</strong>
  <p class="ms-muted">Always includes <span class="ms-code">127.0.0.1/8</span>, <span class="ms-code">::1</span>, and every server NIC/public IP. Extra IPs/CIDRs never banned by any jail. File: <span class="ms-code">{$whitelist_file|escape}</span></p>
  <table class="ms-table">
    <tr><th>Entry</th><th>Action</th></tr>
    {foreach from=$whitelist item=w}
    <tr>
      <td class="ms-code">{$w|escape}</td>
      <td>
        {if !$safe_mode}
          {assign var=is_prot value=0}
          {foreach from=$whitelist_protected item=p}{if $p eq $w}{assign var=is_prot value=1}{/if}{/foreach}
          {if $is_prot}
          <span class="ms-muted">required (server/loopback)</span>
          {else}
          <form method="post" action="/nodeworx/fail2ban/settings" style="display:inline" onsubmit="return confirm('Remove {$w|escape} from whitelist?');">
            <input type="hidden" name="csrf" value="{$csrf|escape}" />
            <input type="hidden" name="f2b_op" value="whitelist_remove" />
            <input type="hidden" name="entry" value="{$w|escape}" />
            <button type="submit">Remove</button>
          </form>
          {/if}
        {else}
          <span class="ms-muted">locked</span>
        {/if}
      </td>
    </tr>
    {foreachelse}
    <tr><td colspan="2" class="ms-muted">No entries yet.</td></tr>
    {/foreach}
  </table>
  {if !$safe_mode}
  <form method="post" action="/nodeworx/fail2ban/settings" class="ms-row">
    <input type="hidden" name="csrf" value="{$csrf|escape}" />
    <input type="hidden" name="f2b_op" value="whitelist_add" />
    <input type="text" name="entry" placeholder="IP or CIDR e.g. 203.0.113.10" required />
    <button type="submit">Add to whitelist</button>
  </form>
  <p class="ms-muted">Server/loopback IPs are applied automatically on Setup. Use refresh only if you added a new NIC/IP later.</p>
  <form method="post" action="/nodeworx/fail2ban/settings" class="ms-row">
    <input type="hidden" name="csrf" value="{$csrf|escape}" />
    <input type="hidden" name="f2b_op" value="refresh_server_ips" />
    <button type="submit">Refresh server IPs (advanced)</button>
  </form>
  <form method="post" action="/nodeworx/fail2ban/settings" class="ms-row" onsubmit="return confirm('Sync whitelist into APF allow_hosts.rules?');">
    <input type="hidden" name="csrf" value="{$csrf|escape}" />
    <input type="hidden" name="f2b_op" value="sync_apf" />
    <button type="submit">Sync whitelist → APF allow</button>
  </form>
  {/if}
</div>

<div class="ms-card">
  <strong>Default ban timings</strong>
  <p class="ms-muted">Applies to jails that inherit DEFAULT (bantime / findtime / maxretry).</p>
  {if !$safe_mode}
  <form method="post" action="/nodeworx/fail2ban/settings" class="ms-row">
    <input type="hidden" name="csrf" value="{$csrf|escape}" />
    <input type="hidden" name="f2b_op" value="set_defaults" />
    <label>bantime <input type="text" name="bantime" value="{$defaults.bantime|escape}" /></label>
    <label>findtime <input type="text" name="findtime" value="{$defaults.findtime|escape}" /></label>
    <label>maxretry <input type="text" name="maxretry" value="{$defaults.maxretry|escape}" /></label>
    <button type="submit">Save defaults</button>
  </form>
  {else}
  <p class="ms-code">bantime={$defaults.bantime|escape} findtime={$defaults.findtime|escape} maxretry={$defaults.maxretry|escape}</p>
  {/if}
</div>

<div class="ms-card">
  <strong>Security stack</strong>
  <p class="ms-muted">How this Fail2Ban plugin sits with ModSecurity and the host firewall.</p>
  <table class="ms-table">
    <tr><th>Component</th><th>Status</th><th>Notes</th></tr>
    <tr>
      <td>Fail2Ban</td>
      <td>{if $status.running}<span class="ms-badge ms-ok">Running</span>{else}<span class="ms-badge ms-warn">Stopped</span>{/if}</td>
      <td>Ban engine (iptables actions)</td>
    </tr>
    <tr>
      <td>ModSecurity plugin</td>
      <td>{if $stack.modsec_plugin}{if $stack.modsec_integration}<span class="ms-badge ms-ok">Integrated</span>{else}<span class="ms-badge ms-warn">Installed</span>{/if}{else}<span class="ms-badge ms-warn">Not installed</span>{/if}</td>
      <td>WAF hits → Fail2Ban jail bridge (next)</td>
    </tr>
    <tr>
      <td>InterWorx APF</td>
      <td>{if $status.apf_active}<span class="ms-badge ms-ok">Active</span>{else}<span class="ms-badge ms-warn">Off</span>{/if}</td>
      <td>Host firewall; Fail2Ban uses iptables alongside APF</td>
    </tr>
    <tr>
      <td>firewalld</td>
      <td>{if $status.firewalld_active}<span class="ms-badge ms-ok">Active</span>{else}<span class="ms-badge ms-muted">Off</span>{/if}</td>
      <td>Usually off on InterWorx + APF hosts</td>
    </tr>
  </table>
</div>

<div class="ms-card">
  <strong>Integration flag</strong>
  <table class="ms-table">
    <tr><th>Key</th><th>Value</th></tr>
    <tr><td>plugin_version</td><td>{$plugin_version|escape}</td></tr>
    <tr><td>fail2ban_integration</td><td>{if $state.fail2ban_integration}<span class="ms-badge ms-ok">true</span>{else}<span class="ms-badge ms-warn">false</span>{/if}</td></tr>
    <tr><td>allow_siteworx_view</td><td>{if $state.allow_siteworx_view}true{else}false{/if}</td></tr>
    <tr><td>whitelist_source</td><td class="ms-code">{$whitelist_source|escape}</td></tr>
    <tr><td>state_file</td><td class="ms-code">{$state_file|escape}</td></tr>
  </table>
</div>
<p class="ms-muted">Fail2Ban v{$plugin_version|escape} · by MK</p>
</div>
