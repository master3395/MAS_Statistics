<?php
/**
 * MAS_Statistics CLI: help, package, test.
 * PHP 7.4-8.6 compatible. Does not read secrets from .env.
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
$cmd = isset($argv[1]) ? strtolower(trim((string) $argv[1])) : 'help';

function mas_cli_log($message)
{
    $line = '[' . date('c') . '] [MAS_Statistics CLI] ' . $message . PHP_EOL;
    $logDir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Test' . DIRECTORY_SEPARATOR . 'output';
    if (!is_dir($logDir)) {
        @mkdir($logDir, 0755, true);
    }
    @file_put_contents($logDir . DIRECTORY_SEPARATOR . 'cli.log', $line, FILE_APPEND);
    echo $line;
}

function mas_cli_help()
{
    echo "MAS_Statistics CLI\n";
    echo "  php bin/mas-statistics.php help\n";
    echo "  php bin/mas-statistics.php list\n";
    echo "  php bin/mas-statistics.php run <module> [args]\n";
    echo "  php bin/mas-statistics.php version\n";
    echo "  php bin/mas-statistics.php test\n";
    echo "  php bin/mas-statistics.php ci\n";
    echo "  php bin/mas-statistics.php package\n";
}

function mas_cli_version($root)
{
    $ini = $root . DIRECTORY_SEPARATOR . 'moduleinfo.ini';
    $data = is_readable($ini) ? @parse_ini_file($ini) : false;
    $version = (is_array($data) && isset($data['version'])) ? $data['version'] : 'unknown';
    echo 'MAS_Statistics ' . $version . PHP_EOL;
}

try {
    if ($cmd === 'help' || $cmd === '--help' || $cmd === '-h') {
        mas_cli_help();
        exit(0);
    }
    if ($cmd === 'version') {
        mas_cli_version($root);
        exit(0);
    }
    if ($cmd === 'list') {
        echo "package\ntest\nci\nversion\n";
        exit(0);
    }
    if ($cmd === 'ci' || $cmd === 'test' || ($cmd === 'run' && isset($argv[2]) && ($argv[2] === 'test' || $argv[2] === 'ci'))) {
        $local = $root . DIRECTORY_SEPARATOR . 'Test' . DIRECTORY_SEPARATOR . 'run_checks.php';
        $tracked = $root . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'ci_checks.php';
        $script = ($cmd !== 'ci' && is_file($local)) ? $local : $tracked;
        if (!is_file($script)) {
            mas_cli_log('Missing offline check script');
            exit(1);
        }
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script), $code);
        exit((int) $code);
    }
    if ($cmd === 'package' || ($cmd === 'run' && isset($argv[2]) && $argv[2] === 'package')) {
        $script = $root . DIRECTORY_SEPARATOR . 'bin' . DIRECTORY_SEPARATOR . 'package.php';
        if (!is_file($script)) {
            mas_cli_log('Missing bin/package.php');
            exit(1);
        }
        passthru(escapeshellarg(PHP_BINARY) . ' ' . escapeshellarg($script), $code);
        exit((int) $code);
    }
    mas_cli_log('Unknown command: ' . $cmd);
    mas_cli_help();
    exit(1);
} catch (Exception $e) {
    mas_cli_log('CLI failed: ' . $e->getMessage());
    exit(1);
}
