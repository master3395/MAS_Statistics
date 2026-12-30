<?php
if (!cmsms()) {
    exit;
}
if (!$this->VisibleToAdminUser()) {
    echo $this->lang('nopermission');
    return;
}

$this->adminStatsNavId = $id;
$this->adminStatsNavReturnId = $returnid;
$this->adminStatsNavPage = isset($params['stat_page']) ? max(1, (int) $params['stat_page']) : 1;

$this->ShowAdminStatisticsListControls($id, $returnid, 'summary', array('activetab' => 'newsstatistics'));

require_once dirname(__FILE__) . '/modules/analytics/NewsAnalytics.php';

$analytics = new StatisticsNewsAnalytics($this);
echo $analytics->renderAdminTab($id, $returnid, $params);
