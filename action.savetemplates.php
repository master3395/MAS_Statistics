<?php
if (!defined('CMS_VERSION')) {
	exit;
}
if (!cmsms())exit;
if (!$this->CheckPermission('Administrate Statistics')) {
	echo $this->lang("nopermission");
	return;
}
$message=$this->Lang("templatesaved");
if (isset($params["resettopxtemplate"])) {
  $this->SetPreference("topxtemplate",$this->GetTopXTemplate(true));
  $message=$this->Lang("templatereset");
} else {
  if (isset($params["topxtemplate"])) {
    $this->SetPreference("topxtemplate",$params["topxtemplate"]);
  }
}
if (isset($params["resetemailtemplate"])) {
  $this->SetPreference("emailtemplate",$this->GetEmailTemplate(true));
  $message=$this->Lang("templatereset");
} else {
  if (isset($params["emailtemplate"])) $this->SetPreference("emailtemplate",$params["emailtemplate"]);
}
if (isset($params["resetemailtemplate_fancy"])) {
  $this->SetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY,$this->GetFancyEmailTemplate(true));
  $message=$this->Lang("templatereset");
} else {
  if (isset($params["emailtemplate_fancy"])) {
    $this->SetPreference(MAS_Statistics::PREF_EMAIL_TEMPLATE_FANCY,$params["emailtemplate_fancy"]);
  }
}

$show="";if (isset($params["show"])) $show=$params["show"];
$this->Redirect($id, 'defaultadmin', '', array("module_message"=>$message,"activetab"=>"templates","show"=>$show));
?>