<?php
if (!defined('CMS_VERSION')) {
    exit;
}
/**
 * Export Statistics Data Action
 */

if (!cmsms()) exit;

if (!$this->CheckPermission('Administrate Statistics')) {
    echo $this->lang("nopermission");
    return;
}

require_once dirname(__FILE__) . '/modules/export/DataExporter.php';

$includeCache = isset($params['cache']) && (string)$params['cache'] === '1';

$exporter = new StatisticsDataExporter($this);
$exporter->downloadExport($includeCache);

?>
