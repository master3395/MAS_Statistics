<?php
if (!defined('CMS_VERSION')) {
    exit;
}
/**
 * Import Statistics Data Action
 */

if (!cmsms()) exit;

if (!$this->CheckPermission('Administrate Statistics')) {
    echo $this->lang("nopermission");
    return;
}

require_once dirname(__FILE__) . '/modules/export/DataImporter.php';

$importResult = null;
$errors = array();
$warnings = array();
$imported = null;
$maxImportBytes = 20 * 1024 * 1024;

if (isset($_FILES['import_file']) && $_FILES['import_file']['error'] == UPLOAD_ERR_OK) {
    $uploadedFile = $_FILES['import_file']['tmp_name'];
    
    if (file_exists($uploadedFile)) {
        $fileSize = @filesize($uploadedFile);
        if ($fileSize !== false && $fileSize > $maxImportBytes) {
            $errors[] = $this->Lang('import_file_too_large');
            $importResult = 'error';
        } else {
            $jsonData = ((is_readable($uploadedFile)) ? file_get_contents($uploadedFile) : false);
        
            if ($jsonData !== false && $jsonData !== '') {
                $importer = new StatisticsDataImporter($this);
                $success = $importer->importFromJSON($jsonData);
            
                if ($success) {
                    $importResult = 'success';
                    $imported = $importer->getImported();
                } else {
                    $importResult = 'error';
                }
            
                $errors = array_merge($errors, $importer->getErrors());
                $warnings = $importer->getWarnings();
            } else {
                $errors[] = $this->Lang('import_read_failed');
                $importResult = 'error';
            }
        }
    } else {
        $errors[] = 'Uploaded file not found';
        $importResult = 'error';
    }
} elseif (isset($_FILES['import_file'])) {
    $errors[] = 'File upload error: ' . (int)$_FILES['import_file']['error'];
    $importResult = 'error';
}

if ($importResult === 'error') {
    $this->Audit(0, $this->Lang('friendlyname'), $this->Lang('audit_statistics_import_failed'));
}

// Store results in session for display
if (!isset($_SESSION)) {
    session_start();
}
$_SESSION['statistics_import_result'] = $importResult;
$_SESSION['statistics_import_errors'] = $errors;
$_SESSION['statistics_import_warnings'] = $warnings;
$_SESSION['statistics_import_stats'] = $imported;

// Redirect back to exportimport tab
$returnid = isset($params['returnid']) ? $params['returnid'] : '';
$url = $this->CreateLink($id, 'defaultadmin', $returnid, '', array('activetab' => 'exportimport'), '', true);
$this->Redirect($id, 'defaultadmin', $returnid, array('activetab' => 'exportimport'));

?>
