<?php
if (!defined('CMS_VERSION')) {
	exit;
}
if (!cmsms())exit;
if (!$this->CheckPermission('Administrate Statistics')) {
	echo $this->lang("nopermission");
	return;
}

$prev_dbg = $this->GetPreference("debuglog", "0");
$prev_fe = $this->GetPreference(MAS_Statistics::PREF_DEBUGLOG_FRONTEND, "0");


if (isset($params["countrydetection"])) {
  $currentsetting=$this->GetPreference("countrydetection","superdomain");
  if ($params["countrydetection"]!=$currentsetting) {
    // Statistics preservation: Do NOT reset country data when changing detection method
    // Original line removed: $this->ResetData("count_country");
    $this->SetPreference("countrydetection",$params["countrydetection"]);
  }
}

if (isset($params["iphandling"])) $this->SetPreference("iphandling",$params["iphandling"]);

if (isset($params["maxlogage"])) $this->SetPreference("maxlogage",$params["maxlogage"]);
if (isset($params["loglinesperpage"])) $this->SetPreference("loglinesperpage",$params["loglinesperpage"]);
if (isset($params["emailinterval"])) {
	if ($params["emailinterval"]!=-1) {
		$this->SetPreference("lastemailtime",time());
	}
	$this->SetPreference("emailinterval",$params["emailinterval"]);
}
if (isset($params["statemail"])) $this->SetPreference("statemail",$params["statemail"]);
if (isset($params["email_design"])) {
  $d = trim((string)$params["email_design"]);
  if ($d === 'fancy' || $d === 'current') {
    $this->SetPreference(MAS_Statistics::PREF_EMAIL_DESIGN, $d);
  }
}
if (isset($params["emailsubject"])) {
  $sub = trim((string)$params["emailsubject"]);
  $this->SetPreference("emailsubject", $sub !== '' ? $sub : Statistics::DEFAULT_EMAIL_SUBJECT);
}
// Handle admin section setting with validation (same pattern as other parameters)
if (isset($params["adminsection"])) {
  $admin_sections = array(
    'extensions' => 'Extensions',
    'content' => 'Content',
    'siteadmin' => 'Site Admin',
    'usersgroups' => 'User Management',
    'layout' => 'Layout',
    'ecommerce' => 'E-Commerce'
  );
  $admin_section = trim($params["adminsection"]);
  if (array_key_exists($admin_section, $admin_sections)) {
    $old_section = $this->GetPreference(MAS_Statistics::PREF_ADMIN_SECTION, 'extensions');
    $this->SetPreference(MAS_Statistics::PREF_ADMIN_SECTION, $admin_section);
    
    // If admin section changed, clear cache to force menu refresh
    if ($old_section != $admin_section) {
      $gCms = cmsms();
      // Clear admin menu cache if method exists
      if ($gCms && method_exists($gCms, 'ClearAdminMenuCache')) {
        $gCms->ClearAdminMenuCache();
      }
      // Clear general CMS cache
      if ($gCms && method_exists($gCms, 'ClearCache')) {
        $gCms->ClearCache();
      }
      // Force admin menu regeneration by clearing module operations cache
      $modops = $gCms->GetModuleOperations();
      if ($modops && method_exists($modops, 'ClearCache')) {
        $modops->ClearCache();
      }
    }
  }
}

$message=$this->Lang("settingssaved");
if (isset($params["savesettingsemail"])) {
  $sent = $this->SendEmailStats(true);
  if ($sent === true) {
    $message = $this->Lang("settingssavedemail");
  } else {
    $message = $this->Lang("settingssavedemail_failed");
    $detail = trim((string) $this->GetPreference("last_email_send_error", ""));
    if ($detail !== "") {
      $message .= " " . $this->Lang("settingssavedemail_failed_detail", $detail);
    }
  }
}

if (isset($params["keywordreplacements"])) $this->SetPreference("keywordreplacements",$params["keywordreplacements"]);

if (isset($params["singlekeywords"])) {
	$this->SetPreference("singlekeywords","1");
} else {
	$this->SetPreference("singlekeywords","0");
}

if (isset($params["jsdetects"])) {
	$this->SetPreference("jsdetects","1");
} else {
	$this->SetPreference("jsdetects","0");
}

if (isset($params["visitortracking"])) {
	$this->SetPreference("visitortracking","1");
} else {
	$this->SetPreference("visitortracking","0");
}

if (isset($params["counturlaccess"])) {
	$this->SetPreference("counturlaccess","1");
} else {
	$this->SetPreference("counturlaccess","0");
}

if (isset($params["filterinternalreferers"])) {
	$this->SetPreference("filterinternalreferers","1");
} else {
	$this->SetPreference("filterinternalreferers","0");
}

if (isset($params["debugloglevel"])) $this->SetPreference("debugloglevel",$params["debugloglevel"]);

if (isset($params["debuglog"])) {
	$this->SetPreference("debuglog","1");
} else {
	$this->SetPreference("debuglog","0");
	$db=cmsms()->GetDb();
	$sql="DELETE FROM ".cms_db_prefix()."module_stat_logstrings";
	$db->Execute($sql);
}
if (isset($params["debuglog_frontend"])) {
	$this->SetPreference(MAS_Statistics::PREF_DEBUGLOG_FRONTEND, "1");
} else {
	$this->SetPreference(MAS_Statistics::PREF_DEBUGLOG_FRONTEND, "0");
}

$new_dbg = $this->GetPreference("debuglog", "0");
$new_fe = $this->GetPreference(MAS_Statistics::PREF_DEBUGLOG_FRONTEND, "0");
if ($prev_dbg !== "1" && $new_dbg === "1") {
	$this->Audit(0, $this->Lang('friendlyname'), $this->Lang('audit_debug_enabled'));
}
if ($new_dbg === "1" && $prev_fe !== "1" && $new_fe === "1") {
	$this->Audit(0, $this->Lang('friendlyname'), $this->Lang('audit_debug_frontend_enabled'));
}

// Handle Donations tab visibility setting
if (isset($params["showdonationstab"])) {
	// Show donations tab - set to 0 (or anything != version)
	$this->SetPreference("hidedonationstab", "0");
} else {
	// Hide donations tab - set to current version
	$this->SetPreference("hidedonationstab", $this->GetVersion());
}
/*$this->ReadSettings();
 $this->ShowMessage($this->Lang("settingssaved"));
 */

//$this->SaveSettings($id,$params);
//$this->ShowStat($id,$returnid,99);

$show="";if (isset($params["show"])) $show=$params["show"];
$this->Redirect($id, 'defaultadmin', '', array("module_message"=>$message,"activetab"=>"settings","show"=>$show));
?>