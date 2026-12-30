<?php
if (!defined('CMS_VERSION')) {
    exit;
}

require_once dirname(__FILE__) . '/class.statistics_country_display.php';

/**
 * Visitor host TLD (reverse DNS superdomain), stored separately from GeoIP countries.
 */
if (!class_exists('StatisticsHostTld', false)) {
class StatisticsHostTld
{
    const COUNTER_NAME = 'count_visitor_host_tld';

    /**
     * Record reverse-DNS host TLD on a new visit (separate from GeoIP count_country).
     *
     * @param object $module Statistics module instance
     * @return void
     */
    public static function recordFromVisit($module)
    {
        if ($module->GetPreference('countrydetection', 'superdomain') === 'disabled') {
            return;
        }
        if (!method_exists($module, 'GetSuperDomain') || !method_exists($module, 'IncreaseValue')) {
            return;
        }
        $tld = strtolower(trim((string) $module->GetSuperDomain()));
        if ($tld === '') {
            return;
        }
        $module->IncreaseValue(self::COUNTER_NAME, $tld);
    }

    /**
     * @param object $module
     * @param array<string, int> $counts seckey => value
     * @return array{ok:bool, inserted:int, updated:int, error:string}
     */
    public static function restoreCounts($module, $counts)
    {
        $db = $module->GetDb();
        $prefix = isset($module->prefix) ? $module->prefix : cms_db_prefix();
        $table = $prefix . 'module_stat_data';
        $inserted = 0;
        $updated = 0;

        foreach ($counts as $seckey => $value) {
            $value = (int) $value;
            if ($value < 1) {
                continue;
            }
            $seckey = strtolower(trim((string) $seckey));
            if (!StatisticsCountryDisplay::isLegacyNetworkTld($seckey)) {
                continue;
            }
            if (method_exists($module, 'GetValue') && method_exists($module, 'SetValue') && method_exists($module, 'AddToValue')) {
                $cur = (int) $module->GetValue(self::COUNTER_NAME, $seckey, 0);
                if ($cur > 0) {
                    $module->AddToValue(self::COUNTER_NAME, $seckey, $value - $cur);
                    $updated++;
                } else {
                    $module->SetValue(self::COUNTER_NAME, $seckey, $value);
                    $inserted++;
                }
                continue;
            }
            if ($db instanceof PDO) {
                $st = $db->prepare('UPDATE ' . $table . ' SET value = ?, updated = ? WHERE name = ? AND seckey = ?');
                $st->execute(array($value, time(), self::COUNTER_NAME, $seckey));
                if ($st->rowCount() > 0) {
                    $updated++;
                } else {
                    $id = time() + mt_rand(1, 9999);
                    $ins = $db->prepare('INSERT INTO ' . $table . ' (id, name, seckey, value, updated) VALUES (?, ?, ?, ?, ?)');
                    $ins->execute(array($id, self::COUNTER_NAME, $seckey, $value, time()));
                    $inserted++;
                }
            }
        }

        return array('ok' => true, 'inserted' => $inserted, 'updated' => $updated, 'error' => '');
    }
}
} // MAS coexistence guard
