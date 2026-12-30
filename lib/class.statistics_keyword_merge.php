<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Merge corrupted search-keyword counters (empty seckey mass-increment bug).
 */
if (!class_exists('StatisticsKeywordMerge', false)) {
class StatisticsKeywordMerge
{
    const CANONICAL_NO_KEYWORD_SECKEY = '__stat_no_keyword__';

    /** Rows at or above this value were inflated together by the empty-seckey bug. */
    const CORRUPT_VALUE_THRESHOLD = 6967;

    const COUNTER_NAME = 'count_search_keywords';

    /**
     * @param PDO $pdo
     * @param string $tablePrefixed e.g. cms_module_stat_data
     * @return array{ok:bool,message:string,backup_file:string,merged_value:int,removed_rows:int,kept_rows:int}
     */
    public static function mergeCorruptedKeywords(PDO $pdo, $tablePrefixed)
    {
        $backupDir = dirname(__DIR__) . '/backups';
        if (!is_dir($backupDir)) {
            if (!mkdir($backupDir, 0755, true)) {
                return array(
                    'ok' => false,
                    'message' => 'Could not create backups directory.',
                    'backup_file' => '',
                    'merged_value' => 0,
                    'removed_rows' => 0,
                    'kept_rows' => 0,
                );
            }
        }

        $stmt = $pdo->prepare(
            'SELECT seckey, value, updated FROM ' . $tablePrefixed
            . ' WHERE name = ? ORDER BY CAST(value AS UNSIGNED) DESC'
        );
        $stmt->execute(array(self::COUNTER_NAME));
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $emptyValue = 0;
        $toRemove = array();
        foreach ($rows as $row) {
            $seckey = (string) $row['seckey'];
            $value = (int) $row['value'];
            if ($seckey === '') {
                $emptyValue = $value;
                $toRemove[] = $seckey;
                continue;
            }
            if ($value >= self::CORRUPT_VALUE_THRESHOLD) {
                $toRemove[] = $seckey;
            }
        }

        if ($emptyValue <= 0 && count($toRemove) === 0) {
            return array(
                'ok' => true,
                'message' => 'Nothing to merge.',
                'backup_file' => '',
                'merged_value' => 0,
                'removed_rows' => 0,
                'kept_rows' => count($rows),
            );
        }

        if ($emptyValue <= 0) {
            $emptyValue = self::CORRUPT_VALUE_THRESHOLD;
        }

        $backupFile = $backupDir . '/keyword-merge-' . gmdate('Ymd-His') . '.json';
        $encoded = json_encode(
            array(
                'name' => self::COUNTER_NAME,
                'threshold' => self::CORRUPT_VALUE_THRESHOLD,
                'canonical' => self::CANONICAL_NO_KEYWORD_SECKEY,
                'merged_value' => $emptyValue,
                'rows' => $rows,
            ),
            JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
        );
        if ($encoded === false || @file_put_contents($backupFile, $encoded) === false) {
            return array(
                'ok' => false,
                'message' => 'Backup write failed.',
                'backup_file' => '',
                'merged_value' => 0,
                'removed_rows' => 0,
                'kept_rows' => 0,
            );
        }

        try {
            $pdo->beginTransaction();

            $del = $pdo->prepare(
                'DELETE FROM ' . $tablePrefixed
                . ' WHERE name = ? AND (seckey = ? OR CAST(value AS UNSIGNED) >= ?)'
            );
            $del->execute(array(self::COUNTER_NAME, '', self::CORRUPT_VALUE_THRESHOLD));
            $removed = (int) $del->rowCount();

            $pdo->prepare('DELETE FROM ' . $tablePrefixed . ' WHERE name = ? AND seckey = ?')
                ->execute(array(self::COUNTER_NAME, self::CANONICAL_NO_KEYWORD_SECKEY));

            $idStmt = $pdo->query('SELECT COALESCE(MAX(id), 0) + 1 FROM ' . $tablePrefixed);
            $newId = (int) $idStmt->fetchColumn();
            if ($newId < 1) {
                $newId = 1;
            }

            $ins = $pdo->prepare(
                'INSERT INTO ' . $tablePrefixed . ' (id, name, seckey, value, updated) VALUES (?, ?, ?, ?, ?)'
            );
            $ins->execute(array(
                $newId,
                self::COUNTER_NAME,
                self::CANONICAL_NO_KEYWORD_SECKEY,
                $emptyValue,
                time(),
            ));

            $countStmt = $pdo->prepare(
                'SELECT COUNT(*) FROM ' . $tablePrefixed . ' WHERE name = ?'
            );
            $countStmt->execute(array(self::COUNTER_NAME));
            $kept = (int) $countStmt->fetchColumn();

            $pdo->commit();

            return array(
                'ok' => true,
                'message' => 'Merged corrupted keyword rows into canonical bucket.',
                'backup_file' => $backupFile,
                'merged_value' => $emptyValue,
                'removed_rows' => $removed,
                'kept_rows' => $kept,
            );
        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return array(
                'ok' => false,
                'message' => 'Merge failed: ' . $e->getMessage(),
                'backup_file' => $backupFile,
                'merged_value' => 0,
                'removed_rows' => 0,
                'kept_rows' => 0,
            );
        }
    }
}
} // MAS coexistence guard
