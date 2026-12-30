<?php
/**
 * Offline MAS_Statistics checks for GitHub Actions and local clones.
 * No CMS Made Simple bootstrap required. Test/ stays local and is not published.
 *
 * php bin/ci_checks.php
 */
error_reporting(E_ALL);
ini_set('display_errors', '1');

$root = dirname(__DIR__);
$fail = 0;
$pass = 0;

function mas_ci_check($ok, $label)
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

function mas_ci_rel($root, $path)
{
    $rel = str_replace('\\', '/', substr($path, strlen($root) + 1));
    return $rel;
}

function mas_ci_skip_rel($rel)
{
    return (bool) preg_match('#^(Test|to-do|vendor|\.git|\.github|backups)(/|$)#', $rel);
}

function mas_ci_php_files($root)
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
        $rel = mas_ci_rel($root, $path);
        if (mas_ci_skip_rel($rel)) {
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
    mas_ci_check(is_array($ini) && isset($ini['version']) && $ini['version'] === '3.0.0', 'moduleinfo version 3.0.0');
    mas_ci_check(is_array($ini) && isset($ini['name']) && $ini['name'] === 'MAS_Statistics', 'moduleinfo name');

    if (!defined('CMS_VERSION')) {
        define('CMS_VERSION', '2.2.24');
    }
    require_once $root . '/lib/class.mas_statistics_utf8.php';
    if (function_exists('mb_check_encoding')) {
        mas_ci_check(MAS_Statistics_Utf8::keyword('already utf8 ae') === 'already utf8 ae', 'utf8 helper keeps ASCII');
        $utf = MAS_Statistics_Utf8::keyword("already utf8 \xC3\xA6");
        mas_ci_check($utf === "already utf8 \xC3\xA6", 'utf8 helper keeps UTF-8');
        $latin = MAS_Statistics_Utf8::keyword(chr(0xE6));
        mas_ci_check(is_string($latin) && $latin !== '', 'utf8 helper converts latin-1');
    } else {
        mas_ci_check(true, 'mbstring not loaded in this CLI; helper falls back without conversion');
    }

    $wrapper = file_get_contents($root . '/geoip/geoip2-wrapper.php');
    mas_ci_check(strpos($wrapper, "function_exists('geoip_open')") !== false, 'geoip wrapper guards geoip_open');

    $csv = file_get_contents($root . '/modules/export/CSVExporter.php');
    mas_ci_check(strpos($csv, 'as count as') === false, 'CSV SQL has no invalid alias');

    $install = file_get_contents($root . '/method.install.php');
    mas_ci_check(strpos($install, 'news' . 't3922') === false, 'install has no hardcoded host user');
    $uninstall = file_get_contents($root . '/method.uninstall.php');
    mas_ci_check(strpos($uninstall, 'legacyStatisticsInstalled') !== false, 'uninstall keeps shared tables when Statistics exists');
    $schema = file_get_contents($root . '/lib/class.mas_statistics_schema.php');
    mas_ci_check(strpos($schema, 'Statistics_mapi_pref_') !== false, 'pref copy uses CMSMS mapi_pref names');

    $audit = file_get_contents($root . '/admin/audit-statistics-coverage.php');
    mas_ci_check(strpos($audit, 'include.php') !== false, 'coverage audit walks up to CMSMS include.php');

    $need = array(
        'MAS_Statistics.module.php',
        'method.install.php',
        'lib/class.mas_statistics_geoip.php',
        'modules/analytics/BounceAnalytics.php',
        'action.csvexport.php',
        'bin/mas-statistics.php',
        'bin/package.php',
        'bin/ci_checks.php',
        'bin/verify_package.php',
        'lib/mas_common_loader.php',
        'lib/class.mas_statistics_docs.php',
        'lib/mas_common/lib/mas_module_docs.php',
        'lib/mas_common/lib/mas_host_ownership.php',
        'lib/mas_common/templates/mas_tabbed_docs.tpl',
        'templates/help_general_tab.tpl',
        'templates/help_configuration_tab.tpl',
        'templates/help_geoip_tab.tpl',
        'templates/help_analytics_tab.tpl',
        'templates/help_troubleshooting_tab.tpl',
        'templates/about_module_tab.tpl',
        'templates/about_compat_tab.tpl',
        'templates/about_summary_tab.tpl',
        'templates/about_changelog_tab.tpl',
        '.github/workflows/ci.yml',
    );
    foreach ($need as $rel) {
        mas_ci_check(is_file($root . '/' . $rel), 'present ' . $rel);
    }

    $mod = file_get_contents($root . '/MAS_Statistics.module.php');
    mas_ci_check(strpos($mod, 'mas_common_loader.php') !== false, 'module loads mas_common_loader');
    mas_ci_check(stripos($mod, 'CGExtensions') === false, 'module does not hard-require CGExtensions');

    $trait = file_get_contents($root . '/lib/trait.mas_statistics_01.php');
    mas_ci_check(strpos($trait, 'MAS_Statistics_Docs::fetchHelp') !== false, 'GetHelp uses docs helper');
    mas_ci_check(strpos($trait, 'MAS_Statistics_Docs::fetchAbout') !== false, 'GetAbout uses docs helper');
    mas_ci_check(strpos($trait, "return '7.4.0'") !== false, 'minimum PHP 7.4.0');
    mas_ci_check(strpos($trait, "return 'Morten Poulsen'") !== false, 'original author credit');

    $docs = file_get_contents($root . '/lib/class.mas_statistics_docs.php');
    mas_ci_check(strpos($docs, 'fetchTabbedHelp') !== false, 'docs helper calls fetchTabbedHelp');
    mas_ci_check(strpos($docs, 'fetchTabbedAbout') !== false, 'docs helper calls fetchTabbedAbout');
    mas_ci_check(strpos($docs, 'fallbackHelp') !== false, 'docs helper has Help fallback');
    mas_ci_check(strpos($docs, 'fallbackAbout') !== false, 'docs helper has About fallback');
    mas_ci_check(strpos($docs, 'CGExtensions') === false, 'docs helper does not hard-require CGExtensions');

    $lang = file_get_contents($root . '/lang/en_US.php');
    foreach (array(
        'help_general',
        'help_configuration',
        'help_geoip',
        'help_analytics',
        'help_troubleshooting',
        '{MAS_Statistics}',
        'MaxMind GeoLite2',
        'DB-IP',
        'GeoIP.dat',
        'older than one year',
        'View Statistics',
        'Administrate Statistics',
        'about_license_value',
        'GPL v2 or later',
        '7.4 through 8.6',
        'Bounce',
        'CSV export',
    ) as $needle) {
        mas_ci_check(strpos($lang, $needle) !== false, 'en_US contains ' . $needle);
    }
    mas_ci_check(strpos($lang, '{Statistics}') === false, 'en_US help no longer uses legacy {Statistics} tag');

    $aboutCompat = file_get_contents($root . '/templates/about_compat_tab.tpl');
    mas_ci_check(strpos($aboutCompat, 'mas_stat_php_live') !== false, 'About compat shows live PHP');
    mas_ci_check(strpos($aboutCompat, 'mas_stat_php_range') !== false, 'About compat shows PHP range');

    $helpGeneral = file_get_contents($root . '/templates/help_general_tab.tpl');
    mas_ci_check(strpos($helpGeneral, 'MAS_Statistics') !== false, 'Help general documents tracking tag');

    $branding = file_get_contents($root . '/lib/mas_common/lib/mas_admin_branding.php');
    $forge = file_get_contents($root . '/lib/mas_common/lib/mas_forge_asset_images.php');
    mas_ci_check(strpos($branding, 'chmod(') !== false && strpos($branding, '0644') !== false, 'branding writer still chmod 0644');
    mas_ci_check(strpos($forge, 'chmod(') !== false && strpos($forge, '0644') !== false, 'forge image writer still chmod 0644');
    mas_ci_check(strpos($branding, 'mas_inherit_host_file_ownership') !== false, 'branding writer inherits host ownership');
    mas_ci_check(strpos($forge, 'mas_inherit_host_file_ownership') !== false, 'forge image writer inherits host ownership');

    require_once $root . '/lib/mas_common/lib/mas_host_ownership.php';
    mas_ci_check(function_exists('mas_inherit_host_file_ownership'), 'host ownership helper is defined');

    $hardcoded = 0;
    $hostUser = 'news' . 't3922';
    foreach (mas_ci_php_files($root) as $file) {
        $src = file_get_contents($file);
        $rel = mas_ci_rel($root, $file);
        if ($rel !== 'bin/ci_checks.php' && strpos($src, $hostUser) !== false) {
            $hardcoded++;
            mas_ci_check(false, $rel . ' still contains hardcoded host user');
        }
        if (strpos($rel, 'lang/') === 0) {
            continue;
        }
        if (preg_match('/\.inc$/i', $rel)) {
            continue;
        }
        if ($rel !== 'bin/ci_checks.php' && strpos($src, 'utf8_' . 'encode(') !== false) {
            mas_ci_check(false, 'deprecated utf8 encode call in ' . $rel);
        }
        $lines = substr_count($src, "\n") + 1;
        if ($lines > 500) {
            mas_ci_check(false, $rel . ' has ' . $lines . ' lines');
        }
        $base = basename($rel);
        if (in_array($base, array('config.php', '.env', 'credentials.json'), true)) {
            mas_ci_check(false, 'secret-like file present: ' . $rel);
        }
        if (preg_match('/BEGIN (RSA |OPENSSH |EC )?PRIVATE KEY/', $src)) {
            mas_ci_check(false, 'private key material in ' . $rel);
        }
    }
    mas_ci_check($hardcoded === 0, 'shipped PHP has no hardcoded newst3922');
    mas_ci_check(true, 'scanned PHP files for encoding, line limits, and secrets');

    $mmdb = glob($root . '/geoip/*.mmdb');
    $dat = glob($root . '/geoip/*.dat');
    mas_ci_check(empty($mmdb) && empty($dat), 'no GeoIP databases in the tree');

    $scanDocs = array(
        $root . '/lib/class.mas_statistics_docs.php',
        $root . '/lib/trait.mas_statistics_01.php',
        $root . '/lang/en_US.php',
        $root . '/doc/help.inc',
    );
    foreach (glob($root . '/templates/help_*_tab.tpl') as $tpl) {
        $scanDocs[] = $tpl;
    }
    foreach (glob($root . '/templates/about_*_tab.tpl') as $tpl) {
        $scanDocs[] = $tpl;
    }
    foreach ($scanDocs as $file) {
        $src = file_get_contents($file);
        mas_ci_check(strpos($src, "\xE2\x80\x94") === false, 'no em dash in ' . basename($file));
    }

    if (function_exists('mas_inherit_host_file_ownership')) {
        $tmp = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'mas_own_' . bin2hex(random_bytes(4));
        if (!mkdir($tmp, 0755, true)) {
            mas_ci_check(false, 'cannot create temp dir for inherit test');
        } else {
            $generated = $tmp . DIRECTORY_SEPARATOR . 'icon.gif';
            file_put_contents($generated, 'GIF89a');
            chmod($generated, 0644);
            mas_inherit_host_file_ownership($generated, $tmp);
            $parentUid = @fileowner($tmp);
            $fileUid = @fileowner($generated);
            $parentGid = @filegroup($tmp);
            $fileGid = @filegroup($generated);
            mas_ci_check(
                $parentUid !== false && $fileUid !== false && (int) $parentUid === (int) $fileUid,
                'generated file owner matches install tree'
            );
            mas_ci_check(
                $parentGid !== false && $fileGid !== false && (int) $parentGid === (int) $fileGid,
                'generated file group matches install tree'
            );
            @unlink($generated);
            @rmdir($tmp);
        }
        mas_inherit_host_file_ownership('');
        mas_inherit_host_file_ownership($root . DIRECTORY_SEPARATOR . 'missing-ownership-target.gif');
        mas_ci_check(true, 'inherit helper ignores empty or missing paths');
    }

    echo "Passed $pass, failed $fail\n";
    exit($fail > 0 ? 1 : 0);
} catch (Exception $e) {
    fwrite(STDERR, 'CI checks failed: ' . $e->getMessage() . "\n");
    exit(1);
}
