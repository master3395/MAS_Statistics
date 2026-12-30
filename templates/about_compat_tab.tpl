<h3>{$mod->Lang('about_tab_compat')|escape:'html'}</h3>

<p><strong>{$mod->Lang('about_min_cms')|escape:'html'}</strong> {$mod->MinimumCMSVersion()|escape:'html'}</p>
<p><strong>{$mod->Lang('about_min_php')|escape:'html'}</strong> {$mod->GetMinimumPHPVersion()|escape:'html'}</p>
<p><strong>{$mod->Lang('about_php_range_label')|escape:'html'}</strong> {$mas_stat_php_range|default:'7.4 through 8.6'|escape:'html'}</p>
<p><strong>{$mod->Lang('about_php_live_label')|escape:'html'}</strong> {$mas_stat_php_live|default:''|escape:'html'}</p>

<h4>{$mod->Lang('about_dependencies_heading')|escape:'html'}</h4>
{if $mas_about_dependencies|default:'' != ''}
  {$mas_about_dependencies nofilter}
{else}
  <p>{$mod->Lang('about_dependencies_none')|escape:'html'}</p>
{/if}
<p>{$mod->Lang('about_cmsmsext_optional')|escape:'html'}</p>
{if $mas_stat_have_cmsms_ext|default:'0' == '1'}
<p class="information">{$mod->Lang('about_cmsmsext_present')|escape:'html'}</p>
{/if}
