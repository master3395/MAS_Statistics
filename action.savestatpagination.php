<?php
if (!defined('CMS_VERSION')) {
  exit;
}
if (!cmsms()) {
  exit;
}
if (!$this->CheckPermission('View Statistics')) {
  echo $this->lang('nopermission');
  return;
}
$show = isset($params['show']) ? trim((string) $params['show']) : 'summary';
if (isset($params['admin_stat_perpage'])) {
  $v = (int) $params['admin_stat_perpage'];
  $allowed = array(0, 5, 10, 15, 30, 50, 100);
  if (in_array($v, $allowed, true)) {
    $this->SetPreference(MAS_Statistics::PREF_ADMIN_STAT_PER_PAGE, (string) $v);
  }
}
$activetab = isset($params['activetab']) ? trim((string) $params['activetab']) : 'statistics';
$redirectParams = array(
  'module_message' => $this->Lang('admin_stat_perpage_saved'),
  'activetab' => $activetab,
);
if ($activetab === 'statistics' || $activetab === '') {
  $redirectParams['show'] = $show;
}
$this->Redirect($id, 'defaultadmin', '', $redirectParams);
