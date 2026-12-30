<?php

/**
 * Estimate what "Other" traffic may be by sampling web server access logs.
 */
if (!class_exists('StatisticsLegacyOtherReport', false)) {
class StatisticsLegacyOtherReport
{
  const DEFAULT_MAX_LINES = 30000;

  /**
   * @param string $logDir Directory containing *access_log* files
   * @param int $maxLines Max lines to read (newest files first)
   * @param string $extrarobots Passed to BrowserSniffer
   * @return array
   */
  public static function analyze($logDir, $maxLines = self::DEFAULT_MAX_LINES, $extrarobots = '')
  {
    $maxLines = max(1000, min(200000, (int) $maxLines));
    $snifferPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'browsersniffer.php';
    if (!is_readable($snifferPath)) {
      return self::emptyReport('Browser sniffer not available');
    }
    require_once $snifferPath;

    $files = self::discoverLogFiles($logDir);
    if (empty($files)) {
      return self::emptyReport('No access log files found');
    }

    $browserCounts = array();
    $osCounts = array();
    $otherUaSamples = array();
    $linesRead = 0;
    $stillOtherBrowser = 0;
    $stillOtherOs = 0;

    foreach ($files as $fileInfo) {
      if ($linesRead >= $maxLines) {
        break;
      }
      $remaining = $maxLines - $linesRead;
      $chunk = self::readLinesFromLog($fileInfo['path'], $remaining);
      foreach ($chunk as $ua) {
        $linesRead++;
        if ($ua === '' || $ua === '-') {
          continue;
        }
        $sniffer = new BrowserSniffer();
        $sniffer->useragent = $ua;
        $browser = $sniffer->GetBrowser($extrarobots);
        $os = $sniffer->GetOS($extrarobots);

        $browserCounts[$browser] = isset($browserCounts[$browser]) ? $browserCounts[$browser] + 1 : 1;
        $osCounts[$os] = isset($osCounts[$os]) ? $osCounts[$os] + 1 : 1;

        if ($browser === 'Other') {
          $stillOtherBrowser++;
          if (count($otherUaSamples) < 20 && !isset($otherUaSamples[$ua])) {
            $otherUaSamples[$ua] = 1;
          }
        }
        if ($os === 'Other') {
          $stillOtherOs++;
        }
      }
    }

    arsort($browserCounts);
    arsort($osCounts);

    return array(
      'ok' => true,
      'error' => '',
      'lines_sampled' => $linesRead,
      'log_files' => count($files),
      'still_other_browser' => $stillOtherBrowser,
      'still_other_os' => $stillOtherOs,
      'browser_top' => array_slice($browserCounts, 0, 12, true),
      'os_top' => array_slice($osCounts, 0, 12, true),
      'other_ua_samples' => array_keys($otherUaSamples),
      'generated_at' => time(),
    );
  }

  /**
   * @param string $message
   * @return array
   */
  private static function emptyReport($message)
  {
    return array(
      'ok' => false,
      'error' => $message,
      'lines_sampled' => 0,
      'log_files' => 0,
      'still_other_browser' => 0,
      'still_other_os' => 0,
      'browser_top' => array(),
      'os_top' => array(),
      'other_ua_samples' => array(),
      'generated_at' => time(),
    );
  }

  /**
   * @param string $logDir
   * @return array<int, array{path:string, mtime:int}>
   */
  private static function discoverLogFiles($logDir)
  {
    $logDir = rtrim((string) $logDir, '/');
    if ($logDir === '' || !is_dir($logDir)) {
      return array();
    }
    $out = array();
    $patterns = array(
      $logDir . '/newstargeted.com.access_log',
      $logDir . '/*access_log',
      $logDir . '/*access_log*.gz',
    );
    $seen = array();
    foreach ($patterns as $pattern) {
      $matches = glob($pattern);
      if (!is_array($matches)) {
        continue;
      }
      foreach ($matches as $path) {
        if (!is_readable($path) || isset($seen[$path])) {
          continue;
        }
        $seen[$path] = true;
        $out[] = array('path' => $path, 'mtime' => (int) filemtime($path));
      }
    }
    usort($out, function ($a, $b) {
      return $b['mtime'] - $a['mtime'];
    });
    return array_slice($out, 0, 15);
  }

  /**
   * @param string $path
   * @param int $maxLines
   * @return array<int, string>
   */
  private static function readLinesFromLog($path, $maxLines)
  {
    $maxLines = (int) $maxLines;
    if ($maxLines < 1) {
      return array();
    }
    $uas = array();
    $isGz = (substr($path, -3) === '.gz');
    if ($isGz) {
      $fh = @gzopen($path, 'r');
    } else {
      $fh = @fopen($path, 'r');
    }
    if (!$fh) {
      return array();
    }
    $count = 0;
    while ($count < $maxLines && ($line = $isGz ? gzgets($fh, 8192) : fgets($fh, 8192)) !== false) {
      $ua = self::extractUserAgent($line);
      if ($ua !== null) {
        $uas[] = $ua;
        $count++;
      }
    }
    if ($isGz) {
      gzclose($fh);
    } else {
      fclose($fh);
    }
    return $uas;
  }

  /**
   * @param string $line
   * @return string|null
   */
  private static function extractUserAgent($line)
  {
    if (preg_match('/"([^"]*)"\s*"\s*$/', $line, $m)) {
      return $m[1];
    }
    if (preg_match('/"([^"]+)"\s*$/', $line, $m)) {
      return $m[1];
    }
    return null;
  }
  /**
   * Scan all readable access logs (no line cap).
   *
   * @param string $logDir
   * @param string $extrarobots
   * @return array
   */
  public static function scanAllLogs($logDir, $extrarobots = '')
  {
    $snifferPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'browsersniffer.php';
    if (!is_readable($snifferPath)) {
      return array('ok' => false, 'error' => 'Browser sniffer not available');
    }
    require_once $snifferPath;

    $files = self::discoverLogFiles($logDir);
    if (empty($files)) {
      return array('ok' => false, 'error' => 'No access log files found');
    }

    $browserCounts = array();
    $osCounts = array();
    $linesScanned = 0;

    foreach ($files as $fileInfo) {
      $isGz = (substr($fileInfo['path'], -3) === '.gz');
      $fh = $isGz ? @gzopen($fileInfo['path'], 'r') : @fopen($fileInfo['path'], 'r');
      if (!$fh) {
        continue;
      }
      while (($line = $isGz ? gzgets($fh, 8192) : fgets($fh, 8192)) !== false) {
        $ua = self::extractUserAgent($line);
        if ($ua === null || $ua === '' || $ua === '-') {
          continue;
        }
        $linesScanned++;
        $sniffer = new BrowserSniffer();
        $sniffer->useragent = $ua;
        $browser = $sniffer->GetBrowser($extrarobots);
        $os = $sniffer->GetOS($extrarobots);
        $browserCounts[$browser] = isset($browserCounts[$browser]) ? $browserCounts[$browser] + 1 : 1;
        $osCounts[$os] = isset($osCounts[$os]) ? $osCounts[$os] + 1 : 1;
      }
      if ($isGz) {
        gzclose($fh);
      } else {
        fclose($fh);
      }
    }

    arsort($browserCounts);
    arsort($osCounts);

    return array(
      'ok' => true,
      'error' => '',
      'lines_scanned' => $linesScanned,
      'log_files' => count($files),
      'browser_counts' => $browserCounts,
      'os_counts' => $osCounts,
    );
  }
}
} // MAS coexistence guard
