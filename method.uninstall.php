<?php
if (!cmsms()) {
    exit;
}
if (!defined('MAS_STATISTICS_ROOT')) {
    define('MAS_STATISTICS_ROOT', dirname(__FILE__));
}
require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_schema.php';

$db = cmsms()->GetDb();
$dict = NewDataDictionary($db);
$pre = cms_db_prefix();
$keepShared = MAS_Statistics_Schema::legacyStatisticsInstalled();

if (!$keepShared) {
    $sqlarray = $dict->DropTableSQL($pre . 'module_stat_data');
    $dict->ExecuteSQLArray($sqlarray);
    $db->DropSequence($pre . 'module_stat_data_seq');

    $sqlarray = $dict->DropTableSQL($pre . 'module_stat_visitors');
    $dict->ExecuteSQLArray($sqlarray);
    $db->DropSequence($pre . 'module_stat_visitors_seq');

    $sqlarray = $dict->DropTableSQL($pre . 'module_stat_visitortrack');
    $dict->ExecuteSQLArray($sqlarray);

    $sqlarray = $dict->DropTableSQL($pre . 'module_stat_logstrings');
    $db->DropSequence($pre . 'module_stat_logstrings_seq');
    $dict->ExecuteSQLArray($sqlarray);

    $sqlarray = $dict->DropTableSQL($pre . 'module_stat_ipcache');
    $db->DropSequence($pre . 'module_stat_ipcache_seq');
    $dict->ExecuteSQLArray($sqlarray);

    $sqlarray = $dict->DropTableSQL($pre . 'module_stat_keyword_pages');
    $dict->ExecuteSQLArray($sqlarray);
}

$this->RemovePermission('Administrate Statistics');
$this->RemovePermission('View Statistics');
$this->RemovePreference();
$this->Audit(0, $this->lang('friendlyname'), $this->lang('uninstallmessage', $this->GetVersion()));
