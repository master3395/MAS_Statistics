<div class="stmod-fe stmod-fe-card stmod-fe-theme-{$stmod_theme|escape:'html'}">
{if $stmod_label}<div class="stmod-fe-card-label">{$stmod_label|escape:'html'}</div>{/if}
<div class="stmod-fe-card-value"{if $stmod_animate} data-stmod-animate="1" data-target="{$stmod_value_raw|escape:'html'}"{/if}>{if $stmod_animate}0{else}{$stmod_value_display|escape:'html'}{/if}</div>
</div>
