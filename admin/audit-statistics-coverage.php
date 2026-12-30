<?php
/**
 * List active pages whose layout chain lacks {MAS_Statistics} or {Statistics}.
 * Run from CMSMS root context after copying, or from this module path with CMS bootstrap.
 */
if (!isset($_SERVER['HTTP_HOST'])) {
    // CLI is allowed.
}
$root = dirname(__DIR__, 3);
if (!is_file($root . '/include.php')) {
    $root = dirname(__DIR__, 2);
}
if (!is_file($root . '/include.php')) {
    fwrite(STDERR, "CMS Made Simple include.php not found\n");
    exit(1);
}
require_once $root . '/include.php';

try {
    $db = cmsms()->GetDb();
    $pre = cms_db_prefix();
    $pages = $db->GetArray('SELECT content_id, content_alias, template_id FROM ' . $pre . 'content WHERE active=1');
    if (!is_array($pages)) {
        $pages = array();
    }
    $missing = 0;
    foreach ($pages as $page) {
        $tid = isset($page['template_id']) ? (int) $page['template_id'] : 0;
        $tpl = $db->GetOne('SELECT content FROM ' . $pre . 'templates WHERE id=?', array($tid));
        $hay = (string) $tpl;
        $ok = (strpos($hay, '{MAS_Statistics}') !== false) || (strpos($hay, '{Statistics}') !== false);
        if (!$ok) {
            $missing++;
            echo (isset($page['content_alias']) ? $page['content_alias'] : $page['content_id']) . "\n";
        }
    }
    echo "Missing tag count: $missing\n";
    exit(0);
} catch (Exception $e) {
    error_log('[MAS_Statistics] coverage audit failed');
    exit(1);
}
