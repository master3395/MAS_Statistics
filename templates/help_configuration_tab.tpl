<h3>{$mod->Lang('help_configuration')|escape:'html'}</h3>

<h4>{$mod->Lang('help_how_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_how_intro')|escape:'html'}</p>
<ul>
  <li><code>how="dont"</code>: {$mod->Lang('help_how_dont')|escape:'html'}</li>
  <li><code>how="text"</code> / <code>how="txt"</code>: {$mod->Lang('help_how_text')|escape:'html'}</li>
  <li><code>how="gfx"</code>: {$mod->Lang('help_how_gfx')|escape:'html'}</li>
  <li><code>how="widget"</code>: {$mod->Lang('help_how_widget')|escape:'html'}</li>
</ul>

<h4>{$mod->Lang('help_what_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_what_intro')|escape:'html'}</p>
<ul>
  <li><code>day</code>: {$mod->Lang('help_what_day')|escape:'html'}</li>
  <li><code>week</code>: {$mod->Lang('help_what_week')|escape:'html'}</li>
  <li><code>month</code>: {$mod->Lang('help_what_month')|escape:'html'}</li>
  <li><code>total</code>: {$mod->Lang('help_what_total')|escape:'html'}</li>
  <li><code>pageviews</code>: {$mod->Lang('help_what_pageviews')|escape:'html'}</li>
  <li><code>thispageviews</code>: {$mod->Lang('help_what_thispageviews')|escape:'html'}</li>
  <li><code>thisurlviews</code>: {$mod->Lang('help_what_thisurlviews')|escape:'html'}</li>
  <li><code>online</code>: {$mod->Lang('help_what_online')|escape:'html'}</li>
  <li><code>active</code>: {$mod->Lang('help_what_active')|escape:'html'}</li>
  <li><code>toppages</code>: {$mod->Lang('help_what_toppages')|escape:'html'}</li>
  <li><code>lastreset</code>: {$mod->Lang('help_what_lastreset')|escape:'html'}</li>
  <li><code>visitorip</code>: {$mod->Lang('help_what_visitorip')|escape:'html'}</li>
  <li><code>visitorcountry</code>: {$mod->Lang('help_what_visitorcountry')|escape:'html'}</li>
  <li><code>visitorcountrycode</code>: {$mod->Lang('help_what_visitorcountrycode')|escape:'html'}</li>
</ul>
<p>{$mod->Lang('help_howmany_body')|escape:'html'}</p>

<h4>{$mod->Lang('help_widget_heading')|escape:'html'}</h4>
<p>{$mod->Lang('help_widget_intro')|escape:'html'}</p>
<ul>
  <li><code>style</code> / <code>template</code>: {$mod->Lang('help_widget_style')|escape:'html'}</li>
  <li><code>label</code>: {$mod->Lang('help_widget_label')|escape:'html'}</li>
  <li><code>theme</code>: {$mod->Lang('help_widget_theme')|escape:'html'}</li>
  <li><code>animate</code>: {$mod->Lang('help_widget_animate')|escape:'html'}</li>
  <li><code>max</code>: {$mod->Lang('help_widget_max')|escape:'html'}</li>
</ul>
<p>{$mod->Lang('help_widget_tips')|escape:'html'}</p>

<h4>{$mod->Lang('help_examples_heading')|escape:'html'}</h4>
<ul>
  <li><code>{ldelim}MAS_Statistics what="total" how="text"{rdelim}</code></li>
  <li><code>{ldelim}MAS_Statistics what="online" how="text"{rdelim}</code></li>
  <li><code>{ldelim}MAS_Statistics what="toppages" how="text" howmany="10"{rdelim}</code></li>
  <li><code>{ldelim}MAS_Statistics what="online" how="widget" style="card" label="Online now" animate="1"{rdelim}</code></li>
  <li><code>{ldelim}MAS_Statistics what="online" how="widget" style="donut" label="Online" max="50" animate="1"{rdelim}</code></li>
  <li><code>{ldelim}MAS_Statistics what="total" how="widget" style="progress" max="10000" label="Hits"{rdelim}</code></li>
</ul>

<h4>{$mod->Lang('help_config_admin_heading')|escape:'html'}</h4>
<ul>
  <li>{$mod->Lang('help_config_admin_1')|escape:'html'}</li>
  <li>{$mod->Lang('help_config_admin_2')|escape:'html'}</li>
  <li>{$mod->Lang('help_config_admin_3')|escape:'html'}</li>
</ul>
