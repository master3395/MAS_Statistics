<div class="pageoverflow" style="max-width:900px;">
  <h2>{$mod->Lang('stat_rebucket_title')|escape}</h2>
  <p>{$mod->Lang('stat_rebucket_desc')|escape}</p>
  {if $rebucket_error|default:'' != ''}
  <p style="color:#b91c1c;font-weight:600;">{$rebucket_error|escape}</p>
  {/if}
  {if $rebucket_result.ok|default:false}
  <p><strong>{$mod->Lang('stat_rebucket_log_scan')|escape}:</strong> {$rebucket_result.lines_scanned|escape} {$mod->Lang('stat_rebucket_lines')|escape}, {$rebucket_result.log_files|escape} {$mod->Lang('stat_rebucket_files')|escape}</p>
  <h3>{$mod->Lang('Browser')|escape}</h3>
  <p>{$mod->Lang('stat_rebucket_other_before')|escape}: {$rebucket_result.browser.other_before|escape} → {$mod->Lang('stat_rebucket_other_after')|escape}: {$rebucket_result.browser.other_after|escape}</p>
  <table class="pagetable" style="width:100%;max-width:640px;">
    <tr><th>{$mod->Lang('Browser')|escape}</th><th>{$mod->Lang('count')|escape}</th></tr>
    {foreach from=$rebucket_result.browser.transfers item=move key=label}
    <tr><td>{$label|escape}</td><td>+{$move|escape}</td></tr>
    {/foreach}
  </table>
  <h3>{$mod->Lang('OS')|escape}</h3>
  <p>{$mod->Lang('stat_rebucket_other_before')|escape}: {$rebucket_result.os.other_before|escape} → {$mod->Lang('stat_rebucket_other_after')|escape}: {$rebucket_result.os.other_after|escape}</p>
  <table class="pagetable" style="width:100%;max-width:640px;">
    <tr><th>{$mod->Lang('OS')|escape}</th><th>{$mod->Lang('count')|escape}</th></tr>
    {foreach from=$rebucket_result.os.transfers item=move key=label}
    <tr><td>{$label|escape}</td><td>+{$move|escape}</td></tr>
    {/foreach}
  </table>
  {/if}
  <p style="margin-top:16px;"><a href="{$backurl|escape}">{$mod->Lang('stat_rebucket_back')|escape}</a></p>
  {$startform}
  <p class="pagetext">{$mod->Lang('stat_rebucket_confirm_label')|escape}</p>
  <p class="pageinput">{$rebucket_confirm} {$mod->Lang('stat_rebucket_confirm_text')|escape}</p>
  <p class="pageinput">{$rebucket_dryrun} {$rebucket_execute}{$rebucket_run}</p>
  {$endform}
</div>
