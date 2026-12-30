<?php
if (!defined('CMS_VERSION')) {
    exit;
}

require_once dirname(__FILE__) . '/class.statistics_keyword_replay.php';
require_once dirname(__FILE__) . '/class.statistics_search_referrer.php';

/**
 * Import referer counts from access logs (merge with existing DB rows).
 */
if (!class_exists('StatisticsRefererReplay', false)) {
class StatisticsRefererReplay
{
    const COUNTER_NAME = 'count_referer';

    /**
     * @param string $logDir
     * @return array
     */
    public static function scanAllLogs($logDir)
    {
        $files = StatisticsKeywordReplay::discoverLogFiles($logDir);
        if (empty($files)) {
            return array('ok' => false, 'error' => 'No access log files found');
        }

        $referers = array();
        $linesScanned = 0;
        $skippedSearch = 0;
        $skippedInvalid = 0;

        foreach ($files as $fileInfo) {
            $isGz = (substr($fileInfo['path'], -3) === '.gz');
            $fh = $isGz ? @gzopen($fileInfo['path'], 'r') : @fopen($fileInfo['path'], 'r');
            if (!$fh) {
                continue;
            }
            while (($line = $isGz ? gzgets($fh, 8192) : fgets($fh, 8192)) !== false) {
                $linesScanned++;
                $raw = StatisticsKeywordReplay::extractRefererFromLine($line);
                if ($raw === null) {
                    continue;
                }
                $key = self::normalizeRefererKey($raw);
                if ($key === '') {
                    $skippedInvalid++;
                    continue;
                }
                $referers[$key] = isset($referers[$key]) ? $referers[$key] + 1 : 1;
            }
            $isGz ? gzclose($fh) : fclose($fh);
        }

        arsort($referers);

        return array(
            'ok' => true,
            'error' => '',
            'lines_scanned' => $linesScanned,
            'log_files' => count($files),
            'unique_referers' => count($referers),
            'skipped_invalid' => $skippedInvalid,
            'skipped_search_only' => $skippedSearch,
            'referers' => $referers,
        );
    }

    /**
     * @param string $raw
     * @return bool
     */
    private static function wasClassifiedAsSearch($raw)
    {
        $parsed = StatisticsSearchReferrer::parse($raw);
        return ($parsed['mode'] === 'search' && trim((string) $parsed['keyword_phrase']) !== '');
    }

    /**
     * Match SaveRefererData storage shape.
     *
     * @param string $raw
     * @return string
     */
    public static function normalizeRefererKey($raw)
    {
        $parsed = StatisticsSearchReferrer::parse($raw);
        if ($parsed['mode'] === 'skip') {
            return '';
        }

        $url = strtolower(substr((string) $parsed['referer_label'], 0, 255));
        if ($parsed['mode'] === 'search') {
            $url = strtolower(substr(urldecode($raw), 0, 255));
        }

        if (!preg_match('#^https?://#i', $url)) {
            if (preg_match('/^[a-z0-9][a-z0-9.-]*\\.[a-z]{2,}/i', trim($raw))) {
                $url = 'https://' . ltrim($url, '/');
            }
        }

        if (preg_match('/^(https?:\\/\\/)?(\\/|$)$/i', trim($url))) {
            return '';
        }
        if (!preg_match('/https?:\\/\\/[a-z0-9.-]+/i', $url)) {
            return '';
        }

        $pos = strpos($url, '/', 8);
        if ($pos !== false) {
            $url = substr($url, 0, $pos + 1);
        }

        if (strlen($url) <= 8 || !preg_match('/https?:\\/\\/[^\\/]+\\//i', $url)) {
            return '';
        }

        return $url;
    }

    /**
     * Merge log counts into DB (adds to existing values).
     *
     * @param object $module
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
            'lines_scanned' => 0,
            'unique_referers' => 0,
            'rows_inserted' => 0,
            'rows_updated' => 0,
            'top_referers' => array(),
        );

        $scan = self::scanAllLogs($logDir);
        if (empty($scan['ok'])) {
            $report['error'] = isset($scan['error']) ? $scan['error'] : 'Scan failed';
            return $report;
        }

        $report['lines_scanned'] = (int) $scan['lines_scanned'];
        $report['unique_referers'] = (int) $scan['unique_referers'];
        $report['top_referers'] = array_slice($scan['referers'], 0, 15, true);

        if ($dryRun) {
            $report['rows_inserted'] = count($scan['referers']);
            $report['ok'] = true;
            return $report;
        }

        $backup = self::backupReferers($module);
        if ($backup === '') {
            $report['error'] = 'Backup failed';
            return $report;
        }
        $report['backup_file'] = $backup;

        $merge = self::mergeRefererCounts($module, $scan['referers']);
        $report['rows_inserted'] = $merge['inserted'];
        $report['rows_updated'] = $merge['updated'];
        $report['ok'] = $merge['ok'];
        $report['error'] = $merge['error'];

        return $report;
    }

    /**
     * @param object $module
     * @return string
     */
    private static function backupReferers($module)
    {
        $db = $module->GetDb();
        $prefix = isset($module->prefix) ? $module->prefix : cms_db_prefix();
        $table = $prefix . 'module_stat_data';
        $st = $db->prepare('SELECT seckey, value, updated FROM ' . $table . ' WHERE name = ?');
        if ($db instanceof PDO) {
            $st->execute(array(self::COUNTER_NAME));
            $rows = $st->fetchAll(PDO::FETCH_ASSOC);
        } else {
            $rs = $db->Execute('SELECT seckey, value, updated FROM ' . $table . ' WHERE name = ?', array(self::COUNTER_NAME));
            $rows = array();
            if ($rs) {
                while ($row = $rs->FetchRow()) {
                    $rows[] = $row;
                }
            }
        }
        $dir = dirname(__DIR__) . '/backups';
        $file = $dir . '/referer-replay-' . gmdate('Ymd-His') . '.json';
        $json = json_encode(array('rows' => $rows), JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        if ($json === false || @file_put_contents($file, $json) === false) {
            return '';
        }
        return $file;
    }

    /**
     * Add log hit counts to existing referer rows (preserves prior totals).
     *
     * @param object $module
     * @param array<string, int> $logCounts
     * @return array
     */
    private static function mergeRefererCounts($module, $logCounts)
    {
        $db = $module->GetDb();
        $prefix = isset($module->prefix) ? $module->prefix : cms_db_prefix();
        $table = $prefix . 'module_stat_data';
        $inserted = 0;
        $updated = 0;

        try {
            if ($db instanceof PDO) {
                $db->beginTransaction();
            }

            $select = $db->prepare('SELECT value FROM ' . $table . ' WHERE name = ? AND seckey = ? LIMIT 1');
            $update = $db->prepare('UPDATE ' . $table . ' SET value = ?, updated = ? WHERE name = ? AND seckey = ?');
            $idBase = (int) $db->query('SELECT COALESCE(MAX(id), 0) FROM ' . $table)->fetchColumn();
            $insert = $db->prepare('INSERT INTO ' . $table . ' (id, name, seckey, value, updated) VALUES (?, ?, ?, ?, ?)');

            foreach ($logCounts as $seckey => $logHits) {
                $logHits = (int) $logHits;
                if ($logHits < 1 || strlen($seckey) < 9) {
                    continue;
                }
                $select->execute(array(self::COUNTER_NAME, $seckey));
                $cur = $select->fetchColumn();
                if ($cur !== false) {
                    $newVal = (int) $cur + $logHits;
                    $update->execute(array($newVal, time(), self::COUNTER_NAME, $seckey));
                    $updated++;
                } else {
                    $idBase++;
                    $insert->execute(array($idBase, self::COUNTER_NAME, $seckey, $logHits, time()));
                    $inserted++;
                }
            }

            if ($db instanceof PDO) {
                $db->commit();
            }

            return array('ok' => true, 'inserted' => $inserted, 'updated' => $updated, 'error' => '');
        } catch (Exception $e) {
            if ($db instanceof PDO && $db->inTransaction()) {
                $db->rollBack();
            }
            return array('ok' => false, 'inserted' => 0, 'updated' => 0, 'error' => $e->getMessage());
        }
    }
}
} // MAS coexistence guard
