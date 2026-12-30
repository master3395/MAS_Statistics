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
require_once dirname(__FILE__) . '/lib/class.statistics_referer_replay.php';
$logDir = '/home/newstargeted.com/logs';
$error = '';
$result = null;
if (isset($params['replay_execute'])) {
    if (empty($params['replay_confirm'])) {
        $error = $this->Lang('stat_keyword_replay_confirm_required');
    } else {
        $result = StatisticsRefererReplay::run($this, $logDir, false);
        if (!empty($result['ok'])) {
            $this->Redirect($id, 'defaultadmin', $returnid, array(
                'activetab' => 'resetdata',
                'module_message' => $this->Lang('stat_referer_replay_success'),
            ));
            return;
        }
        $error = isset($result['error']) ? $result['error'] : $this->Lang('stat_referer_replay_failed');
    }
}
if ($result === null) {
    $result = StatisticsRefererReplay::run($this, $logDir, true);
}
$smarty = cmsms()->GetSmarty();
$smarty->assign('replay_error', $error);
$smarty->assign('replay_result', $result);
$smarty->assign('startform', $this->CreateFormStart($id, 'refererreplayfromlogs', $returnid, 'post', '', true));
$smarty->assign('endform', $this->CreateFormEnd());
$smarty->assign('replay_confirm', $this->CreateInputCheckbox($id, 'replay_confirm', '1', 0));
$smarty->assign('replay_preview', $this->CreateInputSubmit($id, 'replay_preview', $this->Lang('stat_keyword_replay_preview')));
$smarty->assign('replay_execute', $this->CreateInputSubmit($id, 'replay_execute', $this->Lang('stat_referer_replay_execute'), '', '', $this->Lang('stat_referer_replay_confirm_js')));
$smarty->assign('backurl', $this->CreateLink($id, 'defaultadmin', $returnid, '', array('activetab' => 'resetdata'), '', true));
echo $this->ProcessTemplate('referer_replay.tpl');
