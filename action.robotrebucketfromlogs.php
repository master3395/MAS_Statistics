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

require_once dirname(__FILE__) . '/lib/class.statistics_robot_rebucket.php';

$logDir = '/home/newstargeted.com/logs';
$result = null;
$error = '';
$dryRun = true;

if (isset($params['rebucket_execute'])) {
    if (empty($params['rebucket_confirm'])) {
        $error = $this->Lang('stat_robot_rebucket_confirm_js');
    } else {
        $dryRun = false;
        $result = StatisticsRobotRebucket::run($this, $logDir, false);
        if (!empty($result['ok'])) {
            $this->Audit(0, $this->Lang('friendlyname'), $this->Lang('stat_robot_rebucket_audit_done'));
            $this->Redirect($id, 'defaultadmin', $returnid, array(
                'activetab' => 'resetdata',
                'module_message' => $this->Lang('stat_robot_rebucket_success'),
            ));
            return;
        }
        $error = isset($result['error']) ? $result['error'] : $this->Lang('stat_robot_rebucket_failed');
    }
}

if ($result === null) {
    $result = StatisticsRobotRebucket::run($this, $logDir, true);
}

echo '<div class="pageoverflow"><h3>' . htmlspecialchars($this->Lang('stat_robot_rebucket_title'), ENT_QUOTES, 'UTF-8') . '</h3>';
echo '<p>' . htmlspecialchars($this->Lang('stat_robot_rebucket_help'), ENT_QUOTES, 'UTF-8') . '</p>';

if ($error !== '') {
    echo '<p class="error">' . htmlspecialchars($error, ENT_QUOTES, 'UTF-8') . '</p>';
}

if (!empty($result['vague_before'])) {
    echo '<ul>';
    foreach ($result['vague_before'] as $k => $v) {
        echo '<li><strong>' . htmlspecialchars($k, ENT_QUOTES, 'UTF-8') . '</strong>: '
          . htmlspecialchars(number_format((int) $v, 0, ',', ' '), ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul>';
}

if (!empty($result['transfers'])) {
    echo '<p><strong>Planned transfers' . ($result['dry_run'] ? ' (preview)' : '') . ':</strong></p><ul>';
    foreach ($result['transfers'] as $t) {
        echo '<li>' . htmlspecialchars($t['from'] . ' → ' . $t['to'] . ': +' . $t['delta'], ENT_QUOTES, 'UTF-8') . '</li>';
    }
    echo '</ul>';
}

echo '<p>Lines scanned: ' . (int) $result['lines_scanned'] . ', log files: ' . (int) $result['log_files'] . '</p>';

if (!empty($result['dry_run']) && empty($result['error'])) {
    echo $this->CreateFormStart($id, 'robotrebucketfromlogs', $returnid, 'post', '', true);
    echo $this->CreateInputHidden($id, 'rebucket_execute', '1');
    echo '<p><label><input type="checkbox" name="' . $id . 'rebucket_confirm" value="1" /> '
      . htmlspecialchars($this->Lang('stat_robot_rebucket_confirm_js'), ENT_QUOTES, 'UTF-8') . '</label></p>';
    echo $this->CreateInputSubmit($id, 'submit', $this->Lang('stat_robot_rebucket_execute'));
    echo $this->CreateFormEnd();
}

echo '</div>';
