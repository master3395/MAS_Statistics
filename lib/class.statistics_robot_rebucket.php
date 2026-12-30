<?php

/**
 * Re-split legacy vague robot buckets (crawl, search) using access-log UA replay.
 */
if (!class_exists('StatisticsRobotRebucket', false)) {
class StatisticsRobotRebucket
{
  const VAGUE_KEYS = array('crawl', 'search');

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
      'vague_before' => array(),
      'transfers' => array(),
    );

    if (!is_dir($logDir) || !is_readable($logDir)) {
      $report['error'] = 'Log directory not readable';
      return $report;
    }

    $libUa = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'class.statistics_useragent.php';
    if (!is_readable($libUa)) {
      $report['error'] = 'User-agent library missing';
      return $report;
    }
    require_once $libUa;

    $extrarobots = $module->GetPreference('extrarobots', '');
    $vagueBefore = self::loadVagueTotals($module);
    $report['vague_before'] = $vagueBefore;
    $vagueSum = 0;
    foreach ($vagueBefore as $v) {
      $vagueSum += (int) $v;
    }
    if ($vagueSum < 1) {
      $report['error'] = 'No legacy crawl/search robot counts to rebucket';
      return $report;
    }

    $scan = self::scanLogs($logDir, $extrarobots);
    if (empty($scan['ok'])) {
      $report['error'] = isset($scan['error']) ? $scan['error'] : 'Log scan failed';
      return $report;
    }

    $report['lines_scanned'] = (int) $scan['lines_scanned'];
    $report['log_files'] = (int) $scan['log_files'];
    $report['transfers'] = self::buildTransfers($vagueBefore, $scan['new_counts']);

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

    $ok = self::applyTransfers($module, $report['transfers']);
    if ($ok) {
      foreach (self::VAGUE_KEYS as $key) {
        if (!$module->SetValue('count_robot', $key, 0)) {
          $ok = false;
          break;
        }
      }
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

    $module->SetPreference('robot_rebucket_at', (string) time());
    $module->SetPreference('robot_rebucket_backup', $backup);
    $report['ok'] = true;
    return $report;
  }

  protected static function loadVagueTotals($module)
  {
    $out = array();
    foreach (self::VAGUE_KEYS as $key) {
      $out[$key] = (int) $module->GetValue('count_robot', $key);
    }
    return $out;
  }

  protected static function scanLogs($logDir, $extrarobots)
  {
    $report = array(
      'ok' => false,
      'error' => '',
      'lines_scanned' => 0,
      'log_files' => 0,
      'new_counts' => array('crawl' => array(), 'search' => array()),
    );

    $files = array();
    foreach (glob($logDir . '/*') as $f) {
      if (!is_file($f)) {
        continue;
      }
      if (preg_match('/\.(log(\.\d+)?|gz)$/i', $f)) {
        $files[] = $f;
      }
    }
    sort($files);
    $report['log_files'] = count($files);

    foreach ($files as $path) {
      foreach (self::iterLines($path) as $line) {
        $report['lines_scanned']++;
        $ua = self::parseUserAgent($line);
        if ($ua === '') {
          continue;
        }
        $oldKey = self::classifyLegacyVague($ua);
        if ($oldKey === '') {
          continue;
        }
        $newId = '';
        if (!StatisticsUserAgent::detectRobot($ua, $extrarobots, $newId) || $newId === '') {
          $newId = 'unknown-crawler';
        }
        if (!isset($report['new_counts'][$oldKey][$newId])) {
          $report['new_counts'][$oldKey][$newId] = 0;
        }
        $report['new_counts'][$oldKey][$newId]++;
      }
    }

    $hasAny = false;
    foreach ($report['new_counts'] as $bucket) {
      if (count($bucket) > 0) {
        $hasAny = true;
      }
    }
    if (!$hasAny) {
      $report['error'] = 'No crawl/search user-agents found in access logs';
      return $report;
    }

    $report['ok'] = true;
    return $report;
  }

  protected static function iterLines($path)
  {
    if (substr($path, -3) === '.gz') {
      $fh = @gzopen($path, 'r');
      if (!$fh) {
        return;
      }
      while (!gzeof($fh)) {
        $line = gzgets($fh);
        if ($line !== false) {
          yield $line;
        }
      }
      gzclose($fh);
      return;
    }
    $fh = @fopen($path, 'r');
    if (!$fh) {
      return;
    }
    while (($line = fgets($fh)) !== false) {
      yield $line;
    }
    fclose($fh);
  }

  protected static function parseUserAgent($line)
  {
    $line = trim($line);
    if ($line === '') {
      return '';
    }
    if ($line[0] === '"' && substr($line, -1) === '"') {
      $line = substr($line, 1, -1);
    }
    $parts = explode('"', $line);
    if (count($parts) >= 6) {
      return trim($parts[5]);
    }
    return '';
  }

  protected static function classifyLegacyVague($ua)
  {
    $ua = trim((string) $ua);
    if ($ua === '' || $ua === 'unknown useragent') {
      return '';
    }
    if (preg_match('/\bsearch\b/i', $ua)) {
      return 'search';
    }
    if (preg_match('/crawl/i', $ua)) {
      return 'crawl';
    }
    if (preg_match('/\b(?:bot|spider|crawler|crawl)\b/i', $ua)
      && !preg_match('/\bcobot\b/i', $ua)) {
      if (preg_match('/\b([A-Za-z][A-Za-z0-9_-]{1,30})(?:bot|Bot|BOT)\b/', $ua)) {
        return '';
      }
      if (preg_match('/compatible;\s*([^\/;\s]+)/i', $ua, $m)) {
        $id = preg_replace('/[^a-z0-9_-]+/i', '', strtolower($m[1]));
        if ($id !== '') {
          return '';
        }
      }
      return 'crawl';
    }
    return '';
  }

  protected static function buildTransfers($vagueBefore, $newCounts)
  {
    $transfers = array();
    foreach (self::VAGUE_KEYS as $oldKey) {
      $total = (int) (isset($vagueBefore[$oldKey]) ? $vagueBefore[$oldKey] : 0);
      if ($total < 1) {
        continue;
      }
      $bucket = isset($newCounts[$oldKey]) ? $newCounts[$oldKey] : array();
      $identified = 0;
      foreach ($bucket as $c) {
        $identified += (int) $c;
      }
      if ($identified < 1) {
        continue;
      }
      foreach ($bucket as $newId => $logHits) {
        if (in_array($newId, self::VAGUE_KEYS, true)) {
          continue;
        }
        $share = (int) round($total * ((int) $logHits / $identified));
        if ($share < 1) {
          continue;
        }
        $transfers[] = array('from' => $oldKey, 'to' => $newId, 'delta' => $share);
      }
    }
    return $transfers;
  }

  protected static function applyTransfers($module, $transfers)
  {
    foreach ($transfers as $t) {
      $delta = (int) $t['delta'];
      if ($delta < 1) {
        continue;
      }
      $to = $t['to'];
      $cur = (int) $module->GetValue('count_robot', $to);
      if (!$module->SetValue('count_robot', $to, $cur + $delta)) {
        return false;
      }
    }
    return true;
  }

  protected static function backupCounters($module)
  {
    $dir = dirname(__FILE__) . DIRECTORY_SEPARATOR . '..' . DIRECTORY_SEPARATOR . 'backups';
    if (!is_dir($dir)) {
      mkdir($dir, 0750, true);
    }
    $rows = array();
    $db = $module->GetDb();
    $prefix = cms_db_prefix();
    $sql = 'SELECT seckey, value FROM ' . $prefix . 'module_stat_data WHERE name=? ORDER BY value+0 DESC';
    $rs = $db->Execute($sql, array('count_robot'));
    if ($rs) {
      while ($row = $rs->FetchRow()) {
        $rows[] = $row;
      }
    }
    $file = $dir . DIRECTORY_SEPARATOR . 'robot-rebucket-' . gmdate('Ymd-His') . '.json';
    if (@file_put_contents($file, json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)) === false) {
      return false;
    }
    chmod($file, 0640);
    return $file;
  }
}
} // MAS coexistence guard
