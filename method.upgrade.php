<?php
if (!cmsms())exit;

$this->SetPreference("hidedonationstab",0);

$current_version = $oldversion;
$db =cmsms()->GetDb();
$taboptarray = array('mysql' => 'TYPE=MyISAM');
$dict = NewDataDictionary($db);
switch ($current_version) {
  case "0.4": // ?
    $this->RemovePermission('Reset Statistics');
    $this->CreatePermission('Administrate Statistics', $this->Lang('permission'));

    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "lastpage I");
    $dict->ExecuteSQLArray($sqlarray);
    $current_version = "0.5";
  case "0.5":
  case "0.5.1":
  case "0.6.1":
    $sqlarray = $dict->AlterColumnSQL(cms_db_prefix()."module_stat_data", "seckey C(255)");
    $dict->ExecuteSQLArray($sqlarray);
    $current_version = "0.6.2";
  case "0.7.0": {
    //Log strings, for debugging
    $flds = "
					id I key,
			    time I,
			    info C(255)
				";
    $sqlarray = $dict->CreateTableSQL(cms_db_prefix()."module_stat_logstrings", $flds, $taboptarray);
    $dict->ExecuteSQLArray($sqlarray);
    $db->CreateSequence(cms_db_prefix()."module_stat_logstrings_seq");    
  }
  case "0.8.0b1" :
  case "0.8.0b2" :
  case "0.8.0" : {
  	$this->CreatePermission('View Statistics', $this->Lang('viewpermission'));  
  }
  case "0.8.0b3" : {
  	$flds = "
			id I key,
			time I,
			ip C(32),
			host C(255)
		";
    $sqlarray = $dict->CreateTableSQL(cms_db_prefix()."module_stat_dnscache", $flds, $taboptarray);
    $dict->ExecuteSQLArray($sqlarray);
		$db->CreateSequence(cms_db_prefix()."module_stat_dnscache_seq");
  }
  case "0.9.0b1" : {
    $this->ResetData("count_country");
  }
  case "0.9.0b2" :
  case "0.9.0" : {
    //Visitor track
    $flds = "
			visitorid I,
			accesstime I,
			pageid I,
      info X
			";
    $sqlarray = $dict->CreateTableSQL(cms_db_prefix()."module_stat_visitortrack", $flds, $taboptarray);
    $dict->ExecuteSQLArray($sqlarray);
  }
  case "0.9.1" :
  case "0.9.2" :
  case "0.9.3" :
  case "0.9.9" : {
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "remotehost C(255)");
    $dict->ExecuteSQLArray($sqlarray);

    $sqlarray = $dict->DropTableSQL(cms_db_prefix()."module_stat_ipcache");
    $db->DropSequence(cms_db_prefix()."module_stat_ipcache_seq");
    $dict->ExecuteSQLArray($sqlarray);
  }
  case "1.0" :
  case "1.0.1" :
  case "1.0.2" : {
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "pagecount I");
    $dict->ExecuteSQLArray($sqlarray);
  }
  case "1.1.1" : {
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "referer C(255)");
    $dict->ExecuteSQLArray($sqlarray);
  }
  case '1.2':
  case '1.2.1':
  case '1.2.1.2':
  
    # fixes cases when the default templates were not installed: attempts to avoid overwritting customized templates
    $test = $this->GetPreference("topxtemplate");
    if( empty($test) ) $this->SetPreference("topxtemplate", $this->GetTopXTemplate(true));
    
    $test = $this->GetPreference("emailtemplate");
    if( empty($test) ) $this->SetPreference("emailtemplate", $this->GetEmailTemplate(true));

  case '2.0.0':
    # Version 2.0.0 - Major enhancement release
    # Added: City Analytics, CSV/PDF Export, and other advanced analytics features
    # Added: Enhanced Bounce Analytics, Mobile Deep Dive, Visitor Journey, Search Keywords
    # Added: Date Range Filters, GeoIP2 integration with GeoLite2-City
    
    # Add enhanced tracking columns to visitors table
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "country C(10)");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "city C(100)");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "region C(100)");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "timezone C(50)");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "latitude N(10.7)");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "longitude N(10.7)");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "is_mobile I1");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "is_tablet I1");
    $dict->ExecuteSQLArray($sqlarray);
    
    $sqlarray = $dict->AddColumnSQL(cms_db_prefix()."module_stat_visitors", "device_type C(50)");
    $dict->ExecuteSQLArray($sqlarray);
    
    # Create keyword-page correlation table
    $flds = "
      id I KEY,
      keyword C(255),
      page C(255),
      created I
    ";
    $sqlarray = $dict->CreateTableSQL(cms_db_prefix()."module_stat_keyword_pages", $flds, $taboptarray);
    $dict->ExecuteSQLArray($sqlarray);
    $db->CreateSequence(cms_db_prefix()."module_stat_keyword_pages_seq");
    
    // Fall through for 2.0.1+ preference-only / idempotent post-switch updates
  case '2.0.1':
  case '2.0.2':
  case '2.0.3':
  case '2.0.4':
  case '2.0.5':
  case '2.0.6':
  case '2.0.7':
  case '2.0.8':
  case '2.0.9':
  case '2.0.10':
  case '2.0.11':
  case '2.0.12':
  case '2.0.13':
  case '2.0.14':
  case '2.0.15':
    break;
}


// Fancy email: upgrade saved template to readable layout when still using legacy {$total} markup.
$fancySaved = $this->GetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY, '');
if ($fancySaved !== null && trim((string) $fancySaved) !== '' && strpos((string) $fancySaved, 'total_grouped') === false) {
  $this->SetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY, $this->GetFancyEmailTemplate(true));
}
// Dual email report designs: seed fancy template when preference is empty (idempotent).
$testFancy = $this->GetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY, '');
if ($testFancy === null || trim((string)$testFancy) === '') {
  $this->SetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY, $this->GetFancyEmailTemplate(true));
}

// Admin stat list pagination default (idempotent).
$testAsp = $this->GetPreference(MAS_Statistics::PREF_ADMIN_STAT_PER_PAGE, '');
if ($testAsp === null || $testAsp === '') {
  $this->SetPreference(MAS_Statistics::PREF_ADMIN_STAT_PER_PAGE, '10');
}

$feDbg = $this->GetPreference(MAS_Statistics::PREF_DEBUGLOG_FRONTEND, null);
if ($feDbg === null || $feDbg === '') {
  $this->SetPreference(MAS_Statistics::PREF_DEBUGLOG_FRONTEND, '0');
}

// 2.0.1 performance indexes (idempotent; safe on every upgrade run)
$config = cmsms()->GetConfig();
$dbname = isset($config['db_name']) ? (string)$config['db_name'] : '';
if ($dbname !== '') {
  $pre = cms_db_prefix();
  $ensureIndex = function ($tableName, $indexName, $columns) use ($db, $dbname, $dict) {
    $cnt = (int)$db->GetOne(
      "SELECT COUNT(*) FROM information_schema.statistics WHERE table_schema=? AND table_name=? AND index_name=?",
      array($dbname, $tableName, $indexName)
    );
    if ($cnt === 0) {
      $sqlarray = $dict->CreateIndexSQL($indexName, $tableName, $columns);
      $dict->ExecuteSQLArray($sqlarray);
    }
  };
  $ensureIndex($pre.'module_stat_visitors', 'idx_stat_visitors_lastseen', 'lastseen');
  $ensureIndex($pre.'module_stat_data', 'idx_stat_data_name_value', 'name,value');
  $tblVisitors = $pre.'module_stat_visitors';
  $sqlarray = $dict->AlterColumnSQL($tblVisitors, 'remoteaddr C(45)');
  if (is_array($sqlarray) && count($sqlarray) > 0) {
    $dict->ExecuteSQLArray($sqlarray);
  }
}

if (!defined('MAS_STATISTICS_ROOT')) {
  define('MAS_STATISTICS_ROOT', dirname(__FILE__));
}
require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_schema.php';
MAS_Statistics_Schema::copyLegacyPreferences($this);
$preKw = cms_db_prefix();
if (!MAS_Statistics_Schema::tableExists($db, $preKw . 'module_stat_keyword_pages')) {
  $fldsKw = "
			id I KEY,
			keyword C(255),
			page C(255),
			created I
		";
  $sqlarray = $dict->CreateTableSQL($preKw . 'module_stat_keyword_pages', $fldsKw, $taboptarray);
  $dict->ExecuteSQLArray($sqlarray);
  try {
    $db->CreateSequence($preKw . 'module_stat_keyword_pages_seq');
  } catch (Exception $e) {
    error_log('[MAS_Statistics] keyword_pages sequence');
  }
}

$this->Audit(0, $this->lang('friendlyname'), $this->lang('upgrademessage',$this->GetVersion()));

// Fix file permissions to allow module uninstallation
// This ensures all files and directories have correct permissions after upgrade
$module_dir = dirname(__FILE__);
if (is_dir($module_dir)) {
    try {
        // Function to recursively set permissions
        $fixPermissions = function($dir) use (&$fixPermissions) {
            if (!is_dir($dir)) return;
            
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            
            foreach ($iterator as $item) {
                $path = $item->getPathname();
                
                if ($item->isDir()) {
                    // Set directories to 755
                    chmod($path, 0755);
                } else {
                    // Set files to 644, except .sh files which should be 755
                    if (substr($path, -3) === '.sh') {
                        chmod($path, 0755);
                    } else {
                        chmod($path, 0644);
                    }
                }
            }
            
            chmod($dir, 0755);
        };
        
        $fixPermissions($module_dir);
    } catch (Exception $e) {
        // Log error but don't fail upgrade
        error_log('Statistics module: Failed to set permissions during upgrade - ' . $e->getMessage());
    }
}

?>
