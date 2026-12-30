<?php
if (!defined('CMS_VERSION')) {
  exit;
}
if (!isset($gCms)) {
  exit;
}
if (!$this->CheckPermission('Administrate Statistics')) {
  echo $this->lang("nopermission");
  return;
}
$smarty->assign('jsdetectstext',$this->lang("jsdetects"));
$smarty->assign('jsdetectshelp',$this->lang("jsdetectshelp"));
$smarty->assign('jsdetectsinput',$this->CreateInputCheckBox($id,"jsdetects","1",$this->jsdetects));

$smarty->assign('visitortrackingtext',$this->lang("visitortracking"));
$smarty->assign('visitortrackinghelp',$this->lang("visitortrackinghelp"));
$smarty->assign('visitortrackinginput',$this->CreateInputCheckBox($id,"visitortracking","1",$this->visitortracking));

$smarty->assign('iphandlingtext',$this->lang("iphandling"));
$smarty->assign('iphandlinghelp',$this->lang("iphandlinghelp"));
$iphandlings=array($this->Lang("iphandlingwhole")=>"whole", $this->Lang("iphandlinghalf")=>"half", $this->Lang("iphandlingnone")=>"none");
$smarty->assign('iphandlinginput',$this->CreateInputDropdown($id,"iphandling",$iphandlings,"",$this->iphandling));


$smarty->assign('keywordreplacementstext',$this->lang("keywordreplacements"));
$smarty->assign('keywordreplacementshelp',$this->lang("keywordreplacementshelp"));
$smarty->assign('keywordreplacementsinput',$this->CreateInputText($id,"keywordreplacements",$this->keywordreplacements,80,255));

$smarty->assign('singlekeywordstext',$this->lang("singlekeywords"));
$smarty->assign('singlekeywordshelp',$this->lang("singlekeywordshelp"));
$smarty->assign('singlekeywordsinput',$this->CreateInputCheckbox($id,"singlekeywords","1",$this->singlekeywords));

$smarty->assign('counturlaccesstext',$this->lang("counturlaccess"));
$smarty->assign('counturlaccesshelp',$this->lang("counturlaccesshelp"));
$smarty->assign('counturlaccessinput',$this->CreateInputCheckBox($id,"counturlaccess","1",$this->counturlaccess));

$smarty->assign('filterinternalrefererstext',$this->lang("filterinternalreferers"));
$smarty->assign('filterinternalreferershelp',$this->lang("filterinternalreferershelp"));
$smarty->assign('filterinternalreferersinput',$this->CreateInputCheckBox($id,"filterinternalreferers","1",$this->filterinternalreferers));


$smarty->assign('debuglogtext',$this->lang("debuglog"));
$smarty->assign('debugloginput',$this->CreateInputCheckBox($id,"debuglog","1",$this->debuglog));

$smarty->assign('debuglogleveltext',$this->lang("debugloglevel"));
$loglevels=array($this->Lang("logsparse")=>1, $this->Lang("logverbose")=>2, $this->Lang("logeverything")=>3);
$smarty->assign('debugloglevelinput',$this->CreateInputDropdown($id,"debugloglevel",$loglevels,"",$this->debugloglevel));

$smarty->assign('debuglog_frontend_text',$this->lang("debuglog_frontend"));
$smarty->assign('debuglog_frontend_help',$this->lang("debuglog_frontend_help"));
$smarty->assign('debuglog_frontend_input',$this->CreateInputCheckbox($id,"debuglog_frontend","1",$this->debuglog_frontend));

$smarty->assign('showdonationstabtext',$this->lang("showdonationstab"));
$smarty->assign('showdonationstabhelp',$this->lang("showdonationstabhelp"));
$showdonations = ($this->GetPreference("hidedonationstab") != $this->GetVersion()) ? 1 : 0;
$smarty->assign('showdonationstabinput',$this->CreateInputCheckBox($id,"showdonationstab","1",$showdonations));

$smarty->assign('maxlogagetext',$this->lang("maxlogage"));
//$smarty->assign('lines',$this->lang("lines"));
//$sizes=array("100"=>100,"500"=>500,"1000"=>1000,"5000"=>5000,$this->Lang("unlimited")=>-1);
$ages=array("1 ".$this->Lang("minute")=>(60),"1 ".$this->Lang("hour")=>(3600),"6 ".$this->Lang("hours")=>(3600*6),"12 ".$this->Lang("hours")=>(3600*12),"1 ".$this->Lang("day")=>(3600*24),"2 ".$this->Lang("day")=>(3600*48),"1 ".$this->Lang("week")=>(3600*24*7),$this->Lang("unlimited")=>-1);
$smarty->assign('maxlogagetext',$this->lang("maxlogage"));
$smarty->assign('maxlogageinput',$this->CreateInputDropDown($id,"maxlogage",$ages,-1,$this->GetPreference("maxlogage",(60*60*24*7))));


$smarty->assign('countrydetectiontext',$this->lang("countrydetection"));
$smarty->assign('countrydetectionhelp',$this->lang("countrydetectionhelp",array($this->geoipurl,$this->geoipurl)));
$countrydetections=array($this->Lang("superdomain")=>"superdomain",
  $this->Lang("geoip")=>"geoip",
  $this->Lang("disablecountrydetection")=>"disabled");
$smarty->assign('countrydetectioninput',$this->CreateInputDropDown($id,"countrydetection",$countrydetections,-1,$this->countrydetection));

$smarty->assign('adminsectiontext',$this->lang("adminsection"));
$smarty->assign('adminsectionhelptext',$this->lang("adminsectionhelp"));
// Admin section options - all available CMSMS admin sections
$adminsections=array(
  $this->Lang("extensions")=>"extensions",
  $this->Lang("content")=>"content",
  $this->Lang("siteadmin")=>"siteadmin",
  $this->Lang("usersgroups")=>"usersgroups",
  $this->Lang("layout")=>"layout",
  $this->Lang("ecommerce")=>"ecommerce"
);
$current_admin_section = $this->GetPreference(MAS_Statistics::PREF_ADMIN_SECTION, 'extensions');
$smarty->assign('adminsectioninput',$this->CreateInputDropDown($id,"adminsection",$adminsections,-1,$current_admin_section));

$smarty->assign('dateformattext',$this->lang("dateformat"));
$smarty->assign('dateformathelp',$this->lang("dateformathelp"));
$smarty->assign('dateformatinput',$this->CreateInputText($id,"dateformat",$this->dateformat, 50, 255));

$smarty->assign('statemailtext',$this->lang("statemail"));
$smarty->assign('statemailinput',$this->CreateInputText($id,"statemail",$this->statemail, 50, 255));

$smarty->assign('emailsubjecttext',$this->lang("emailsubject"));
$smarty->assign('emailsubjectinput',$this->CreateInputText($id,"emailsubject",$this->emailsubject, 50, 255));
$smarty->assign('emailsubjecthelp',$this->lang("emailsubjecthelp"));

$smarty->assign('topxtemplatetext',$this->lang("topxtemplate"));
$smarty->assign('topxtemplateinput',$this->CreateTextArea(false,$id,$this->topxtemplate,"topxtemplate","pagesmalltextarea"));
$smarty->assign('topxtemplatehelp',$this->lang("topxtemplatehelp"));

$emailintervals=array(
  $this->Lang("never")=>-1,
  $this->Lang("everyminute")=>(60),
  $this->Lang("everyhour")=>(2600),
  $this->Lang("onceaday")=>(3600*24),
  $this->Lang("onceaweek")=>(3600*24*7),
  $this->Lang("every2weeks")=>(3600*24*14),
  $this->Lang("onceamonth")=>(3600*24*31),
);
$smarty->assign('emailintervaltext',$this->lang("emailinterval"));
$smarty->assign('emailintervalinput',$this->CreateInputDropDown($id,"emailinterval",$emailintervals,-1,$this->emailinterval));

$emaildesigns=array(
  $this->Lang("emaildesign_current")=>"current",
  $this->Lang("emaildesign_fancy")=>"fancy",
);
$smarty->assign('emaildesigntext',$this->lang("emaildesign"));
$smarty->assign('emaildesignhelp',$this->lang("emaildesignhelp"));
$currentEmailDesign=$this->GetPreference(MAS_Statistics::PREF_EMAIL_DESIGN,"current");
if ($currentEmailDesign!=="fancy" && $currentEmailDesign!=="current") {
  $currentEmailDesign="current";
}
$smarty->assign('emaildesigninput',$this->CreateInputDropDown($id,"email_design",$emaildesigns,"",$currentEmailDesign));

$smarty->assign('submitsettings',$this->CreateInputSubmit($id,"savesettings",$this->lang("savesettings")));
$smarty->assign('submitsettingsemail',$this->CreateInputSubmit($id,"savesettingsemail",$this->lang("savesettingsemail")));
if (isset($params["show"])) {
  $smarty->assign('show',$this->CreateInputHidden($id,"show",$params["show"]));
}
$smarty->assign('startform',$this->CreateFormStart($id,"savesettings",$returnid,"post","",true));
$smarty->assign('endform',$this->CreateFormEnd());
$smarty->assign('module',$this);


echo $this->ProcessTemplate("settings.tpl");

require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_geoip.php';
$status = MAS_Statistics_GeoIP::status();
$creds = MAS_Statistics_GeoIP::maxmindCredentials();
$adminIp = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
$lookup = $adminIp !== '' ? MAS_Statistics_GeoIP::lookup($adminIp) : null;
echo '<div class="mas-stat-geoip-panel">';
echo '<h3>' . htmlspecialchars($this->Lang('geoip_settings_title'), ENT_QUOTES, 'UTF-8') . '</h3>';
if (empty($status['present'])) {
  echo '<p>' . htmlspecialchars($this->Lang('geoip_missing_banner'), ENT_QUOTES, 'UTF-8') . '</p>';
} else {
  echo '<p><strong>' . htmlspecialchars($this->Lang('geoip_active_db'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars($status['name'], ENT_QUOTES, 'UTF-8') . '</p>';
  echo '<p><strong>' . htmlspecialchars($this->Lang('geoip_built'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars($status['built_iso'] !== '' ? $status['built_iso'] : $this->Lang('unknown'), ENT_QUOTES, 'UTF-8');
  echo ' (' . (int) $status['age_days'] . ' ' . htmlspecialchars($this->Lang('days'), ENT_QUOTES, 'UTF-8') . ')</p>';
  echo '<p><strong>' . htmlspecialchars($this->Lang('geoip_city_available'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars($status['city'] ? $this->Lang('yes') : $this->Lang('no'), ENT_QUOTES, 'UTF-8') . '</p>';
}
if ($lookup) {
  $place = trim((string) $lookup->country_name . ' ' . (string) $lookup->city);
  echo '<p><strong>' . htmlspecialchars($this->Lang('geoip_test_lookup'), ENT_QUOTES, 'UTF-8') . ':</strong> ' . htmlspecialchars($place !== '' ? $place : $this->Lang('unknown'), ENT_QUOTES, 'UTF-8') . '</p>';
} else {
  echo '<p>' . htmlspecialchars($this->Lang('geoip_test_lookup_none'), ENT_QUOTES, 'UTF-8') . '</p>';
}
echo '<p>' . htmlspecialchars($this->Lang('geoip_maxmind_config_help'), ENT_QUOTES, 'UTF-8');
echo ' ' . htmlspecialchars($creds['license'] !== '' ? $this->Lang('geoip_maxmind_configured') : $this->Lang('geoip_maxmind_missing'), ENT_QUOTES, 'UTF-8') . '</p>';
echo $this->CreateFormStart($id, 'geoipupdate', $returnid, 'post', 'multipart/form-data');
echo '<p><input type="file" name="geoip_file" accept=".mmdb,.dat,.gz" /> ';
echo $this->CreateInputSubmit($id, 'uploadgeoip', $this->Lang('geoip_upload')) . '</p>';
echo $this->CreateFormEnd();
echo $this->CreateFormStart($id, 'geoipupdate', $returnid);
echo $this->CreateInputHidden($id, 'geoip_action', 'dbip_city') . $this->CreateInputSubmit($id, 'dbipcity', $this->Lang('geoip_download_dbip_city')) . ' ';
echo $this->CreateFormEnd();
echo $this->CreateFormStart($id, 'geoipupdate', $returnid);
echo $this->CreateInputHidden($id, 'geoip_action', 'dbip_country') . $this->CreateInputSubmit($id, 'dbipcountry', $this->Lang('geoip_download_dbip_country')) . ' ';
echo $this->CreateFormEnd();
echo $this->CreateFormStart($id, 'geoipupdate', $returnid);
echo $this->CreateInputHidden($id, 'geoip_action', 'maxmind_city') . $this->CreateInputSubmit($id, 'mmcity', $this->Lang('geoip_download_maxmind_city')) . ' ';
echo $this->CreateFormEnd();
echo $this->CreateFormStart($id, 'geoipupdate', $returnid);
echo $this->CreateInputHidden($id, 'geoip_action', 'maxmind_country') . $this->CreateInputSubmit($id, 'mmcountry', $this->Lang('geoip_download_maxmind_country'));
echo $this->CreateFormEnd();
echo '<p>' . htmlspecialchars($this->Lang('geoip_attribution'), ENT_QUOTES, 'UTF-8') . '</p>';
echo '</div>';
?>
