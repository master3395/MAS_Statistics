<?php
if (!defined('CMS_VERSION')) {
    exit;
}
if (!cmsms()) {
    exit;
}
if (!$this->CheckPermission('Administrate Statistics')) {
    echo $this->Lang('nopermission');
    return;
}

require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_geoip.php';
require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_geoip_admin.php';

$result = array('ok' => false, 'message' => 'unknown');
if (isset($_FILES['geoip_file'])) {
    $result = MAS_Statistics_GeoIP_Admin::handleUpload($_FILES['geoip_file']);
} elseif (!empty($params['geoip_action'])) {
    $action = (string) $params['geoip_action'];
    if ($action === 'dbip_city') {
        $result = MAS_Statistics_GeoIP_Admin::downloadDbIp('city');
    } elseif ($action === 'dbip_country') {
        $result = MAS_Statistics_GeoIP_Admin::downloadDbIp('country');
    } elseif ($action === 'maxmind_city') {
        $result = MAS_Statistics_GeoIP_Admin::downloadMaxMind('GeoLite2-City');
    } elseif ($action === 'maxmind_country') {
        $result = MAS_Statistics_GeoIP_Admin::downloadMaxMind('GeoLite2-Country');
    }
}

$key = !empty($result['ok']) ? 'module_message' : 'module_error';
$msgKey = 'geoip_' . (isset($result['message']) ? $result['message'] : 'unknown');
$msg = $this->Lang($msgKey);
if ($msg === $msgKey) {
    $msg = !empty($result['ok']) ? $this->Lang('geoip_download_ok') : $this->Lang('geoip_download_failed');
}
$this->Redirect($id, 'defaultadmin', $returnid, array(
    'activetab' => 'settings',
    $key => $msg,
));
