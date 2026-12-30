
<br/>
<table class="pagetable stat-layout-table">
<tr>
  <td valign="top" class="stat-layout-title" style="text-align:center;">
<br/>

{if $title!=""}
  <h1>{$title}</h1>
{/if}

</td>
  <td valign="top" class="stat-layout-data">
<br/>
<div class="stat-table-scroll">
<table align="center" class="pagetable stat-data-table">
<thead>
  <tr>
  {foreach from=$headers item=header}
  <th>{$header}</th>
  {/foreach}
  </tr>
</thead>
<tbody>  
  {foreach from=$rows item=row}
  {cycle values="row1,row2" assign=rowclass}
  <tr class="{$rowclass}">
    {foreach from=$row item=cell}
    <td>{$cell}</td>
    {/foreach}
  </tr>
  {/foreach}
</tbody>
</table>
</div>

</td>
<td valign="top" class="stat-layout-icon" style="text-align:center;">
<br/>
{if $icon!=""}

  <img alt="{$title}" title="{$title}" src="../modules/MAS_Statistics/icons/{$iconset}/{$icon}" style="float:right;" />

{/if}


</td>
</tr>
</table>
