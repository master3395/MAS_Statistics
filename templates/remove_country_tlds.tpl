<div class="pageoverflow" style="max-width:900px;">
  <h3>{$mod->Lang('stat_country_tld_cleanup_title')|escape}</h3>
  <p>{$mod->Lang('stat_country_tld_cleanup_help')|escape}</p>
  <p><code>.{$tld_list|escape}</code></p>
  {if $tld_error|default:'' != ''}<p class="error">{$tld_error|escape}</p>{/if}
  <p>{$startform}{$tld_confirm|escape} {$mod->Lang('stat_keyword_replay_confirm_label')|escape}<br /><br />
  {$tld_execute} <a class="pagebutton" href="{$backurl|escape}">{$mod->Lang('back')|escape}</a>{$endform}</p>
</div>
