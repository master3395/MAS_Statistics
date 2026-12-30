<div class="stmod-fe stmod-fe-hbar stmod-fe-chart stmod-fe-theme-{$stmod_theme|escape:'html'}">
{if $stmod_label}<div class="stmod-fe-hbar-label">{$stmod_label|escape:'html'}</div>{/if}
<div class="stmod-fe-hbar-track" role="presentation">
<div class="stmod-fe-hbar-fill" style="width: {$stmod_progress_pct|escape:'html'}%;"></div>
</div>
<div class="stmod-fe-hbar-meta">
<span class="stmod-fe-value"{if $stmod_animate} data-stmod-animate="1" data-target="{$stmod_value_raw|escape:'html'}"{/if}>{if $stmod_animate}0{else}{$stmod_value_display|escape:'html'}{/if}</span>
{if $stmod_max > 0}<span class="stmod-fe-max"> / {$stmod_max|escape:'html'}</span>{/if}
</div>
</div>
