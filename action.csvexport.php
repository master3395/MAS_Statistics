<?php
if (!defined('CMS_VERSION')) {
    exit;
}
/**
 * CSV Export Action
 * Export statistics data to CSV
 */

if (!cmsms()) exit;

if (!$this->CheckPermission('Administrate Statistics')) {
    echo $this->lang("nopermission");
    return;
}

// Load CSV exporter module
require_once dirname(__FILE__) . '/modules/export/CSVExporter.php';
$csvExporter = new StatisticsCSVExporter($this);

// Get export type from parameters
$exportType = $params['type'] ?? 'summary';

// Export based on type
switch ($exportType) {
    case 'countries':
        $csvExporter->exportCountries();
        break;
    
    case 'cities':
        $csvExporter->exportCities();
        break;
    
    case 'browsers':
        $csvExporter->exportBrowsers();
        break;
    
    case 'os':
        $csvExporter->exportOperatingSystems();
        break;
    
    case 'referers':
        $csvExporter->exportReferers();
        break;
    
    case 'pages':
        $csvExporter->exportPages();
        break;
    
    case 'all':
        $csvExporter->exportAll();
        break;
    
    case 'summary':
    default:
        $csvExporter->exportSummary();
        break;
}
?>

