<img  width="80" alt="{$resetdatatitle|default:''}"   src="../modules/MAS_Statistics/icons/crystalclear/reset.png" title="{$resetdatatitle|default:''}" style="float:right; display:block;" />

<table class="stat-admin-panel"><tr><td>
{$startform}
{*$show*}
<div class="pageoverflow">
  <p class="pagetext">{$submitresetvisitors}</p>
  <p class="pageinput">{$resetvisitorshelp}</p>
</div>

<div class="pageoverflow">
  <p class="pagetext">{$submitresetdata}</p>
  <p class="pageinput">{$resetdatahelp}</p>
</div>

<div class="pageoverflow">
  <p class="pagetext">{$submitresetall}</p>
  <p class="pageinput">{$resetallhelp}</p>
</div>

<div class="pageoverflow">
  <p class="pagetext">{$forcevisitorstext}</p>
  <p class="pageinput">{$forcevisitors}{$currentvisitors}</p>
</div>


<div class="pageoverflow">
  <p class="pagetext">{$forcepageviewstext}</p>
  <p class="pageinput">{$forcepageviews}{$currentpageviews}</p>
</div>

{$endform}

</td></tr></table>
<div class="pageoverflow"><h3>{$rebuckettitle|escape}</h3><p>{$rebuckethelp|escape}</p><p><a href="{$rebucketurl|escape}" class="pagebutton">{$rebuckettitle|escape}</a></p></div>

<div class="pageoverflow"><h3>{$replaytitle|escape}</h3><p>{$replayhelp|escape}</p><p><a href="{$replayurl|escape}" class="pagebutton">{$replaytitle|escape}</a></p></div>

<div class="pageoverflow"><h3>{$tldcleanuptitle|escape}</h3><p>{$tldcleanuphelp|escape}</p><p><a href="{$tldcleanupurl|escape}" class="pagebutton">{$tldcleanuptitle|escape}</a></p></div>

<div class="pageoverflow"><h3>{$refererreplaytitle|escape}</h3><p>{$refererreplayhelp|escape}</p><p><a href="{$refererreplayurl|escape}" class="pagebutton">{$refererreplaytitle|escape}</a></p></div>
