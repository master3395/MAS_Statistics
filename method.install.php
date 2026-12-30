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
$taboptarray = array('mysql' => 'TYPE=MyISAM');
$pre = cms_db_prefix();

$createIfMissing = function ($table, $flds, $seq = '') use ($db, $dict, $taboptarray) {
    if (!MAS_Statistics_Schema::tableExists($db, $table)) {
        $sqlarray = $dict->CreateTableSQL($table, $flds, $taboptarray);
        $dict->ExecuteSQLArray($sqlarray);
    }
    if ($seq !== '') {
        try {
            $db->CreateSequence($seq);
        } catch (Exception $e) {
            // Sequence may already exist when reusing Statistics tables.
        }
    }
};

$flds = "
			id I KEY,
			name C(80),
			seckey C(255),
			value I,
			updated I
		";
$createIfMissing($pre . 'module_stat_data', $flds, $pre . 'module_stat_data_seq');
try {
    $sqlarray = $dict->CreateIndexSQL('idx_stat_data_name_value', $pre . 'module_stat_data', 'name,value');
    $dict->ExecuteSQLArray($sqlarray);
} catch (Exception $e) {
    // Index may already exist.
}

$flds = "
			id I KEY,
			sessionid C(80),
			remoteaddr C(45),
      remotehost C(255),
      country C(10),
      city C(100),
      region C(100),
      timezone C(50),
      latitude N(10.7),
      longitude N(10.7),
      is_mobile I1,
      is_tablet I1,
      device_type C(50),
			lastpage I,
			lastseen I,
      pagecount I,
      referer C(255)
		";
$createIfMissing($pre . 'module_stat_visitors', $flds, $pre . 'module_stat_visitors_seq');
try {
    $sqlarray = $dict->CreateIndexSQL('idx_stat_visitors_lastseen', $pre . 'module_stat_visitors', 'lastseen');
    $dict->ExecuteSQLArray($sqlarray);
} catch (Exception $e) {
}

$flds = "
			id I KEY,
			keyword C(255),
			page C(255),
			created I
		";
$createIfMissing($pre . 'module_stat_keyword_pages', $flds, $pre . 'module_stat_keyword_pages_seq');

$flds = "
			visitorid I,
			accesstime I,
			pageid I,
      info X
			";
$createIfMissing($pre . 'module_stat_visitortrack', $flds);

$flds = "
			id I key,
			time I,
			info C(255)
		";
$createIfMissing($pre . 'module_stat_logstrings', $flds, $pre . 'module_stat_logstrings_seq');

$this->CreatePermission('Administrate Statistics', $this->Lang('permission'));
$this->CreatePermission('View Statistics', $this->Lang('viewpermission'));

MAS_Statistics_Schema::copyLegacyPreferences($this);

$defaults = array(
    'activelimit' => 300,
    'visitorlimit' => 1800,
    'showdaylimit' => 31,
    'showweeklimit' => 52,
    'showmonthlimit' => 12,
    'showyearlimit' => 10,
    'showbrowserlimit' => -1,
    'showoslimit' => -1,
    'showcountrylimit' => -1,
    'visitor_list_limit' => 500,
    'frontend_cleanup_interval' => 120,
    'charttype' => 'text',
    'ignoreips' => '',
    'debuglog' => 0,
    MAS_Statistics::PREF_DEBUGLOG_FRONTEND => '0',
    MAS_Statistics::PREF_EMAIL_DESIGN => 'current',
    MAS_Statistics::PREF_ADMIN_STAT_PER_PAGE => '10',
);
foreach ($defaults as $key => $value) {
    $cur = $this->GetPreference($key, null);
    if ($cur === null || $cur === '') {
        $this->SetPreference($key, $value);
    }
}
if ($this->GetPreference('last_reset', '') === '') {
    $this->SetPreference('last_reset', time());
}
if ($this->GetPreference('topxtemplate', '') === '') {
    $this->SetPreference('topxtemplate', $this->GetTopXTemplate(true));
}
if ($this->GetPreference('emailtemplate', '') === '') {
    $this->SetPreference('emailtemplate', $this->GetEmailTemplate(true));
}
if ($this->GetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY, '') === '') {
    $this->SetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY, $this->GetFancyEmailTemplate(true));
}

$this->Audit(0, $this->lang('friendlyname'), $this->Lang('installmessage', $this->GetVersion()));
MAS_Statistics_Schema::fixPermissions(dirname(__FILE__));
