<div class="stmod-fe stmod-fe-progress stmod-fe-theme-{$stmod_theme|escape:'html'}">
{if $stmod_label}<div class="stmod-fe-progress-label">{$stmod_label|escape:'html'}</div>{/if}
<div class="stmod-fe-progress-track" role="progressbar" aria-valuemin="0" aria-valuemax="100" aria-valuenow="{$stmod_progress_pct|escape:'html'}">
<div class="stmod-fe-progress-fill" style="width: {$stmod_progress_pct|escape:'html'}%;"></div>
</div>
<div class="stmod-fe-progress-meta">
<span class="stmod-fe-value"{if $stmod_animate} data-stmod-animate="1" data-target="{$stmod_value_raw|escape:'html'}"{/if}>{if $stmod_animate}0{else}{$stmod_value_display|escape:'html'}{/if}</span>
{if $stmod_max > 0}<span class="stmod-fe-max"> / {$stmod_max|escape:'html'}</span>{/if}
</div>
</div>
