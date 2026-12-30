<?php
if (!cmsms())exit;
if (!$this->CheckPermission('Administrate Statistics')) {
  echo $this->lang("nopermission");
  return;
}

$smarty->assign('startform',$this->CreateFormStart($id,"resetdata",$returnid,"post","",true));
$smarty->assign('endform',$this->CreateFormEnd());
if (isset($params["show"])) {
  $smarty->assign('show',$this->CreateInputHidden($id,"show",$params["show"]));
}
$smarty->assign('submitresetall',$this->CreateInputSubmit($id,"resetall",$this->lang("resetall"),"","",$this->Lang("confirmresetall")));
$smarty->assign('submitresetdata',$this->CreateInputSubmit($id,"resetdata",$this->lang("resetdata"),"","",$this->Lang("confirmresetdata")));
$smarty->assign('submitresetvisitors',$this->CreateInputSubmit($id,"resetvisitors",$this->lang("resetvisitors"),"","",$this->Lang("confirmresetvisitors")));

$smarty->assign('forcepageviews',$this->CreateInputText($id,"forcepageviews",""));
$smarty->assign('forcevisitors',$this->CreateInputText($id,"forcevisitors",""));

$smarty->assign('currentvisitors',$this->lang('currently')." ".$this->GetValue("count_total","",0));
$smarty->assign('currentpageviews',$this->lang('currently')." ".$this->GetValue("count_total_pageviews","",0));

$smarty->assign('forcepageviewstext',$this->lang('forcepageviews'));
$smarty->assign('forcevisitorstext',$this->lang('forcevisitors'));
$smarty->assign('resetdatatext',$this->lang('resetdata'));
$smarty->assign('resetdatahelp',$this->lang('resetdatahelp'));
$smarty->assign('resetvisitorshelp',$this->lang('resetvisitorshelp'));
$smarty->assign('resetallhelp',$this->lang('resetallhelp'));
$smarty->assign('rebucketurl',$this->CreateLink($id,'rebucketlegacyother',$returnid,'',array(),'',true));
$smarty->assign('rebuckettitle',$this->Lang('stat_rebucket_title'));
$smarty->assign('rebuckethelp',$this->Lang('stat_rebucket_reset_tab_help'));
$smarty->assign('robotrebucketurl',$this->CreateLink($id,'robotrebucketfromlogs',$returnid,'',array(),'',true));
$smarty->assign('robotrebuckettitle',$this->Lang('stat_robot_rebucket_title'));
$smarty->assign('robotrebuckethelp',$this->Lang('stat_robot_rebucket_help'));
$smarty->assign('replayurl',$this->CreateLink($id,'keywordreplayfromlogs',$returnid,'',array(),'',true));
$smarty->assign('replaytitle',$this->Lang('stat_keyword_replay_title'));
$smarty->assign('replayhelp',$this->Lang('stat_keyword_replay_reset_tab_help'));
$smarty->assign('tldcleanupurl',$this->CreateLink($id,'removecountrytlds',$returnid,'',array(),'',true));
$smarty->assign('tldcleanuptitle',$this->Lang('stat_country_tld_cleanup_title'));
$smarty->assign('tldcleanuphelp',$this->Lang('stat_country_tld_cleanup_help'));
$smarty->assign('refererreplayurl',$this->CreateLink($id,'refererreplayfromlogs',$returnid,'',array(),'',true));
$smarty->assign('refererreplaytitle',$this->Lang('stat_referer_replay_title'));
$smarty->assign('refererreplayhelp',$this->Lang('stat_referer_replay_help'));
echo $this->ProcessTemplate("resetdata.tpl");

?>
