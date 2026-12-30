<h3>{$mod->Lang('help_general')|escape:'html'}</h3>

<h4>{$mod->Lang('help_overview_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_overview_body')|escape:'html'}</p>

<h4>{$mod->Lang('help_quickstart_heading')|escape:'html'}</h4>
<ol>
  <li>{$mod->Lang('help_quickstart_1')|escape:'html'}</li>
  <li>{$mod->Lang('help_quickstart_2')|escape:'html'}</li>
  <li>{$mod->Lang('help_quickstart_3')|escape:'html'}</li>
  <li>{$mod->Lang('help_quickstart_4')|escape:'html'}</li>
  <li>{$mod->Lang('help_quickstart_5')|escape:'html'}</li>
</ol>

<h4>{$mod->Lang('help_frontend_tags_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_tag_intro')|escape:'html'}</p>
<p><code>{ldelim}MAS_Statistics{rdelim}</code></p>
<p>{$mod->Lang('help_tag_tracking')|escape:'html'}</p>
<p><code>{ldelim}MAS_Statistics how="dont"{rdelim}</code></p>
<p><code>{ldelim}MAS_Statistics what="total" how="text"{rdelim}</code></p>

<h4>{$mod->Lang('help_permissions_heading')|escape:'html'}</h4>
<ul>
  <li>{$mod->Lang('help_perm_view')|escape:'html'}</li>
  <li>{$mod->Lang('help_perm_admin')|escape:'html'}</li>
</ul>

<h4>{$mod->Lang('help_requirements_heading')|escape:'html'}</h4>
<ul>
  <li>{$mod->Lang('help_requirements_cms')|escape:'html'} {$mod->MinimumCMSVersion()|escape:'html'}</li>
  <li>{$mod->Lang('help_requirements_php')|escape:'html'} 7.4 through 8.6</li>
</ul>

<h4>{$mod->Lang('help_credits_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_credits_body')|escape:'html'}
{if $mod->GetAuthor()|default:'' != ''}
 <strong>{$mod->GetAuthor()|escape:'html'}</strong>
{/if}
{if $mod->GetAuthorEmail()|default:'' != ''}
 | <a href="mailto:{$mod->GetAuthorEmail()|escape:'url'}">{$mod->GetAuthorEmail()|escape:'html'}</a>
{/if}
</p>
<p>{$mod->Lang('help_credits_fork')|escape:'html'}</p>
