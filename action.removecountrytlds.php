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
require_once dirname(__FILE__) . '/lib/class.statistics_country_display.php';
require_once dirname(__FILE__) . '/lib/class.statistics_host_tld.php';

$error = '';
$message = '';

if (isset($params['tld_cleanup_execute'])) {
    if (empty($params['tld_cleanup_confirm'])) {
        $error = $this->Lang('stat_keyword_replay_confirm_required');
    } else {
        $db = cmsms()->GetDb();
        $table = cms_db_prefix() . 'module_stat_data';
        $moved = 0;
        foreach (StatisticsCountryDisplay::getLegacyNetworkTldSeckeys() as $seckey) {
            $val = (int) $this->GetValue('count_country', $seckey, 0);
            if ($val < 1) {
                continue;
            }
            $cur = (int) $this->GetValue(StatisticsHostTld::COUNTER_NAME, $seckey, 0);
            if ($cur < 1) {
                $this->SetValue(StatisticsHostTld::COUNTER_NAME, $seckey, $val);
            } else {
                $this->AddToValue(StatisticsHostTld::COUNTER_NAME, $seckey, $val);
            }
            $this->DeleteValue('count_country', $seckey);
            $moved++;
        }
        $message = $this->Lang('stat_country_tld_cleanup_done') . ' (' . $moved . ')';
        $this->Redirect($id, 'defaultadmin', $returnid, array('activetab' => 'resetdata', 'module_message' => $message));
        return;
    }
}

$smarty = cmsms()->GetSmarty();
$smarty->assign('tld_error', $error);
$smarty->assign('tld_list', implode(', .', StatisticsCountryDisplay::getLegacyNetworkTldSeckeys()));
$smarty->assign('startform', $this->CreateFormStart($id, 'removecountrytlds', $returnid, 'post', '', true));
$smarty->assign('endform', $this->CreateFormEnd());
$smarty->assign('tld_confirm', $this->CreateInputCheckbox($id, 'tld_cleanup_confirm', '1', 0));
$smarty->assign('tld_execute', $this->CreateInputSubmit($id, 'tld_cleanup_execute', $this->Lang('stat_country_tld_cleanup_title'), '', '', $this->Lang('stat_country_tld_cleanup_confirm')));
$smarty->assign('backurl', $this->CreateLink($id, 'defaultadmin', $returnid, '', array('activetab' => 'resetdata'), '', true));
echo $this->ProcessTemplate('remove_country_tlds.tpl');
