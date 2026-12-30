{* There plenty that could be improved in this template,
feel free to submit suggestions! *}

<html>
<head>
<title>
</title>

{literal}
<style type="text/css">
body {
  background-color: #dddddd;
  color: black;
}
thead {
  background-color: #eeeeee;
}
td {
  border: 1px solid black;
}
td.stat-value {
  text-align: right;
  font-variant-numeric: tabular-nums;
}
small.stat-human {
  color: #555555;
  font-weight: normal;
}
</style>
{/literal}

</head>
<body>
<table>
<thead>
<tr>
  <th colspan="2">Statistical Data</th>
</tr>
</thead>
<tbody>
<tr>
  <td>Total hits</td><td class="stat-value">{$total_grouped|escape}{if $total_human|default:'' != ''}<br/><small class="stat-human">{$total_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Total pageviews</td><td class="stat-value">{$pageviews_grouped|escape}{if $pageviews_human|default:'' != ''}<br/><small class="stat-human">{$pageviews_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Hits today</td><td class="stat-value">{$today_grouped|escape}{if $today_human|default:'' != ''}<br/><small class="stat-human">{$today_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Hits this week</td><td class="stat-value">{$thisweek_grouped|escape}{if $thisweek_human|default:'' != ''}<br/><small class="stat-human">{$thisweek_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Hits this month</td><td class="stat-value">{$thismonth_grouped|escape}{if $thismonth_human|default:'' != ''}<br/><small class="stat-human">{$thismonth_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Hits this year</td><td class="stat-value">{$thisyear_grouped|escape}{if $thisyear_human|default:'' != ''}<br/><small class="stat-human">{$thisyear_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Most popular browser</td><td>{$topbrowser|escape}</td>
</tr>
<tr>
  <td>Most popular OS</td><td>{$topos|escape}</td>
</tr>
<tr>
  <td>Most frequent country</td><td>{$topcountry|escape}</td>
</tr>
</tbody>
</table>
<br/>
<table>
<thead>
<tr>
  <th colspan="2">Since last email</th>
</tr>
</thead>
<tbody>
<tr>
  <td>Hits</td><td class="stat-value">{$totalsinceemail_grouped|escape}{if $totalsinceemail_human|default:'' != ''}<br/><small class="stat-human">{$totalsinceemail_human|escape}</small>{/if}</td>
</tr>
<tr>
  <td>Pageviews</td><td class="stat-value">{$pageviewssinceemail_grouped|escape}{if $pageviewssinceemail_human|default:'' != ''}<br/><small class="stat-human">{$pageviewssinceemail_human|escape}</small>{/if}</td>
</tr>
</tbody>
</table>



</body>
</html>
