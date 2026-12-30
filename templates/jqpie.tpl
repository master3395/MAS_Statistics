
<img alt="{$title}"  title="{$title}" src="{$rooturl}/modules/MAS_Statistics/icons/{$iconset}/{$icon}" style="float:right"/>

<div class="stat-chart-wrap">
<div id="jqchart" style="width:{$jqplotx}px; height:{$jqploty}px; max-width:100%;">

</div>
</div>

<!--[if IE]><script language="javascript" type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/excanvas.js"></script><![endif]-->
<script language="javascript" type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/jquery-1.3.2.min.js"></script>
<script language="javascript" type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/jquery.jqplot.min.js"></script>
<script type="text/javascript" src="{$rooturl}/modules/MAS_Statistics/chart/jqplot/plugins/jqplot.pieRenderer.min.js"></script>
<script language="javascript" type="text/javascript">
{literal}
line1 = [{/literal}{$values}{literal}];
var chartTitle = {/literal}{$title|json_encode}{literal};
plot2 = jQuery.jqplot('jqchart', [line1], {

    title: chartTitle,
    seriesDefaults:{
      renderer:$.jqplot.PieRenderer,
      rendererOptions:{sliceMargin:8}
    },
    legend:{show:true},
    grid:{borderWidth:0, shadow:false}     
});
{/literal}
</script>

