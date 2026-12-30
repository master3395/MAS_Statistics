<div class="stmod-fe stmod-fe-donut stmod-fe-theme-{$stmod_theme|escape:'html'}" style="--pct: {$stmod_progress_pct|intval};" role="group" aria-label="{if $stmod_label}{$stmod_label|escape:'html'}: {/if}{$stmod_value_display|escape:'html'}">
{if $stmod_label}<div class="stmod-fe-donut-label">{$stmod_label|escape:'html'}</div>{/if}
<div class="stmod-fe-donut-row">
<div class="stmod-fe-donut-ring" aria-hidden="true">
<div class="stmod-fe-donut-inner"></div>
</div>
<div class="stmod-fe-donut-center">
<span class="stmod-fe-donut-value"{if $stmod_animate} data-stmod-animate="1" data-target="{$stmod_value_raw|escape:'html'}"{/if}>{if $stmod_animate}0{else}{$stmod_value_display|escape:'html'}{/if}</span>
{if $stmod_max > 0}<span class="stmod-fe-donut-max">/ {$stmod_max|escape:'html'}</span>{/if}
</div>
</div>
</div>
