<?php
$zipPath = dirname(__DIR__) . '/to-do/forge/MAS_Statistics-3.0.0.zip';
$xmlPath = dirname(__DIR__) . '/to-do/forge/MAS_Statistics-3.0.0.xml';
$tarPath = dirname(__DIR__) . '/to-do/forge/MAS_Statistics-3.0.0.tar.gz';
foreach (array($zipPath, $xmlPath, $tarPath) as $path) {
    if (!is_file($path) || filesize($path) < 1000) {
        fwrite(STDERR, "Missing or small package: $path\n");
        exit(1);
    }
    echo basename($path) . ' ' . filesize($path) . " bytes\n";
}
$zip = new ZipArchive();
if ($zip->open($zipPath) !== true) {
    fwrite(STDERR, "Cannot open zip\n");
    exit(1);
}
$vendor = 0;
$bad = 0;
$test = 0;
for ($i = 0; $i < $zip->numFiles; $i++) {
    $name = $zip->getNameIndex($i);
    if (strpos($name, '/vendor/') !== false) {
        $vendor++;
    }
    if (preg_match('/\.(mmdb|dat)$/i', $name)) {
        $bad++;
    }
    if (strpos($name, '/Test/') !== false) {
        $test++;
    }
}
echo 'zip_files=' . $zip->numFiles . " vendor=$vendor mmdb_or_dat=$bad test=$test\n";
$zip->close();
$xml = file_get_contents($xmlPath);
if (strpos($xml, '<dtdversion>1.3</dtdversion>') === false || strpos($xml, '<name>MAS_Statistics</name>') === false) {
    fwrite(STDERR, "XML header mismatch\n");
    exit(1);
}
if ($vendor < 1 || $bad > 0 || $test > 0) {
    fwrite(STDERR, "Package contents check failed\n");
    exit(1);
}
echo "Package verification passed\n";
exit(0);
