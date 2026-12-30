<div class="pageoverflow">
  <h3>{$mod->Lang('stat_keyword_replay_title')|escape}</h3>
  <p>{$mod->Lang('stat_keyword_replay_help')|escape}</p>
  {if $replay_error|default:'' != ''}<p class="error">{$replay_error|escape}</p>{/if}
  {if $replay_result|default:false}
  <ul>
    <li>{$mod->Lang('stat_keyword_replay_lines')|escape}: {$replay_result.lines_scanned|default:0}</li>
    <li>{$mod->Lang('stat_keyword_replay_files')|escape}: {$replay_result.log_files|default:0}</li>
    <li>{$mod->Lang('stat_keyword_replay_search_hits')|escape}: {$replay_result.search_hits|default:0}</li>
    <li>{$mod->Lang('stat_keyword_replay_keywords')|escape}: {if $replay_result.dry_run|default:true}{$replay_result.keywords_updated|default:0}{else}{$replay_result.keywords_inserted|default:0} {$mod->Lang('stat_keyword_replay_inserted')|escape}, {$replay_result.keywords_updated|default:0} {$mod->Lang('stat_keyword_replay_updated')|escape}{/if}</li>
  </ul>
  {/if}
  <p>{$startform}{$replay_confirm|escape} {$mod->Lang('stat_keyword_replay_confirm_label')|escape}<br /><br />
  {$replay_preview} {$replay_execute} <a class="pagebutton" href="{$backurl|escape}">{$mod->Lang('back')|escape}</a>{$endform}</p>
</div>
