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

require_once dirname(__FILE__) . '/lib/class.statistics_keyword_replay.php';

$logDir = '/home/newstargeted.com/logs';
$result = null;
$error = '';
$dryRun = true;

if (isset($params['replay_execute'])) {
    if (empty($params['replay_confirm'])) {
        $error = $this->Lang('stat_keyword_replay_confirm_required');
    } else {
        $dryRun = false;
        $result = StatisticsKeywordReplay::run($this, $logDir, false);
        if (!empty($result['ok'])) {
            $this->Audit(0, $this->Lang('friendlyname'), $this->Lang('stat_keyword_replay_audit_done'));
            $this->Redirect($id, 'defaultadmin', $returnid, array(
                'activetab' => 'resetdata',
                'module_message' => $this->Lang('stat_keyword_replay_success'),
            ));
            return;
        }
        $error = isset($result['error']) ? $result['error'] : $this->Lang('stat_keyword_replay_failed');
    }
}

if ($result === null) {
    $result = StatisticsKeywordReplay::run($this, $logDir, true);
    if (empty($result['ok']) && $error === '') {
        $error = isset($result['error']) ? $result['error'] : $this->Lang('stat_keyword_replay_failed');
    }
}

$smarty = cmsms()->GetSmarty();
$smarty->assign('replay_error', $error);
$smarty->assign('replay_result', $result);
$smarty->assign('replay_log_dir', $logDir);
$smarty->assign('startform', $this->CreateFormStart($id, 'keywordreplayfromlogs', $returnid, 'post', '', true));
$smarty->assign('endform', $this->CreateFormEnd());
$smarty->assign('replay_confirm', $this->CreateInputCheckbox($id, 'replay_confirm', '1', 0));
$smarty->assign('replay_preview', $this->CreateInputSubmit($id, 'replay_preview', $this->Lang('stat_keyword_replay_preview')));
$smarty->assign('replay_execute', $this->CreateInputSubmit($id, 'replay_execute', $this->Lang('stat_keyword_replay_execute'), '', '', $this->Lang('stat_keyword_replay_confirm_js')));
$smarty->assign('backurl', $this->CreateLink($id, 'defaultadmin', $returnid, '', array('activetab' => 'resetdata'), '', true));

echo $this->ProcessTemplate('keyword_replay.tpl');
