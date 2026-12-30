<?php
/**
 * Build Forge-style MAS_Statistics xml, zip, and tar.gz.
 * Excludes GeoIP databases, Test output, and backups.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
$ini = $root . DIRECTORY_SEPARATOR . 'moduleinfo.ini';
$info = is_readable($ini) ? parse_ini_file($ini) : array();
$version = isset($info['version']) ? trim((string) $info['version'], "\"'") : '3.0.0';
$name = 'MAS_Statistics';
$outDir = $root . DIRECTORY_SEPARATOR . 'to-do' . DIRECTORY_SEPARATOR . 'forge';
if (!is_dir($outDir) && !mkdir($outDir, 0755, true)) {
    fwrite(STDERR, "Cannot create $outDir\n");
    exit(1);
}

function mas_pkg_skip($rel)
{
    $rel = str_replace('\\', '/', $rel);
    $base = basename($rel);
    if ($rel === '' || $rel === '.') {
        return false;
    }
    if (preg_match('#(^|/)(Test|to-do|\.git|\.github|backups)(/|$)#', $rel)) {
        return true;
    }
    if (in_array($base, array('config.php', '.env', '.env.local', 'credentials.json'), true)) {
        return true;
    }
    if (preg_match('/\.(mmdb|dat|log|bak)$/i', $base)) {
        return true;
    }
    if (preg_match('/-old\.mmdb$/i', $base)) {
        return true;
    }
    if ($base === '.git' || $base === '.gitignore' || $base === '.DS_Store') {
        return true;
    }
    return false;
}

function mas_pkg_files($root)
{
    $files = array();
    $it = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS),
        RecursiveIteratorIterator::SELF_FIRST
    );
    foreach ($it as $item) {
        $full = $item->getPathname();
        $rel = substr($full, strlen($root) + 1);
        $rel = str_replace('\\', '/', $rel);
        if (mas_pkg_skip($rel)) {
            continue;
        }
        $files[] = array(
            'full' => $full,
            'rel' => $rel,
            'dir' => $item->isDir(),
        );
    }
    usort($files, function ($a, $b) {
        return strcmp($a['rel'], $b['rel']);
    });
    return $files;
}

function mas_pkg_xml($name, $version, $files, $outFile)
{
    $help = 'MAS Statistics visitor analytics for CMS Made Simple. Place {MAS_Statistics} on frontend templates.';
    $about = 'Original Statistics author Morten Poulsen. MAS_Statistics fork 3.0.0.';
    $desc = 'Visitor statistics with GeoIP, bounce, mobile, journey, and export tools.';
    $xml = array();
    $xml[] = '<?xml version="1.0" encoding="ISO-8859-1"?>';
    $xml[] = '<!DOCTYPE module [
  <!ELEMENT module (dtdversion,name,version,description*,help*,about*,requires*,file+)>
  <!ELEMENT dtdversion (#PCDATA)>
  <!ELEMENT name (#PCDATA)>
  <!ELEMENT version (#PCDATA)>
  <!ELEMENT mincmsversion (#PCDATA)>
  <!ELEMENT description (#PCDATA)>
  <!ELEMENT help (#PCDATA)>
  <!ELEMENT about (#PCDATA)>
  <!ELEMENT requires (requiredname,requiredversion)>
  <!ELEMENT requiredname (#PCDATA)>
  <!ELEMENT requiredversion (#PCDATA)>
  <!ELEMENT file (filename,isdir,data)>
  <!ELEMENT filename (#PCDATA)>
  <!ELEMENT isdir (#PCDATA)>
  <!ELEMENT data (#PCDATA)>
]>';
    $xml[] = '<module>';
    $xml[] = "\t<dtdversion>1.3</dtdversion>";
    $xml[] = "\t<name>" . htmlspecialchars($name, ENT_QUOTES, 'ISO-8859-1') . "</name>";
    $xml[] = "\t<version>" . htmlspecialchars($version, ENT_QUOTES, 'ISO-8859-1') . "</version>";
    $xml[] = "\t<mincmsversion>2.2.0</mincmsversion>";
    $xml[] = "\t<help><![CDATA[" . base64_encode($help) . "]]></help>";
    $xml[] = "\t<about><![CDATA[" . base64_encode($about) . "]]></about>";
    $xml[] = "\t<description><![CDATA[" . $desc . "]]></description>";
    $xml[] = "\t<file>\n\t  <filename>/</filename>\n\t  <isdir>1</isdir>\n\t</file>";
    foreach ($files as $file) {
        $fname = '/' . $file['rel'];
        $xml[] = "\t<file>";
        $xml[] = "\t  <filename>" . htmlspecialchars($fname, ENT_QUOTES, 'ISO-8859-1') . "</filename>";
        $xml[] = "\t  <isdir>" . ($file['dir'] ? '1' : '0') . "</isdir>";
        if (!$file['dir']) {
            $raw = file_get_contents($file['full']);
            if ($raw === false) {
                throw new Exception('Cannot read ' . $file['rel']);
            }
            $xml[] = "\t  <data><![CDATA[" . base64_encode($raw) . "]]></data>";
        } else {
            $xml[] = "\t  <data></data>";
        }
        $xml[] = "\t</file>";
    }
    $xml[] = '</module>';
    if (file_put_contents($outFile, implode("\n", $xml) . "\n") === false) {
        throw new Exception('Cannot write XML');
    }
}

function mas_pkg_zip($root, $files, $outFile, $prefix)
{
    if (!class_exists('ZipArchive')) {
        throw new Exception('ZipArchive is required');
    }
    if (is_file($outFile)) {
        @unlink($outFile);
    }
    $zip = new ZipArchive();
    if ($zip->open($outFile, ZipArchive::CREATE) !== true) {
        throw new Exception('Cannot create zip');
    }
    $zip->addEmptyDir($prefix);
    foreach ($files as $file) {
        $target = $prefix . '/' . $file['rel'];
        if ($file['dir']) {
            $zip->addEmptyDir($target);
        } else {
            if (!$zip->addFile($file['full'], $target)) {
                $zip->close();
                throw new Exception('Cannot add ' . $file['rel']);
            }
        }
    }
    $zip->close();
}

function mas_pkg_tar($root, $files, $outFile, $prefix)
{
    if (!class_exists('PharData')) {
        throw new Exception('PharData is required');
    }
    $tarFile = preg_replace('/\.gz$/', '', $outFile);
    if (is_file($outFile)) {
        @unlink($outFile);
    }
    if (is_file($tarFile)) {
        @unlink($tarFile);
    }
    $phar = new PharData($tarFile);
    foreach ($files as $file) {
        $target = $prefix . '/' . $file['rel'];
        if ($file['dir']) {
            $phar->addEmptyDir($target);
        } else {
            $phar->addFile($file['full'], $target);
        }
    }
    $phar->compress(Phar::GZ);
    unset($phar);
    if (is_file($tarFile)) {
        @unlink($tarFile);
    }
    if (!is_file($outFile)) {
        throw new Exception('tar.gz was not created');
    }
}

try {
    $files = mas_pkg_files($root);
    $xmlPath = $outDir . DIRECTORY_SEPARATOR . $name . '-' . $version . '.xml';
    $zipPath = $outDir . DIRECTORY_SEPARATOR . $name . '-' . $version . '.zip';
    $tarPath = $outDir . DIRECTORY_SEPARATOR . $name . '-' . $version . '.tar.gz';
    mas_pkg_xml($name, $version, $files, $xmlPath);
    mas_pkg_zip($root, $files, $zipPath, $name);
    mas_pkg_tar($root, $files, $tarPath, $name);
    echo "Wrote $xmlPath\nWrote $zipPath\nWrote $tarPath\n";
    exit(0);
} catch (Exception $e) {
    fwrite(STDERR, 'Package failed: ' . $e->getMessage() . "\n");
    exit(1);
}
