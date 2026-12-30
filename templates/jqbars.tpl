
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
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.barRenderer.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.pointLabels.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.cursor.min.js"></script>
<script language="javascript" type="text/javascript">
{literal}
line1 = [{/literal}{$values}{literal}];

// Calculate number of data points
var dataPointCount = line1.length;
var showAllLabels = dataPointCount <= 15;
var labelAngle = dataPointCount > 10 ? -45 : (dataPointCount > 5 ? -30 : 0);

plot2 = jQuery.jqplot('jqchart', [line1], {
    
    title: '{/literal}{$title|escape:'javascript'|escape:'quotes'}{literal}',

    seriesDefaults:{
        renderer:jQuery.jqplot.BarRenderer,
        rendererOptions:{
            barPadding: dataPointCount > 20 ? 2 : (dataPointCount > 10 ? 5 : 8),
            barMargin: dataPointCount > 20 ? 5 : (dataPointCount > 10 ? 10 : 20)
        },
        pointLabels: {
            show: true,
            location: 'n',
            ypadding: 3,
            edgeTolerance: -5,
            formatString: '%d',
            hideZeros: true
        }
    },
    axesDefaults: {
        tickRenderer: jQuery.jqplot.CanvasAxisTickRenderer,
        tickOptions: {
            angle: labelAngle,
            fontSize: dataPointCount > 20 ? '8pt' : '10pt',
            fontFamily: 'Arial, sans-serif'
        }
    },
    axes:{
        xaxis:{
            renderer:jQuery.jqplot.CategoryAxisRenderer,            
            tickOptions: {
                angle: labelAngle,
                fontSize: dataPointCount > 20 ? '8pt' : '10pt'
            },
            numberTicks: showAllLabels ? null : Math.min(20, Math.ceil(dataPointCount / Math.ceil(dataPointCount / 20)))
        },
      yaxis:{
        autoscale:true,
        min:0,
        max:{/literal}{$maxvalue}{literal},
        tickOptions:{formatString:'%i', fontSize: '10pt'}
      }
    },
    grid: {
        drawGridlines: true,
        gridLineColor: '#cccccc',
        borderColor: '#cccccc',
        shadow: false
    },
    cursor: {
        show: true,
        zoom: true,
        showTooltip: true,
        showVerticalLine: true,
        showHorizontalLine: false
    }
});
{/literal}
</script>
{*legend:{show:true, location:'ne', xoffset:55},*}
{*ticks:[{/literal}{$labels}{literal}]*}
{*,min:0,max:{/literal}{$maxvalue}{literal}*}

