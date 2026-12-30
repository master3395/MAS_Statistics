<?php
$root = dirname(__DIR__);
$targets = array(
    'browsersniffer.php',
    'searchsniffer.php',
    'searchkeywords.php',
    'geoip/geoip2-wrapper.php',
    'lib/class.statistics_keyword_merge.php',
    'lib/class.statistics_keyword_replay.php',
    'lib/class.statistics_rebucket.php',
    'lib/class.statistics_robot_rebucket.php',
    'lib/class.statistics_visitor.php',
    'lib/class.statistics_host_tld.php',
    'lib/class.statistics_robot_display.php',
    'lib/class.statistics_useragent.php',
    'lib/class.statistics_referer_replay.php',
    'lib/class.statistics_country_display.php',
    'lib/class.statistics_search_referrer.php',
    'lib/class.statistics_legacy_other_report.php',
    'lib/class.statistics_numberformat.php',
    'lib/class.statistics_utils.php',
    'modules/analytics/BounceAnalytics.php',
    'modules/analytics/CityAnalytics.php',
    'modules/analytics/MobileAnalytics.php',
    'modules/analytics/NewsAnalytics.php',
    'modules/analytics/SearchKeywords.php',
    'modules/analytics/VisitorJourney.php',
    'modules/core/ModuleLoader.php',
    'modules/country/CountryDetection.php',
    'modules/database/DataOperations.php',
    'modules/display/ChartDisplay.php',
    'modules/display/WidgetRenderer.php',
    'modules/export/CSVExporter.php',
    'modules/export/DataExporter.php',
    'modules/export/DataImporter.php',
    'modules/export/PDFReporter.php',
    'modules/filters/DateRangeFilter.php',
    'modules/tracking/VisitorTracking.php',
    'numbers/digidisplayer/digidisplayer.php',
);
$changed = 0;
foreach ($targets as $rel) {
    $file = $root . '/' . $rel;
    if (!is_file($file)) {
        fwrite(STDERR, "missing $rel\n");
        exit(1);
    }
    $src = file_get_contents($file);
    if (strpos($src, "class_exists(") !== false && strpos($src, "MAS coexistence guard") !== false) {
        echo "skip $rel\n";
        continue;
    }
    if (!preg_match('/class\s+([A-Za-z_][A-Za-z0-9_]*)/', $src, $m)) {
        fwrite(STDERR, "no class in $rel\n");
        exit(1);
    }
    $class = $m[1];
    $src = preg_replace('/class\s+' . preg_quote($class, '/') . '/', "if (!class_exists('" . $class . "', false)) {\nclass " . $class, $src, 1);
    $src = rtrim($src) . "\n} // MAS coexistence guard\n";
    file_put_contents($file, $src);
    $changed++;
    echo "wrapped $rel as $class\n";
}
echo "changed=$changed\n";
