<?php
if (!defined('CMS_VERSION')) {
    exit;
}
if (!cmsms()) exit;

if (!$this->CheckPermission('Administrate Statistics')) {
    echo $this->lang("nopermission");
    return;
}

// Get import results from session if available
$importResult = null;
$importErrors = array();
$importWarnings = array();
$importStats = null;

if (isset($_SESSION['statistics_import_result'])) {
    $importResult = $_SESSION['statistics_import_result'];
    $importErrors = isset($_SESSION['statistics_import_errors']) ? $_SESSION['statistics_import_errors'] : array();
    $importWarnings = isset($_SESSION['statistics_import_warnings']) ? $_SESSION['statistics_import_warnings'] : array();
    $importStats = isset($_SESSION['statistics_import_stats']) ? $_SESSION['statistics_import_stats'] : null;
    
    // Clear session data
    unset($_SESSION['statistics_import_result']);
    unset($_SESSION['statistics_import_errors']);
    unset($_SESSION['statistics_import_warnings']);
    unset($_SESSION['statistics_import_stats']);
}

$smarty->assign('exportimporttitle', $this->lang('exportimport'));
$smarty->assign('exporttitle', $this->lang('exportdata'));
$smarty->assign('importtitle', $this->lang('importdata'));
$smarty->assign('exportdesc', $this->lang('exportdesc'));
$smarty->assign('importdesc', $this->lang('importdesc'));
$smarty->assign('exportbutton', $this->lang('exportbutton'));
$smarty->assign('exportwithcache', $this->lang('exportwithcache'));
$smarty->assign('importbutton', $this->lang('importbutton'));
$smarty->assign('selectfile', $this->lang('selectfile'));

// Create export buttons using forms (like other pages)
$exportformstart = $this->CreateFormStart($id, 'exportdata', $returnid, 'get', '', true);
$exportformend = $this->CreateFormEnd();
$exportcacheformstart = $this->CreateFormStart($id, 'exportdata', $returnid, 'get', '', true, '', array('cache' => '1'));
$exportcacheformend = $this->CreateFormEnd();
$pdfexportformstart = $this->CreateFormStart($id, 'exportpdf', $returnid, 'get', '', true);
$pdfexportformend = $this->CreateFormEnd();
$csvexportformstart = $this->CreateFormStart($id, 'csvexport', $returnid, 'get', '', true);
$csvexportformend = $this->CreateFormEnd();
$smarty->assign('exportformstart', $exportformstart);
$smarty->assign('exportformend', $exportformend);
$smarty->assign('exportcacheformstart', $exportcacheformstart);
$smarty->assign('exportcacheformend', $exportcacheformend);
$smarty->assign('pdfexportformstart', $pdfexportformstart);
$smarty->assign('pdfexportformend', $pdfexportformend);
$smarty->assign('exportbutton_submit', $this->CreateInputSubmit($id, 'exportdata', $this->lang('exportbutton')));
$smarty->assign('exportcachebutton_submit', $this->CreateInputSubmit($id, 'exportdata', $this->lang('exportwithcache')));
$smarty->assign('exportpdf', $this->lang('exportpdf'));
$smarty->assign('exportpdfbutton_submit', $this->CreateInputSubmit($id, 'exportpdf', $this->lang('exportpdf')));
$smarty->assign('exportpdfdesc', $this->lang('exportpdfdesc'));
$smarty->assign('csvexportformstart', $csvexportformstart);
$smarty->assign('csvexportformend', $csvexportformend);
$smarty->assign('exportcsvbutton_submit', $this->CreateInputSubmit($id, 'csvexport', $this->lang('csvexport')));
$smarty->assign('exportcsvdesc', $this->lang('csvexportinfo'));

$smarty->assign('importformstart', $this->CreateFormStart($id, 'importdata', $returnid, 'post', 'multipart/form-data', true));
$smarty->assign('importformend', $this->CreateFormEnd());
// Create file input using standard CMSMS method or direct HTML
$importfileinput = '<input type="file" name="import_file" id="' . $id . 'import_file" accept="application/json,.json" size="50" required />';
$smarty->assign('importfileinput', $importfileinput);
$smarty->assign('importbutton_submit', $this->CreateInputSubmit($id, 'action_importdata', $this->lang('importbutton')));

// Import results
$smarty->assign('importresult', $importResult);
$smarty->assign('importerrors', $importErrors);
$smarty->assign('importwarnings', $importWarnings);
$smarty->assign('importstats', $importStats);

if (isset($params["show"])) {
    $smarty->assign('show', $this->CreateInputHidden($id, "show", $params["show"]));
}

echo $this->ProcessTemplate("exportimport.tpl");

?>
