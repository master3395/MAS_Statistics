<?php

/**
 * Re-allocate legacy "Other" browser/OS counts using full access-log classification.
 */
if (!class_exists('StatisticsRebucket', false)) {
class StatisticsRebucket
{
  /**
   * @param object $module Statistics module instance
   * @param string $logDir
   * @param bool $dryRun
   * @return array
   */
  public static function run($module, $logDir, $dryRun = true)
  {
    $report = array(
      'ok' => false,
      'dry_run' => $dryRun,
      'error' => '',
      'backup_file' => '',
      'log_dir' => $logDir,
      'lines_scanned' => 0,
      'log_files' => 0,
      'browser' => array(),
      'os' => array(),
    );

    $lib = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'class.statistics_legacy_other_report.php';
    if (!is_readable($lib)) {
      $report['error'] = 'Log scanner library missing';
      return $report;
    }
    require_once $lib;

    $extrarobots = $module->GetPreference('extrarobots', '');
    $scan = StatisticsLegacyOtherReport::scanAllLogs($logDir, $extrarobots);
    if (empty($scan['ok'])) {
      $report['error'] = isset($scan['error']) ? $scan['error'] : 'Log scan failed';
      return $report;
    }

    $otherBrowser = (int) $module->GetLegacyOtherHitCount('count_browser');
    $otherOs = (int) $module->GetLegacyOtherHitCount('count_os');
    if ($otherBrowser < 1 && $otherOs < 1) {
      $report['error'] = 'No legacy Other browser/OS counts in database';
      return $report;
    }

    $browserPlan = self::buildTransferPlan($otherBrowser, $scan['browser_counts']);
    $osPlan = self::buildTransferPlan($otherOs, $scan['os_counts']);

    $report['lines_scanned'] = (int) $scan['lines_scanned'];
    $report['log_files'] = (int) $scan['log_files'];
    $report['browser'] = array(
      'other_before' => $otherBrowser,
      'other_after' => $browserPlan['other_after'],
      'transfers' => $browserPlan['transfers'],
      'log_identified' => $browserPlan['log_identified'],
      'log_other' => $browserPlan['log_other'],
    );
    $report['os'] = array(
      'other_before' => $otherOs,
      'other_after' => $osPlan['other_after'],
      'transfers' => $osPlan['transfers'],
      'log_identified' => $osPlan['log_identified'],
      'log_other' => $osPlan['log_other'],
    );

    if ($dryRun) {
      $report['ok'] = true;
      return $report;
    }

    $backup = self::backupCounters($module);
    if ($backup === false) {
      $report['error'] = 'Could not write backup file';
      return $report;
    }
    $report['backup_file'] = $backup;

    $db = $module->GetDb();
    $usePdoTxn = ($db instanceof PDO);
    if ($usePdoTxn) {
      $db->beginTransaction();
    } else {
      $db->StartTrans();
    }
    $ok = self::applyPlan($module, 'count_browser', $browserPlan);
    if ($ok) {
      $ok = self::applyPlan($module, 'count_os', $osPlan);
    }
    if (!$ok) {
      if ($usePdoTxn) {
        $db->rollBack();
      } else {
        $db->FailTrans();
      }
      $report['error'] = 'Database update failed';
      return $report;
    }
    if ($usePdoTxn) {
      $db->commit();
    } else {
      $db->CompleteTrans();
    }

    $module->SetPreference('legacy_other_rebucket_at', (string) time());
    $module->SetPreference('legacy_other_rebucket_backup', $backup);
    $module->SetPreference('legacy_other_report_browser', '');
    $module->SetPreference('legacy_other_report_browser_ts', '0');
    $module->SetPreference('legacy_other_report_os', '');
    $module->SetPreference('legacy_other_report_os_ts', '0');

    $report['ok'] = true;
    return $report;
  }

  /**
   * @param int $otherTotal
   * @param array $logCounts
   * @return array
   */
  public static function buildTransferPlan($otherTotal, $logCounts)
  {
    $otherTotal = (int) $otherTotal;
    $logOther = isset($logCounts['Other']) ? (int) $logCounts['Other'] : 0;
    $identified = array();
    $logIdentified = 0;
    foreach ($logCounts as $label => $cnt) {
      $cnt = (int) $cnt;
      if ($label === 'Other' || $cnt < 1) {
        continue;
      }
      $identified[$label] = $cnt;
      $logIdentified += $cnt;
    }

    $transfers = array();
    if ($otherTotal < 1 || $logIdentified < 1) {
      return array(
        'transfers' => $transfers,
        'other_after' => $otherTotal,
        'log_identified' => $logIdentified,
        'log_other' => $logOther,
      );
    }

    $assigned = 0;
    $labels = array_keys($identified);
    foreach ($labels as $i => $label) {
      if ($i === count($labels) - 1) {
        $move = $otherTotal - $assigned;
      } else {
        $move = (int) floor($otherTotal * $identified[$label] / $logIdentified);
      }
      if ($move > 0) {
        $transfers[$label] = $move;
        $assigned += $move;
      }
    }

    return array(
      'transfers' => $transfers,
      'other_after' => max(0, $otherTotal - $assigned),
      'log_identified' => $logIdentified,
      'log_other' => $logOther,
    );
  }

  /**
   * @param object $module
   * @param string $name
   * @param array $plan
   * @return bool
   */
  private static function applyPlan($module, $name, $plan)
  {
    foreach ($plan['transfers'] as $label => $move) {
      if (!$module->AddToValue($name, $label, (int) $move)) {
        return false;
      }
    }
    $moved = 0;
    foreach ($plan['transfers'] as $move) {
      $moved += (int) $move;
    }
    if ($moved > 0) {
      if (!$module->AddToValue($name, 'Other', -$moved)) {
        return false;
      }
    }
    return true;
  }

  /**
   * @param object $module
   * @return string|false
   */
  private static function backupCounters($module)
  {
    $dir = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($dir)) {
      if (!mkdir($dir, 0750, true)) {
        return false;
      }
    }
    $db = $module->GetDb();
    if (isset($module->prefix) && $module->prefix !== '') {
      $pre = $module->prefix;
    } else {
      $pre = cms_db_prefix();
    }
    $rows = array();
    foreach (array('count_browser', 'count_os') as $name) {
      $items = array();
      $sql = 'SELECT seckey, value FROM ' . $pre . 'module_stat_data WHERE name=? ORDER BY value DESC';
      if ($db instanceof PDO) {
        $st = $db->prepare($sql);
        $st->execute(array($name));
        while ($row = $st->fetch(PDO::FETCH_ASSOC)) {
          $items[] = array('seckey' => $row['seckey'], 'value' => (int) $row['value']);
        }
      } else {
        $rs = $db->Execute($sql, array($name));
        if ($rs) {
          while ($row = $rs->FetchRow()) {
            $items[] = array('seckey' => $row['seckey'], 'value' => (int) $row['value']);
          }
        }
      }
      $rows[$name] = $items;
    }
    $payload = array(
      'created_at' => time(),
      'rows' => $rows,
    );
    $file = $dir . DIRECTORY_SEPARATOR . 'rebucket-' . date('Ymd-His') . '.json';
    if (@file_put_contents($file, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)) === false) {
      return false;
    }
    chmod($file, 0600);
    return $file;
  }
}
} // MAS coexistence guard
