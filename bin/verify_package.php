<?php
/**
 * Verify Forge xml/zip/tar.gz packages for MAS_Statistics.
 * Excludes Test/, to-do/, GeoIP databases, Git metadata, and secrets.
 *
 * php bin/verify_package.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
$ini = is_readable($root . '/moduleinfo.ini') ? parse_ini_file($root . '/moduleinfo.ini') : array();
$version = isset($ini['version']) ? trim((string) $ini['version'], "\"'") : '';
if ($version === '') {
    fwrite(STDERR, "Cannot read module version\n");
    exit(1);
}

$outDir = $root . '/to-do/forge';
$zipPath = $outDir . '/MAS_Statistics-' . $version . '.zip';
$xmlPath = $outDir . '/MAS_Statistics-' . $version . '.xml';
$tarPath = $outDir . '/MAS_Statistics-' . $version . '.tar.gz';

function mas_verify_fail($message)
{
    fwrite(STDERR, $message . "\n");
    exit(1);
}

function mas_verify_archive_rel($name)
{
    $name = str_replace('\\', '/', (string) $name);
    if (preg_match('#\.tar\.gz/(.+)$#', $name, $m)) {
        return $m[1];
    }
    if (preg_match('#\.tar/(.+)$#', $name, $m)) {
        return $m[1];
    }
    if (strpos($name, 'phar://') === 0) {
        $pos = strpos($name, '.tar.gz/');
        if ($pos !== false) {
            return substr($name, $pos + 8);
        }
    }
    return $name;
}

function mas_verify_bad_name($name)
{
    $name = mas_verify_archive_rel($name);
    if (preg_match('#(^|/)(Test|to-do|\.git|\.github|backups)(/|$)#', $name)) {
        return 'excluded path ' . $name;
    }
    if (preg_match('/\.(mmdb|dat)$/i', $name)) {
        return 'GeoIP database ' . $name;
    }
    $base = basename($name);
    if (in_array($base, array('config.php', '.env', '.env.local', 'credentials.json'), true)) {
        return 'secret file ' . $name;
    }
    return '';
}

try {
    foreach (array($zipPath, $xmlPath, $tarPath) as $path) {
        if (!is_file($path) || filesize($path) < 1000) {
            mas_verify_fail('Missing or small package: ' . $path);
        }
        echo basename($path) . ' ' . filesize($path) . " bytes\n";
    }

    if (!class_exists('ZipArchive')) {
        mas_verify_fail('ZipArchive is required');
    }
    $zip = new ZipArchive();
    if ($zip->open($zipPath) !== true) {
        mas_verify_fail('Cannot open zip');
    }
    $vendor = 0;
    $help = 0;
    $module = 0;
    $bad = array();
    for ($i = 0; $i < $zip->numFiles; $i++) {
        $name = $zip->getNameIndex($i);
        $reason = mas_verify_bad_name($name);
        if ($reason !== '') {
            $bad[] = $reason;
        }
        if (strpos($name, '/vendor/') !== false) {
            $vendor++;
        }
        if (strpos($name, '/templates/help_general_tab.tpl') !== false) {
            $help++;
        }
        if (substr($name, -strlen('/MAS_Statistics.module.php')) === '/MAS_Statistics.module.php') {
            $module++;
        }
    }
    echo 'zip_files=' . $zip->numFiles . " vendor=$vendor help=$help module=$module\n";
    $zip->close();
    if ($vendor < 1 || $help < 1 || $module < 1 || !empty($bad)) {
        mas_verify_fail('Zip contents check failed: ' . implode('; ', $bad));
    }

    $xml = file_get_contents($xmlPath);
    if ($xml === false) {
        mas_verify_fail('Cannot read XML package');
    }
    if (strpos($xml, '<dtdversion>1.3</dtdversion>') === false
        || strpos($xml, '<name>MAS_Statistics</name>') === false
        || strpos($xml, '<version>' . $version . '</version>') === false
    ) {
        mas_verify_fail('XML header mismatch');
    }
    if (preg_match('#<filename>[^<]*(Test/|to-do/|\.github/|\.mmdb|\.dat)</filename>#i', $xml)) {
        mas_verify_fail('XML package includes excluded paths');
    }
    if (strpos($xml, '<filename>/templates/help_general_tab.tpl</filename>') === false
        && strpos($xml, '<filename>/templates/help_general_tab.tpl') === false
    ) {
        mas_verify_fail('XML package is missing Help files');
    }

    if (!class_exists('PharData')) {
        mas_verify_fail('PharData is required');
    }
    $tar = new PharData($tarPath);
    $tarBad = array();
    $tarHelp = 0;
    $it = new RecursiveIteratorIterator($tar);
    foreach ($it as $file) {
        $name = mas_verify_archive_rel($file->getPathname());
        $reason = mas_verify_bad_name($name);
        if ($reason !== '') {
            $tarBad[] = $reason;
        }
        if (strpos($name, 'templates/help_general_tab.tpl') !== false) {
            $tarHelp++;
        }
    }
    if ($tarHelp < 1 || !empty($tarBad)) {
        mas_verify_fail('tar.gz contents check failed: ' . implode('; ', $tarBad));
    }

    echo "Package verification passed\n";
    exit(0);
} catch (Exception $e) {
    mas_verify_fail('Package verification failed: ' . $e->getMessage());
}
