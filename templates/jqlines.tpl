

<img alt="{$title}"  title="{$title}" src="{$rooturl}/modules/MAS_Statistics/icons/{$iconset}/{$icon}" style="float:right"/>


<div class="stat-chart-wrap">
<div id="jqchart" style="width:{$jqplotx}px;height:{$jqploty}px;max-width:100%;">

</div>
</div>

<!--[if IE]><script language="javascript" type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/excanvas.js"></script><![endif]-->
<script language="javascript" type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/jquery-1.3.2.min.js"></script>
<script language="javascript" type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/jquery.jqplot.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.dateAxisRenderer.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.canvasTextRenderer.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.canvasAxisTickRenderer.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.categoryAxisRenderer.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.pointLabels.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.cursor.min.js"></script>
<script language="javascript" type="text/javascript">
{literal}
line1 = [{/literal}{$values}{literal}];

// Calculate number of data points
var dataPointCount = line1.length;
var showAllLabels = dataPointCount <= 15;
var labelAngle = dataPointCount > 15 ? -45 : (dataPointCount > 10 ? -30 : 0);
var chartTitle = {/literal}'{$title|escape:'javascript'|replace:"'":"\\'"}'{literal};
var isDaysChart = (chartTitle.toLowerCase() === 'days');
var isYearsChart = (chartTitle.toLowerCase() === 'years');

// Limit data points and labels for better spacing (especially for Days chart)
var maxDataPoints = isDaysChart ? 100 : 200;
var maxLabels = isDaysChart ? 12 : 20;

if (isDaysChart && dataPointCount > maxDataPoints) {
    // Sample data points evenly for Days chart
    var step = Math.ceil(dataPointCount / maxDataPoints);
    var sampled = [];
    for (var i = 0; i < line1.length; i += step) {
        sampled.push(line1[i]);
    }
    // Always include last point
    if (sampled[sampled.length - 1] !== line1[line1.length - 1]) {
        sampled.push(line1[line1.length - 1]);
    }
    line1 = sampled;
    dataPointCount = line1.length;
}

plot2 = jQuery.jqplot('jqchart', [line1], {
    //legend:{show:true, location:'ne', xoffset:55},
    title: chartTitle,
    axesDefaults: {
      tickRenderer: jQuery.jqplot.CanvasAxisTickRenderer,
      tickOptions: {
        angle: isDaysChart ? -45 : (dataPointCount > 15 ? -30 : 0),
        fontSize: isDaysChart ? '9pt' : '9pt'
      }
    },
    axes: {
      xaxis:{
        renderer:jQuery.jqplot.CategoryAxisRenderer,
        tickOptions: {
            angle: isDaysChart ? -45 : (dataPointCount > 15 ? -30 : 0),
            fontSize: isDaysChart ? '9pt' : '9pt'
        },
        numberTicks: isDaysChart ? maxLabels : (dataPointCount > 15 ? maxLabels : null)
      },
      yaxis:{
        autoscale:true,
        min:0,
        max:{/literal}{$maxvalue}{literal},
        tickOptions:{formatString:'%i', fontSize: '10pt'}
      }
    },
    seriesDefaults:{
      pointLabels:{
        show:isYearsChart,
        location:'n',
        ypadding:3,
        formatString:'%d'
      },
      lineWidth: isDaysChart ? 1.5 : 2,
      showMarker: false
    },
    grid: {
        drawGridlines: true,
        gridLineColor: '#e0e0e0',
        borderColor: '#cccccc',
        shadow: false,
        background: '#ffffff'
    }
});
{/literal}
</script>

{*ticks:[{/literal}{$labels}{literal}]*}
{*,min:0,max:{/literal}{$maxvalue}{literal}*}


