<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Rebuild search keyword (and engine) counters from access logs using StatisticsSearchReferrer.
 */
if (!class_exists('StatisticsKeywordReplay', false)) {
class StatisticsKeywordReplay
{
    const COUNTER_KEYWORDS = 'count_search_keywords';
    const COUNTER_ENGINES = 'count_search_engine';

    /**
     * @param string $logDir
     * @param bool $singleKeywords
     * @return array
     */
    public static function scanAllLogs($logDir, $singleKeywords = true)
    {
        $lib = dirname(__FILE__) . DIRECTORY_SEPARATOR . 'class.statistics_search_referrer.php';
        if (!is_readable($lib)) {
            return array('ok' => false, 'error' => 'Search referrer parser missing');
        }
        require_once $lib;

        $files = self::discoverLogFiles($logDir);
        if (empty($files)) {
            return array('ok' => false, 'error' => 'No access log files found');
        }

        $engines = array();
        $keywords = array();
        $searchNoKeyword = 0;
        $linesScanned = 0;
        $refsWithSearch = 0;

        foreach ($files as $fileInfo) {
            $isGz = (substr($fileInfo['path'], -3) === '.gz');
            $fh = $isGz ? @gzopen($fileInfo['path'], 'r') : @fopen($fileInfo['path'], 'r');
            if (!$fh) {
                continue;
            }
            while (($line = $isGz ? gzgets($fh, 8192) : fgets($fh, 8192)) !== false) {
                $linesScanned++;
                $ref = self::extractRefererFromLine($line);
                if ($ref === null) {
                    continue;
                }
                $parsed = StatisticsSearchReferrer::parse($ref);
                if ($parsed['mode'] !== 'search') {
                    continue;
                }
                $refsWithSearch++;
                $engine = (string) $parsed['engine'];
                if ($engine !== '') {
                    $engines[$engine] = isset($engines[$engine]) ? $engines[$engine] + 1 : 1;
                }
                $phrase = trim((string) $parsed['keyword_phrase']);
                if ($phrase === '') {
                    $searchNoKeyword++;
                    continue;
                }
                $phrase = preg_replace('/["\']/', '', $phrase);
                if ($singleKeywords) {
                    $parts = preg_split('/[\s,\+\.]+/', $phrase);
                    if (!is_array($parts)) {
                        continue;
                    }
                    foreach ($parts as $part) {
                        $part = trim($part);
                        if ($part === '') {
                            continue;
                        }
                        $key = substr($part, 0, 255);
                        $keywords[$key] = isset($keywords[$key]) ? $keywords[$key] + 1 : 1;
                    }
                } else {
                    $key = substr(trim($phrase), 0, 255);
                    if ($key !== '') {
                        $keywords[$key] = isset($keywords[$key]) ? $keywords[$key] + 1 : 1;
                    }
                }
            }
            if ($isGz) {
                gzclose($fh);
            } else {
                fclose($fh);
            }
        }

        arsort($keywords);
        arsort($engines);

        return array(
            'ok' => true,
            'error' => '',
            'lines_scanned' => $linesScanned,
            'log_files' => count($files),
            'search_hits' => $refsWithSearch,
            'search_without_keyword' => $searchNoKeyword,
            'engines' => $engines,
            'keywords' => $keywords,
            'generated_at' => time(),
        );
    }

    /**
     * Apply log scan: set keyword counts from logs (keys in scan); insert new keys; leave other DB rows unchanged.
     *
     * @param object $module Adapter with GetDb(), prefix or GetPreference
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
            'log_files' => 0,
            'search_hits' => 0,
            'keywords_updated' => 0,
            'keywords_inserted' => 0,
            'engines_updated' => 0,
            'top_keywords' => array(),
        );

        $singleKw = true;
        if (method_exists($module, 'GetPreference')) {
            $singleKw = ($module->GetPreference('singlekeywords', '1') === '1');
        }

        $scan = self::scanAllLogs($logDir, $singleKw);
        if (empty($scan['ok'])) {
            $report['error'] = isset($scan['error']) ? $scan['error'] : 'Log scan failed';
            return $report;
        }

        $report['lines_scanned'] = (int) $scan['lines_scanned'];
        $report['log_files'] = (int) $scan['log_files'];
        $report['search_hits'] = (int) $scan['search_hits'];
        $report['top_keywords'] = array_slice($scan['keywords'], 0, 15, true);

        if ($dryRun) {
            $report['keywords_updated'] = count($scan['keywords']);
            $report['engines_updated'] = count($scan['engines']);
            $report['ok'] = true;
            return $report;
        }

        $backup = self::backupCounters($module);
        if ($backup === '') {
            $report['error'] = 'Could not write backup file';
            return $report;
        }
        $report['backup_file'] = $backup;

        $db = $module->GetDb();
        $prefix = self::tablePrefix($module);
        $usePdoTxn = ($db instanceof PDO);
        if ($usePdoTxn) {
            $db->beginTransaction();
        }

        try {
            $kwResult = self::applyKeywordCounts($db, $prefix, $scan['keywords']);
            if ($usePdoTxn) {
                $db->commit();
            }
            $report['keywords_updated'] = $kwResult['updated'];
            $report['keywords_inserted'] = $kwResult['inserted'];
            $report['engines_updated'] = 0;
            $report['engines_in_scan'] = count($scan['engines']);
            if (method_exists($module, 'SetPreference')) {
                $module->SetPreference('keyword_replay_at', (string) time());
                $module->SetPreference('keyword_replay_backup', $backup);
            }
            $report['ok'] = true;
        } catch (Exception $e) {
            if ($usePdoTxn && $db->inTransaction()) {
                $db->rollBack();
            }
            $report['error'] = $e->getMessage();
        }

        return $report;
    }

    /**
     * @param object $module
     * @return string
     */
    private static function tablePrefix($module)
    {
        if (isset($module->prefix) && $module->prefix !== '') {
            return $module->prefix;
        }
        if (function_exists('cms_db_prefix')) {
            return cms_db_prefix();
        }
        return '';
    }

    /**
     * @param string $logDir
     * @return array<int, array{path:string, mtime:int}>
     */
    public static function discoverLogFiles($logDir)
    {
        $logDir = rtrim((string) $logDir, '/');
        if ($logDir === '' || !is_dir($logDir)) {
            return array();
        }
        $out = array();
        $seen = array();
        $patterns = array(
            $logDir . '/newstargeted.com.access_log',
            $logDir . '/*access_log',
            $logDir . '/*access_log*.gz',
        );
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
        return $out;
    }

    /**
     * @param string $line
     * @return string|null
     */
    public static function extractRefererFromLine($line)
    {
        $line = ltrim((string) $line, '"');
        $line = rtrim($line, "\n\r");
        if ($line !== '' && substr($line, -1) === '"') {
            $line = substr($line, 0, -1);
        }
        if (!preg_match_all('/"([^"]*)"/', $line, $all)) {
            return null;
        }
        $parts = $all[1];
        if (count($parts) < 2) {
            return null;
        }
        $ref = $parts[count($parts) - 2];
        return ($ref === '-' || $ref === '') ? null : $ref;
    }

    /**
     * @param object $module
     * @return string Backup path or empty
     */
    private static function backupCounters($module)
    {
        $db = $module->GetDb();
        $prefix = self::tablePrefix($module);
        $table = $prefix . 'module_stat_data';
        $rows = array();
        foreach (array(self::COUNTER_KEYWORDS, self::COUNTER_ENGINES) as $name) {
            $st = $db->prepare('SELECT seckey, value, updated FROM ' . $table . ' WHERE name = ?');
            $st->execute(array($name));
            $rows[$name] = $st->fetchAll(PDO::FETCH_ASSOC);
        }
        $dir = dirname(__DIR__) . '/backups';
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        $file = $dir . '/keyword-replay-' . gmdate('Ymd-His') . '.json';
        $json = json_encode($rows, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if ($json === false || @file_put_contents($file, $json) === false) {
            return '';
        }
        return $file;
    }

    /**
     * @param PDO $db
     * @param string $prefix
     * @param array $keywords
     * @return array{updated:int, inserted:int}
     */
    private static function applyKeywordCounts($db, $prefix, $keywords)
    {
        return self::upsertCounts($db, $prefix, self::COUNTER_KEYWORDS, $keywords);
    }

    /**
     * @param PDO $db
     * @param string $prefix
     * @param array $engines
     * @return array{updated:int, inserted:int}
     */
    private static function applyEngineCounts($db, $prefix, $engines)
    {
        return self::upsertCounts($db, $prefix, self::COUNTER_ENGINES, $engines);
    }

    /**
     * Set counter values from log scan (not additive).
     *
     * @param PDO $db
     * @param string $prefix
     * @param string $name
     * @param array $counts
     * @return array{updated:int, inserted:int}
     */
    private static function upsertCounts($db, $prefix, $name, $counts)
    {
        $table = $prefix . 'module_stat_data';
        $updated = 0;
        $inserted = 0;
        $idStmt = $db->query('SELECT COALESCE(MAX(id), 0) FROM ' . $table);
        $nextId = (int) $idStmt->fetchColumn();

        $update = $db->prepare(
            'UPDATE ' . $table . ' SET value = ?, updated = ? WHERE name = ? AND seckey = ?'
        );
        $insert = $db->prepare(
            'INSERT INTO ' . $table . ' (id, name, seckey, value, updated) VALUES (?, ?, ?, ?, ?)'
        );

        foreach ($counts as $seckey => $value) {
            $value = (int) $value;
            if ($value < 1) {
                continue;
            }
            $seckey = (string) $seckey;
            $update->execute(array($value, time(), $name, $seckey));
            if ($update->rowCount() > 0) {
                $updated++;
                continue;
            }
            $nextId++;
            $insert->execute(array($nextId, $name, $seckey, $value, time()));
            $inserted++;
        }

        return array('updated' => $updated, 'inserted' => $inserted);
    }
}
} // MAS coexistence guard
