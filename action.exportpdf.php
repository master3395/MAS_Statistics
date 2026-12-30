<?php
if (!defined('CMS_VERSION')) {
    exit;
}
/**
 * Export Statistics as PDF Report Action
 */

if (!cmsms()) exit;

if (!$this->CheckPermission('Administrate Statistics')) {
    echo $this->lang("nopermission");
    return;
}

require_once dirname(__FILE__) . '/modules/export/PDFReporter.php';

$pdfReporter = new StatisticsPDFReporter($this);
$pdfReporter->exportToPDF();
