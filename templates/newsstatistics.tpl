<div class="pageoverflow stat-news-report">
  <h2>{$newsstatistics_title|escape:'htmlall'}</h2>
  <p class="pagetext">{$newsstatistics_intro|escape:'htmlall'}</p>
  {if !$counturlaccess_on}
    <div class="warning">
      <p>URL-level tracking is off. Enable <strong>Count URL access</strong> under Settings for per-article paths in the general Pages list.</p>
      <p><a href="{$settings_url|escape:'htmlall'}">Open Statistics settings</a></p>
    </div>
  {/if}
</div>

<div class="pageoverflow" style="margin-top:1rem;">
  <div class="stat-table-scroll"><table class="pagetable stat-data-table">
    <tbody>
      <tr class="row1">
        <th scope="row">News index (<code>/news</code>, tags, categories)</th>
        <td>{$news_index_views|default:0}</td>
      </tr>
      <tr class="row2">
        <th scope="row">CMS page alias <code>news</code> (all views on news template)</th>
        <td>{$news_page_views|default:0}</td>
      </tr>
    </tbody>
  </table></div>
</div>

{if $news_tag_rows|@count > 0}
  <h3 style="margin-top:1.5rem;">Top tag filters</h3>
  <div class="stat-table-scroll"><table class="pagetable stat-data-table">
    <thead>
      <tr>
        <th>Tag</th>
        <th>Views</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$news_tag_rows item=tagrow name=tags}
        {cycle values="row1,row2" assign=rowclass}
        <tr class="{$rowclass}">
          <td><a href="{$root_url|escape:'htmlall'}/news?tag={$tagrow.label|escape:'url'}" rel="nofollow">{$tagrow.label|escape:'htmlall'}</a></td>
          <td>{$tagrow.value|escape:'htmlall'}</td>
        </tr>
      {/foreach}
    </tbody>
  </table></div>
{/if}

<h3 style="margin-top:1.5rem;">Top news articles</h3>
{if $news_article_rows|@count == 0}
  <p class="pagetext">No article-level hits recorded yet. Open a few articles on the live site; new data uses <code>count_news_article</code> counters.</p>
{else}
  {if $news_stat_pagination_top|default:'' != ''}
    {$news_stat_pagination_top nofilter}
  {/if}
  <div class="stat-table-scroll"><table class="pagetable stat-data-table">
    <thead>
      <tr>
        <th>#</th>
        <th>ID</th>
        <th>Title</th>
        <th>Status</th>
        <th>Views</th>
        <th>Public URL</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$news_article_rows item=ar name=articles}
        {cycle values="row1,row2" assign=rowclass}
        <tr class="{$rowclass}">
          <td>{$news_article_row_offset + $smarty.foreach.articles.iteration}</td>
          <td>{$ar.article_id|escape:'htmlall'}</td>
          <td>{$ar.title|escape:'htmlall'}</td>
          <td>{$ar.status|escape:'htmlall'}</td>
          <td>{$ar.views|escape:'htmlall'}</td>
          <td><a href="{$ar.url|escape:'htmlall'}" target="_blank" rel="noopener noreferrer">{$ar.url|escape:'htmlall'}</a></td>
        </tr>
      {/foreach}
    </tbody>
  </table></div>
  {if $news_stat_pagination_bottom|default:'' != ''}
    {$news_stat_pagination_bottom nofilter}
  {/if}
{/if}

{if $news_url_rows|@count > 0}
  <h3 style="margin-top:1.5rem;">Top news URLs (legacy URL counter)</h3>
  <div class="stat-table-scroll"><table class="pagetable stat-data-table">
    <thead>
      <tr>
        <th>URL / path</th>
        <th>Views</th>
      </tr>
    </thead>
    <tbody>
      {foreach from=$news_url_rows item=urow}
        {cycle values="row1,row2" assign=rowclass}
        <tr class="{$rowclass}">
          <td>{$urow.label|escape:'htmlall'}</td>
          <td>{$urow.value|escape:'htmlall'}</td>
        </tr>
      {/foreach}
    </tbody>
  </table></div>
{/if}
