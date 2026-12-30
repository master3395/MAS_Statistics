<?php
/**
 * Shared schema/prefs helpers for MAS_Statistics install and uninstall.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

class MAS_Statistics_Schema
{
    /**
     * @param object $db
     * @param string $table
     * @return bool
     */
    public static function tableExists($db, $table)
    {
        $table = (string) $table;
        if ($table === '') {
            return false;
        }
        try {
            $found = $db->GetOne('SHOW TABLES LIKE ?', array($table));
            return !empty($found);
        } catch (Exception $e) {
            error_log('[MAS_Statistics] tableExists failed');
            return false;
        }
    }

    /**
     * Copy Statistics_* site preferences to MAS_Statistics_* when present.
     * @param object $mod
     */
    public static function copyLegacyPreferences($mod)
    {
        $db = cmsms()->GetDb();
        $pre = cms_db_prefix();
        try {
            $rows = $db->GetArray(
                'SELECT sitepref_name, sitepref_value FROM ' . $pre . 'siteprefs WHERE sitepref_name LIKE ?',
                array('Statistics_mapi_pref_%')
            );
        } catch (Exception $e) {
            error_log('[MAS_Statistics] preference copy query failed');
            return;
        }
        if (!is_array($rows)) {
            return;
        }
        foreach ($rows as $row) {
            if (empty($row['sitepref_name'])) {
                continue;
            }
            $name = (string) $row['sitepref_name'];
            $legacyPrefix = 'Statistics_mapi_pref_';
            if (strpos($name, $legacyPrefix) !== 0) {
                continue;
            }
            $short = substr($name, strlen($legacyPrefix));
            if ($short === '' || strpos($short, 'mapi_pref_') === 0) {
                continue;
            }
            $current = $mod->GetPreference($short, null);
            if ($current === null || $current === '') {
                $mod->SetPreference($short, isset($row['sitepref_value']) ? $row['sitepref_value'] : '');
            }
        }
    }

    /**
     * True when the legacy Statistics module is still installed.
     * @return bool
     */
    public static function legacyStatisticsInstalled()
    {
        if (!function_exists('cms_utils::get_module') && !class_exists('cms_utils')) {
            // Fall through to DB check.
        }
        try {
            if (class_exists('cms_utils')) {
                $legacy = cms_utils::get_module('Statistics');
                if (is_object($legacy)) {
                    return true;
                }
            }
        } catch (Exception $e) {
            // Ignore and use DB.
        }
        $db = cmsms()->GetDb();
        try {
            $name = $db->GetOne('SELECT module_name FROM ' . cms_db_prefix() . 'modules WHERE module_name=?', array('Statistics'));
            return !empty($name);
        } catch (Exception $e) {
            return false;
        }
    }

    /**
     * Apply conservative file modes. Skip hardcoded host users.
     * @param string $moduleDir
     */
    public static function fixPermissions($moduleDir)
    {
        if (!is_dir($moduleDir)) {
            return;
        }
        try {
            $iterator = new RecursiveIteratorIterator(
                new RecursiveDirectoryIterator($moduleDir, RecursiveDirectoryIterator::SKIP_DOTS),
                RecursiveIteratorIterator::SELF_FIRST
            );
            foreach ($iterator as $item) {
                $path = $item->getPathname();
                if ($item->isDir()) {
                    @chmod($path, 0755);
                } else {
                    @chmod($path, (substr($path, -3) === '.sh') ? 0755 : 0644);
                }
            }
            @chmod($moduleDir, 0755);
        } catch (Exception $e) {
            error_log('[MAS_Statistics] permission fix failed');
        }
    }
}
