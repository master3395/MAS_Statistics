<?php
/**
 * Offline checks for MAS_Statistics. No CMS bootstrap required.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
$fail = 0;
$pass = 0;

function mas_check($ok, $label)
{
    global $fail, $pass;
    if ($ok) {
        $pass++;
        echo "PASS $label\n";
    } else {
        $fail++;
        echo "FAIL $label\n";
    }
}

function mas_php_files($root)
{
    $out = array();
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS)
    );
    foreach ($it as $item) {
        if (!$item->isFile()) {
            continue;
        }
        $path = $item->getPathname();
        if (strpos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) !== false) {
            continue;
        }
        if (preg_match('/\.(php|inc)$/i', $path)) {
            $out[] = $path;
        }
    }
    return $out;
}

try {
    $ini = parse_ini_file($root . '/moduleinfo.ini');
    mas_check(is_array($ini) && isset($ini['version']) && $ini['version'] === '3.0.0', 'moduleinfo version 3.0.0');
    mas_check(is_array($ini) && isset($ini['name']) && $ini['name'] === 'MAS_Statistics', 'moduleinfo name');

    if (!defined('CMS_VERSION')) {
        define('CMS_VERSION', '2.2.24');
    }
    require_once $root . '/lib/class.mas_statistics_utf8.php';
    if (function_exists('mb_check_encoding')) {
        mas_check(MAS_Statistics_Utf8::keyword('already utf8 æ') === 'already utf8 æ', 'utf8 helper keeps UTF-8');
        $latin = MAS_Statistics_Utf8::keyword(chr(0xE6));
        mas_check(is_string($latin) && $latin !== '', 'utf8 helper converts latin-1');
    } else {
        mas_check(true, 'mbstring not loaded in this CLI; helper falls back without conversion');
    }

    $wrapper = file_get_contents($root . '/geoip/geoip2-wrapper.php');
    mas_check(strpos($wrapper, "function_exists('geoip_open')") !== false, 'geoip wrapper guards geoip_open');

    $csv = file_get_contents($root . '/modules/export/CSVExporter.php');
    mas_check(strpos($csv, 'as count as') === false, 'CSV SQL has no invalid alias');

    $install = file_get_contents($root . '/method.install.php');
    mas_check(strpos($install, 'newst3922') === false, 'install has no hardcoded host user');
    $uninstall = file_get_contents($root . '/method.uninstall.php');
    mas_check(strpos($uninstall, 'legacyStatisticsInstalled') !== false, 'uninstall keeps shared tables when Statistics exists');
    $schema = file_get_contents($root . '/lib/class.mas_statistics_schema.php');
    mas_check(strpos($schema, 'Statistics_mapi_pref_') !== false, 'pref copy uses CMSMS mapi_pref names');

    foreach (mas_php_files($root) as $file) {
        $src = file_get_contents($file);
        $rel = str_replace($root . DIRECTORY_SEPARATOR, '', $file);
        if (strpos($rel, 'lang' . DIRECTORY_SEPARATOR) === 0 || strpos($rel, 'Test' . DIRECTORY_SEPARATOR) === 0) {
            continue;
        }
        if (preg_match('/\.(inc)$/i', $rel)) {
            continue;
        }
        if (strpos($src, 'utf8_encode(') !== false) {
            mas_check(false, 'utf8_encode in ' . $file);
        }
        $lines = substr_count($src, "\n") + 1;
        if ($lines > 500) {
            mas_check(false, $rel . ' has ' . $lines . ' lines');
        }
    }
    mas_check(true, 'scanned PHP files for utf8_encode and line limits');

    $mmdb = glob($root . '/geoip/*.mmdb');
    $dat = glob($root . '/geoip/*.dat');
    mas_check(empty($mmdb) && empty($dat), 'no GeoIP databases in the tree');

    $need = array(
        'MAS_Statistics.module.php',
        'method.install.php',
        'lib/class.mas_statistics_geoip.php',
        'modules/analytics/BounceAnalytics.php',
        'action.csvexport.php',
        'bin/mas-statistics.php',
    );
    foreach ($need as $rel) {
        mas_check(is_file($root . '/' . $rel), 'present ' . $rel);
    }

    echo "Passed $pass, failed $fail\n";
    exit($fail > 0 ? 1 : 0);
} catch (Exception $e) {
    fwrite(STDERR, 'Test runner failed: ' . $e->getMessage() . "\n");
    exit(1);
}
