<?php
if (!cmsms())exit;
if (!$this->CheckPermission('Administrate Statistics')) {
  echo $this->lang("nopermission");
  return;
}
if ($this->topxtemplate=="") {
  $this->topxtemplate=$this->GetTopXTemplate(true);
  $this->SetPreference($this->topxtemplate);
}
if ($this->emailtemplate=="") {
  $this->emailtemplate=$this->GetEmailTemplate(true);
  $this->SetPreference($this->emailtemplate);
}


$smarty->assign('topxtemplatetext',$this->lang("topxtemplate"));
$smarty->assign('topxtemplate',$this->topxtemplate);
$smarty->assign('topxtemplatehelp',$this->lang("topxtemplatehelp"));
$smarty->assign('topxtemplateparams',"{\$entry->index} {\$entry->fulllink} {\$entry->href} {\$entry->title} {\$entry->menutitle}  {\$entry->alias}");
$smarty->assign('emailtemplatetext',$this->lang("emailtemplate"));
$smarty->assign('emailtemplate',$this->emailtemplate);
$smarty->assign('emailtemplatehelp',$this->lang("emailtemplatehelp"));
$smarty->assign('emailtemplateparams',"{\$total}, {\$pageviews}, {\$today}, {\$thisweek}, {\$thismonth}, {\$thisyear}, {\$topbrowser}, {\$topos}, {\$topcountry}, {\$totalsinceemail}, {\$pageviewssinceemail}, {\$total_grouped}, {\$total_human}, {\$pageviews_grouped}, {\$pageviews_human}, {\$today_grouped}, {\$today_human}, {\$thisweek_grouped}, {\$thisweek_human}, {\$thismonth_grouped}, {\$thismonth_human}, {\$thisyear_grouped}, {\$thisyear_human}, {\$totalsinceemail_grouped}, {\$totalsinceemail_human}, {\$pageviewssinceemail_grouped}, {\$pageviewssinceemail_human}");

$smarty->assign('emailfancytext',$this->lang("emailtemplate_fancy"));
$smarty->assign('emailtemplate_fancy',$this->emailtemplate_fancy);
$smarty->assign('emailfancyhelp',$this->lang("emailtemplate_fancyhelp"));

$smarty->assign('submittopx',$this->CreateInputSubmit($id,"savetopxtemplate",$this->lang("savetopx")));
$smarty->assign('submitemail',$this->CreateInputSubmit($id,"saveemailtemplate",$this->lang("saveemail")));

$smarty->assign('resetemail',$this->CreateInputSubmit($id,"resetemailtemplate",$this->lang("resetemail"),"","",$this->Lang("confirmresetemail")));
$smarty->assign('submitemailfancy',$this->CreateInputSubmit($id,"saveemailtemplate_fancy",$this->lang("saveemailfancy")));
$smarty->assign('resetemailfancy',$this->CreateInputSubmit($id,"resetemailtemplate_fancy",$this->lang("resetemailfancy"),"","",$this->Lang("confirmresetemailfancy")));
$smarty->assign('resettopx',$this->CreateInputSubmit($id,"resettopxtemplate",$this->lang("resettopx"),"","",$this->Lang("confirmresettopx")));

if (isset($params["show"])) {
  $smarty->assign('show',$this->CreateInputHidden($id,"show",$params["show"]));
}
$smarty->assign('startform1',$this->CreateFormStart($id,"savetemplates",$returnid,"post","",true));
$smarty->assign('endform1',$this->CreateFormEnd());
$smarty->assign('startform2',$this->CreateFormStart($id,"savetemplates",$returnid,"post","",true));
$smarty->assign('endform2',$this->CreateFormEnd());
$smarty->assign('startform3',$this->CreateFormStart($id,"savetemplates",$returnid,"post","",true));
$smarty->assign('endform3',$this->CreateFormEnd());


echo $this->ProcessTemplate("templates.tpl");
?>