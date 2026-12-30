{assign var=size value="48"}

<table align="center" class="pagetable stat-icon-table" style="border-width:0;text-align:center;">
<tr>
<td>
<div class="stat-icon-grids">
<div class="stat-icon-grid stat-icon-grid-row1">
{if isset($summaryurl)}
<div class="stat-icon-item">
<a href="{$summaryurl}">
  <img alt="{$summarytitle}" src="../modules/MAS_Statistics/icons/{$iconset}/summary_small.png" title="{$summarytitle}" width="{$size}" height="{$size}" />
</a>
<br/>
  {$summarytitle}

</div>

{/if}

{if isset($daysurl)}
<div class="stat-icon-item">
<a href="{$daysurl}">
  <img alt="{$daystitle}" src="../modules/MAS_Statistics/icons/{$iconset}/days_small.png" title="{$daystitle}" width="{$size}" height="{$size}" />
</a>
<br/>
  {$daystitle}

</div>

{/if}

{if isset($weekdaysurl)}
<div class="stat-icon-item">
<a href="{$weekdaysurl}">
  <img alt="{$weekdaystitle}" src="../modules/MAS_Statistics/icons/{$iconset}/weekdays_small.png" title="{$weekdaystitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$weekdaystitle}
</div>

{/if}

{if isset($weeksurl)}

<div class="stat-icon-item">

<a href="{$weeksurl}">
  <img alt="{$weekstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/weeks_small.png" title="{$weekstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$weekstitle}

</div>

{/if}

{if isset($monthsurl)}

<div class="stat-icon-item">

<a href="{$monthsurl}">
  <img alt="{$monthstitle}"  src="../modules/MAS_Statistics/icons/{$iconset}/months_small.png" title="{$monthstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$monthstitle}

</div>

{/if}

{if isset($yearsurl)}

<div class="stat-icon-item">

<a href="{$yearsurl}">
  <img alt="{$yearstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/years_small.png" title="{$yearstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$yearstitle}

</div>

{/if}

{if isset($timesurl)}

<div class="stat-icon-item">

<a href="{$timesurl}">
  <img alt="{$timestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/times_small.png" title="{$timestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$timestitle}

</div>

{/if}

{if isset($browsersurl)}

<div class="stat-icon-item">

<a href="{$browsersurl}">
  <img alt="{$browserstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/browsers_small.png" title="{$browserstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$browserstitle}

</div>

{/if}
</div>
<div class="stat-icon-grid stat-icon-grid-row2">
{if isset($osesurl)}

<div class="stat-icon-item">

<a href="{$osesurl}">
  <img alt="{$osestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/oses_small.png" title="{$osestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$osestitle}

</div>

{/if}

{if isset($smartphonesurl)}

<div class="stat-icon-item">

<a href="{$smartphonesurl}">
  <img alt="{$smartphonestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/smartphones_small.png" title="{$smartphonestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$smartphonestitle}

</div>

{/if}

{if isset($countriesurl)}

<div class="stat-icon-item">

<a href="{$countriesurl}">
  <img alt="{$countriestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/countries_small.png" title="{$countriestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$countriestitle}

</div>

{/if}

{if isset($hosttldurl)}

<div class="stat-icon-item">

<a href="{$hosttldurl}">
  <img alt="{$hosttldtitle}" src="../modules/MAS_Statistics/icons/{$iconset}/hosttld_small.png" title="{$hosttldtitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$hosttldtitle}

</div>

{/if}

{if isset($cityanalyticsurl)}

<div class="stat-icon-item">

<a href="{$cityanalyticsurl}">
  <img alt="{$cityanalyticstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/city_small.png" title="{$cityanalyticstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$cityanalyticstitle}

</div>

{/if}

{if isset($pagesurl)}

<div class="stat-icon-item">

<a href="{$pagesurl}">
  <img alt="{$pagestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/pages_small.png" title="{$pagestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$pagestitle}


</div>

{/if}

{if isset($referersurl)}

<div class="stat-icon-item">

<a href="{$referersurl}">
  <img alt="{$refererstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/referers_small.png" title="{$refererstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$refererstitle}

</div>

{/if}

{if isset($searchenginesurl)}

<div class="stat-icon-item">
<a href="{$searchenginesurl}">
  <img alt="{$searchenginestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/searchengines_small.png" title="{$searchenginestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$searchenginestitle}

</div>

{/if}

{if isset($robotsurl)}

<div class="stat-icon-item">

<a href="{$robotsurl}">
  <img alt="{$robotstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/robots_small.png" title="{$robotstitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$robotstitle}

</div>

{/if}

{if isset($visitorsurl)}

<div class="stat-icon-item">


<a href="{$visitorsurl}">
  <img alt="{$visitorstitle}"  src="../modules/MAS_Statistics/icons/{$iconset}/visitors_small.png" title="{$visitorstitle}" width="{$size}" height="{$size}" />

</a>
<br/>{$visitorstitle}

</div>

{/if}

{if isset($bounceurl)}
<div class="stat-icon-item">
<a href="{$bounceurl}">
  <img alt="{$bouncetitle}" src="../modules/MAS_Statistics/icons/{$iconset}/bounce_small.png" title="{$bouncetitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$bouncetitle}
</div>
{/if}

{if isset($mobileurl)}
<div class="stat-icon-item">
<a href="{$mobileurl}">
  <img alt="{$mobiletitle}" src="../modules/MAS_Statistics/icons/{$iconset}/mobile_small.png" title="{$mobiletitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$mobiletitle}
</div>
{/if}

{if isset($journeyurl)}
<div class="stat-icon-item">
<a href="{$journeyurl}">
  <img alt="{$journeytitle}" src="../modules/MAS_Statistics/icons/{$iconset}/journey_small.png" title="{$journeytitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$journeytitle}
</div>
{/if}

{if isset($keywordpagesurl)}
<div class="stat-icon-item">
<a href="{$keywordpagesurl}">
  <img alt="{$keywordpagestitle}" src="../modules/MAS_Statistics/icons/{$iconset}/keywordpages_small.png" title="{$keywordpagestitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$keywordpagestitle}
</div>
{/if}

{if isset($entryexiturl)}
<div class="stat-icon-item">
<a href="{$entryexiturl}">
  <img alt="{$entryexittitle}" src="../modules/MAS_Statistics/icons/{$iconset}/entryexit_small.png" title="{$entryexittitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$entryexittitle}
</div>
{/if}

{if isset($realtimeurl)}
<div class="stat-icon-item">
<a href="{$realtimeurl}">
  <img alt="{$realtimetitle}" src="../modules/MAS_Statistics/icons/{$iconset}/realtime_small.png" title="{$realtimetitle}" width="{$size}" height="{$size}" />
</a>
<br/>{$realtimetitle}
</div>
{/if}

{if isset($resolutionsurl)}

<div class="stat-icon-item">

<a href="{$resolutionsurl}">
  <img alt="{$resolutionstitle}" src="../modules/MAS_Statistics/icons/{$iconset}/resolutions_small.png" title="{$resolutionstitle}" width="{$size}" height="{$size}"  />
</a>
<br />{$resolutionstitle}

</div>

{/if}
</div>
</div>
</td>
</tr>
</table>