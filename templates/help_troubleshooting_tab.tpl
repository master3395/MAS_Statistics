<h3>{$mod->Lang('help_troubleshooting')|escape:'html'}</h3>

<h4>{$mod->Lang('help_ts_track_heading')|escape:'html'}</h4>
<ul>
  <li>{$mod->Lang('help_ts_track_1')|escape:'html'}</li>
  <li>{$mod->Lang('help_ts_track_2')|escape:'html'}</li>
  <li>{$mod->Lang('help_ts_track_3')|escape:'html'}</li>
</ul>

<h4>{$mod->Lang('help_ts_geoip_heading')|escape:'html'}</h4>
<ul>
  <li>{$mod->Lang('help_ts_geoip_1')|escape:'html'}</li>
  <li>{$mod->Lang('help_ts_geoip_2')|escape:'html'}</li>
</ul>

<h4>{$mod->Lang('help_ts_admin_heading')|escape:'html'}</h4>
<ul>
  <li>{$mod->Lang('help_ts_1')|escape:'html'}</li>
  <li>{$mod->Lang('help_ts_2')|escape:'html'}</li>
  <li>{$mod->Lang('help_ts_3')|escape:'html'}</li>
</ul>

<h4>{$mod->Lang('help_ts_support_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_ts_support_body')|escape:'html'}
{if $mod->GetAuthorEmail()|default:'' != ''}
 <a href="mailto:{$mod->GetAuthorEmail()|escape:'url'}">{$mod->GetAuthorEmail()|escape:'html'}</a>
{/if}
</p>
