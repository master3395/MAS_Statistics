<?php
if (!defined('CMS_VERSION')) {
  exit;
}
if (!cmsms()) {
  exit;
}
if (!$this->CheckPermission('Administrate Statistics')) {
  echo $this->ShowError($this->Lang('accessdenied'));
  return;
}

require_once dirname(__FILE__) . '/lib/class.statistics_rebucket.php';

$logDir = '/home/newstargeted.com/logs';
$result = null;
$error = '';
$dryRun = true;

if (isset($params['rebucket_execute'])) {
  if (empty($params['rebucket_confirm'])) {
    $error = $this->Lang('stat_rebucket_confirm_required');
  } else {
    $dryRun = false;
    $result = StatisticsRebucket::run($this, $logDir, false);
    if (!empty($result['ok'])) {
      $this->Audit(0, $this->Lang('friendlyname'), $this->Lang('stat_rebucket_audit_done'));
      $this->Redirect($id, 'defaultadmin', $returnid, array(
        'activetab' => 'resetdata',
        'module_message' => $this->Lang('stat_rebucket_success'),
      ));
      return;
    }
    $error = isset($result['error']) ? $result['error'] : $this->Lang('stat_rebucket_failed');
  }
}

if ($result === null) {
  $result = StatisticsRebucket::run($this, $logDir, true);
  if (empty($result['ok']) && $error === '') {
    $error = isset($result['error']) ? $result['error'] : $this->Lang('stat_rebucket_failed');
  }
}

$smarty = cmsms()->GetSmarty();
$smarty->assign('rebucket_error', $error);
$smarty->assign('rebucket_result', $result);
$smarty->assign('rebucket_log_dir', $logDir);
$smarty->assign('startform', $this->CreateFormStart($id, 'rebucketlegacyother', $returnid, 'post', '', true));
$smarty->assign('endform', $this->CreateFormEnd());
$smarty->assign('rebucket_confirm', $this->CreateInputCheckbox($id, 'rebucket_confirm', '1', 0));
$smarty->assign('rebucket_run', $this->CreateInputHidden($id, 'rebucket_run', '1'));
$smarty->assign('rebucket_dryrun', $this->CreateInputSubmit($id, 'rebucket_preview', $this->Lang('stat_rebucket_preview')));
$smarty->assign('rebucket_execute', $this->CreateInputSubmit($id, 'rebucket_execute', $this->Lang('stat_rebucket_execute'), '', '', $this->Lang('stat_rebucket_confirm_js')));
$smarty->assign('backurl', $this->CreateLink($id, 'defaultadmin', $returnid, '', array('activetab' => 'resetdata'), '', true));

echo $this->ProcessTemplate('rebucket_legacy_other.tpl');
