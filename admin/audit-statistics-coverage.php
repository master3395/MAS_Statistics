<?php
/**
 * Report CMS pages and whether their layout inherits {MAS_Statistics} or {Statistics}.
 *
 * Run from the CMSMS root, or from the module admin folder:
 *   php modules/MAS_Statistics/admin/audit-statistics-coverage.php
 */
define('CMS_INSTALL', true);

$bootstrap = '';
$cmsRoot = '';
$dir = __DIR__;
for ($i = 0; $i < 8; $i++) {
    $libInclude = $dir . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'include.php';
    if (is_file($libInclude)) {
        $cmsRoot = $dir;
        $bootstrap = $libInclude;
        break;
    }
    $parent = dirname($dir);
    if ($parent === $dir) {
        break;
    }
    $dir = $parent;
}
if ($bootstrap === '' || !is_file($bootstrap) || $cmsRoot === '') {
    fwrite(STDERR, "CMS Made Simple bootstrap not found\n");
    exit(1);
}
if (!@chdir($cmsRoot)) {
    fwrite(STDERR, "Cannot enter CMS Made Simple root\n");
    exit(1);
}
require_once $bootstrap;

try {
    $db = CmsApp::get_instance()->GetDb();
    $prefix = CMS_DB_PREFIX;

    function nt_layout_has_statistics($db, $prefix, $templateId, &$cache, $depth = 0)
    {
        if ($depth > 12 || $templateId < 1) {
            return false;
        }
        if (isset($cache[$templateId])) {
            return $cache[$templateId];
        }
        $row = $db->GetRow(
            'SELECT id, name, content FROM ' . $prefix . 'layout_templates WHERE id = ?',
            array((int) $templateId)
        );
        if (!is_array($row)) {
            $cache[$templateId] = false;
            return false;
        }
        $content = (string) (isset($row['content']) ? $row['content'] : '');
        if (stripos($content, '{MAS_Statistics}') !== false || stripos($content, '{Statistics}') !== false) {
            $cache[$templateId] = true;
            return true;
        }
        if (preg_match("/\{extends\s+file=['\"]cms_template:([^'\"]+)['\"]/i", $content, $m)) {
            $parentName = trim($m[1]);
            $parentId = (int) $db->GetOne(
                'SELECT id FROM ' . $prefix . 'layout_templates WHERE name = ?',
                array($parentName)
            );
            $cache[$templateId] = nt_layout_has_statistics($db, $prefix, $parentId, $cache, $depth + 1);
            return $cache[$templateId];
        }
        $cache[$templateId] = false;
        return false;
    }

    $cache = array();
    $pages = $db->GetArray(
        'SELECT content_id, content_alias, template_id, active FROM ' . $prefix . 'content ORDER BY content_alias'
    );
    if (!is_array($pages)) {
        $pages = array();
    }

    $missing = array();
    $ok = 0;
    foreach ($pages as $p) {
        if ((int) (isset($p['active']) ? $p['active'] : 0) !== 1) {
            continue;
        }
        $tid = (int) $p['template_id'];
        if (nt_layout_has_statistics($db, $prefix, $tid, $cache)) {
            $ok++;
        } else {
            $tname = $db->GetOne('SELECT name FROM ' . $prefix . 'layout_templates WHERE id = ?', array($tid));
            $missing[] = $p['content_alias'] . ' (template: ' . ($tname ? $tname : $tid) . ')';
        }
    }

    echo "Active pages with statistics tracking (via layout chain): {$ok}\n";
    echo 'Active pages MISSING statistics tag: ' . count($missing) . "\n";
    foreach ($missing as $line) {
        echo "  - {$line}\n";
    }

    $countUrl = $db->GetOne(
        "SELECT sitepref_value FROM {$prefix}siteprefs WHERE sitepref_name = ?",
        array('MAS_Statistics_mapi_pref_counturlaccess')
    );
    if ($countUrl === false || $countUrl === null || $countUrl === '') {
        $countUrl = $db->GetOne(
            "SELECT sitepref_value FROM {$prefix}siteprefs WHERE sitepref_name = ?",
            array('Statistics_mapi_pref_counturlaccess')
        );
    }
    echo "\ncounturlaccess preference: " . ($countUrl === '1' ? 'ON' : 'OFF (enable for per-URL article paths)') . "\n";
    exit(0);
} catch (Exception $e) {
    error_log('[MAS_Statistics] coverage audit failed');
    exit(1);
}
