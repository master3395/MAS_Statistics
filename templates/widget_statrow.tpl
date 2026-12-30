<div class="stmod-fe stmod-fe-statrow stmod-fe-theme-{$stmod_theme|escape:'html'}">
{if $stmod_label}<span class="stmod-fe-label">{$stmod_label|escape:'html'}</span>{/if}
<span class="stmod-fe-value"{if $stmod_animate} data-stmod-animate="1" data-target="{$stmod_value_raw|escape:'html'}"{/if}>{if $stmod_animate}0{else}{$stmod_value_display|escape:'html'}{/if}</span>
</div>
