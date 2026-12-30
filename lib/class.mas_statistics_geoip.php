<?php
/**
 * Unified GeoIP lookup for MAS_Statistics.
 * Provider order: GeoLite2-City, GeoLite2-Country, DB-IP City/Country Lite, legacy .dat.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

class MAS_Statistics_GeoIP
{
    const STALE_SECONDS = 31536000; // 1 year

    /** @var array|null */
    private static $active = null;

    /** @var object|null */
    private static $mmdbReader = null;

    /** @var mixed */
    private static $datHandle = null;

    public static function geoipDir()
    {
        return MAS_STATISTICS_ROOT . DIRECTORY_SEPARATOR . 'geoip';
    }

    /**
     * Candidate database files in provider order.
     * @return array<int,array<string,string>>
     */
    public static function candidates()
    {
        $dir = self::geoipDir();
        return array(
            array('id' => 'geolite2-city', 'file' => $dir . '/GeoLite2-City.mmdb', 'kind' => 'mmdb', 'city' => '1', 'vendor' => 'maxmind'),
            array('id' => 'geolite2-country', 'file' => $dir . '/GeoLite2-Country.mmdb', 'kind' => 'mmdb', 'city' => '0', 'vendor' => 'maxmind'),
            array('id' => 'dbip-city', 'file' => $dir . '/dbip-city-lite.mmdb', 'kind' => 'mmdb', 'city' => '1', 'vendor' => 'dbip'),
            array('id' => 'dbip-country', 'file' => $dir . '/dbip-country-lite.mmdb', 'kind' => 'mmdb', 'city' => '0', 'vendor' => 'dbip'),
            array('id' => 'legacy-dat', 'file' => $dir . '/GeoIP.dat', 'kind' => 'dat', 'city' => '0', 'vendor' => 'legacy'),
            array('id' => 'legacy-city-dat', 'file' => $dir . '/GeoLiteCity.dat', 'kind' => 'dat', 'city' => '1', 'vendor' => 'legacy'),
        );
    }

    /**
     * @return array<string,string>|null
     */
    public static function activeDatabase()
    {
        if (self::$active !== null) {
            return self::$active === array() ? null : self::$active;
        }
        foreach (self::candidates() as $cand) {
            if (is_file($cand['file']) && is_readable($cand['file']) && filesize($cand['file']) > 0) {
                self::$active = $cand;
                return self::$active;
            }
        }
        self::$active = array();
        return null;
    }

    public static function reset()
    {
        self::$active = null;
        if (is_object(self::$mmdbReader) && method_exists(self::$mmdbReader, 'close')) {
            try {
                self::$mmdbReader->close();
            } catch (Exception $e) {
                error_log('[MAS_Statistics] GeoIP reader close failed');
            }
        }
        self::$mmdbReader = null;
        if (self::$datHandle) {
            self::closeLegacy();
        }
        self::$datHandle = null;
    }

    public static function hasDatabase()
    {
        return self::activeDatabase() !== null;
    }

    public static function hasCity()
    {
        $db = self::activeDatabase();
        return is_array($db) && isset($db['city']) && $db['city'] === '1';
    }

    /**
     * Posted/build timestamp. MMDB uses build_epoch. Legacy .dat falls back to mtime.
     * @return int
     */
    public static function databaseTimestamp()
    {
        $db = self::activeDatabase();
        if (!$db) {
            return 0;
        }
        if ($db['kind'] === 'mmdb') {
            $meta = self::mmdbMetadata();
            if (is_array($meta) && !empty($meta['build_epoch'])) {
                return (int) $meta['build_epoch'];
            }
        }
        $mtime = @filemtime($db['file']);
        return $mtime ? (int) $mtime : 0;
    }

    public static function isStale()
    {
        $ts = self::databaseTimestamp();
        if ($ts <= 0) {
            return false;
        }
        return (time() - $ts) > self::STALE_SECONDS;
    }

    /**
     * @return array<string,mixed>
     */
    public static function status()
    {
        $db = self::activeDatabase();
        if (!$db) {
            return array(
                'present' => false,
                'name' => '',
                'path' => '',
                'kind' => '',
                'vendor' => '',
                'city' => false,
                'built' => 0,
                'built_iso' => '',
                'age_days' => 0,
                'stale' => false,
            );
        }
        $built = self::databaseTimestamp();
        $ageDays = $built > 0 ? (int) floor((time() - $built) / 86400) : 0;
        return array(
            'present' => true,
            'name' => basename($db['file']),
            'path' => $db['file'],
            'kind' => $db['kind'],
            'vendor' => $db['vendor'],
            'city' => $db['city'] === '1',
            'built' => $built,
            'built_iso' => $built > 0 ? gmdate('Y-m-d', $built) : '',
            'age_days' => $ageDays,
            'stale' => self::isStale(),
        );
    }

    /**
     * @param string $ip
     * @return object|null legacy-shaped record
     */
    public static function lookup($ip)
    {
        $ip = trim((string) $ip);
        if ($ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        $db = self::activeDatabase();
        if (!$db) {
            return null;
        }
        if ($db['kind'] === 'mmdb') {
            return self::lookupMmdb($ip, $db);
        }
        return self::lookupDat($ip, $db);
    }

    public static function lookupCurrentVisitor()
    {
        $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        return self::lookup($ip);
    }

    public static function countryCode($ip)
    {
        $rec = self::lookup($ip);
        if (!$rec || empty($rec->country_code)) {
            return false;
        }
        return $rec->country_code;
    }

    /**
     * @return array<string,mixed>|null
     */
    private static function mmdbMetadata()
    {
        $reader = self::mmdbReader();
        if (!$reader) {
            return null;
        }
        try {
            $meta = $reader->metadata();
            if (is_object($meta)) {
                return array(
                    'build_epoch' => isset($meta->buildEpoch) ? (int) $meta->buildEpoch : 0,
                    'database_type' => isset($meta->databaseType) ? (string) $meta->databaseType : '',
                );
            }
        } catch (Exception $e) {
            error_log('[MAS_Statistics] GeoIP metadata read failed');
        }
        return null;
    }

    private static function mmdbReader()
    {
        if (self::$mmdbReader !== null) {
            return self::$mmdbReader;
        }
        $db = self::activeDatabase();
        if (!$db || $db['kind'] !== 'mmdb') {
            return null;
        }
        $autoload = MAS_STATISTICS_ROOT . '/vendor/autoload.php';
        if (!is_file($autoload)) {
            error_log('[MAS_Statistics] GeoIP vendor autoload missing');
            return null;
        }
        require_once $autoload;
        try {
            self::$mmdbReader = new GeoIp2\Database\Reader($db['file']);
            return self::$mmdbReader;
        } catch (Exception $e) {
            error_log('[MAS_Statistics] GeoIP MMDB open failed');
            self::$mmdbReader = null;
            return null;
        }
    }

    /**
     * @param string $ip
     * @param array<string,string> $db
     * @return object|null
     */
    private static function lookupMmdb($ip, array $db)
    {
        $reader = self::mmdbReader();
        if (!$reader) {
            return null;
        }
        $record = self::blankRecord();
        try {
            if ($db['city'] === '1') {
                $city = $reader->city($ip);
                $record->country_code = isset($city->country->isoCode) ? (string) $city->country->isoCode : '';
                $record->country_name = isset($city->country->name) ? (string) $city->country->name : '';
                $record->region = isset($city->mostSpecificSubdivision->isoCode) ? (string) $city->mostSpecificSubdivision->isoCode : '';
                $record->city = isset($city->city->name) ? (string) $city->city->name : '';
                $record->postal_code = isset($city->postal->code) ? (string) $city->postal->code : '';
                $record->latitude = isset($city->location->latitude) ? $city->location->latitude : 0;
                $record->longitude = isset($city->location->longitude) ? $city->location->longitude : 0;
                $record->time_zone = isset($city->location->timeZone) ? (string) $city->location->timeZone : '';
                $record->metro_code = isset($city->location->metroCode) ? $city->location->metroCode : 0;
                $record->continent_code = isset($city->continent->code) ? (string) $city->continent->code : '';
            } else {
                $country = $reader->country($ip);
                $record->country_code = isset($country->country->isoCode) ? (string) $country->country->isoCode : '';
                $record->country_name = isset($country->country->name) ? (string) $country->country->name : '';
                $record->continent_code = isset($country->continent->code) ? (string) $country->continent->code : '';
            }
        } catch (Exception $e) {
            return null;
        }
        if ($record->country_code === '' && $record->country_name === '') {
            return null;
        }
        $record->country_code3 = $record->country_code;
        return $record;
    }

    /**
     * @param string $ip
     * @param array<string,string> $db
     * @return object|null
     */
    private static function lookupDat($ip, array $db)
    {
        if (!self::openLegacy($db['file'])) {
            return null;
        }
        $record = self::blankRecord();
        try {
            if ($db['city'] === '1' && function_exists('GeoIP_record_by_addr')) {
                $legacy = GeoIP_record_by_addr(self::$datHandle, $ip);
                if (is_object($legacy)) {
                    return $legacy;
                }
            }
            if (function_exists('geoip_country_code_by_addr')) {
                $code = geoip_country_code_by_addr(self::$datHandle, $ip);
                $name = function_exists('geoip_country_name_by_addr') ? geoip_country_name_by_addr(self::$datHandle, $ip) : '';
                if ($code) {
                    $record->country_code = (string) $code;
                    $record->country_code3 = (string) $code;
                    $record->country_name = (string) $name;
                    return $record;
                }
            }
        } catch (Exception $e) {
            error_log('[MAS_Statistics] Legacy GeoIP lookup failed');
        }
        return null;
    }

    private static function openLegacy($file)
    {
        if (self::$datHandle) {
            return true;
        }
        $inc = self::geoipDir() . '/geoip.inc';
        if (!is_file($inc)) {
            error_log('[MAS_Statistics] Legacy geoip.inc missing');
            return false;
        }
        require_once $inc;
        if (!function_exists('geoip_open')) {
            return false;
        }
        $flags = defined('GEOIP_STANDARD') ? GEOIP_STANDARD : 0;
        self::$datHandle = @geoip_open($file, $flags);
        return (bool) self::$datHandle;
    }

    private static function closeLegacy()
    {
        if (self::$datHandle && function_exists('geoip_close')) {
            @geoip_close(self::$datHandle);
        }
        self::$datHandle = null;
    }

    /**
     * @return object
     */
    private static function blankRecord()
    {
        $record = new stdClass();
        $record->country_code = '';
        $record->country_code3 = '';
        $record->country_name = '';
        $record->region = '';
        $record->city = '';
        $record->postal_code = '';
        $record->latitude = 0;
        $record->longitude = 0;
        $record->area_code = 0;
        $record->dma_code = 0;
        $record->metro_code = 0;
        $record->continent_code = '';
        $record->time_zone = '';
        return $record;
    }

    /**
     * Read MaxMind credentials from CMS config.php only.
     * @return array{account:string,license:string}
     */
    public static function maxmindCredentials()
    {
        $account = '';
        $license = '';
        if (defined('MAS_STATISTICS_MAXMIND_ACCOUNT_ID')) {
            $account = trim((string) MAS_STATISTICS_MAXMIND_ACCOUNT_ID);
        }
        if (defined('MAS_STATISTICS_MAXMIND_LICENSE_KEY')) {
            $license = trim((string) MAS_STATISTICS_MAXMIND_LICENSE_KEY);
        }
        $config = cmsms()->GetConfig();
        if ($account === '' && !empty($config['MAS_STATISTICS_MAXMIND_ACCOUNT_ID'])) {
            $account = trim((string) $config['MAS_STATISTICS_MAXMIND_ACCOUNT_ID']);
        }
        if ($license === '' && !empty($config['MAS_STATISTICS_MAXMIND_LICENSE_KEY'])) {
            $license = trim((string) $config['MAS_STATISTICS_MAXMIND_LICENSE_KEY']);
        }
        return array('account' => $account, 'license' => $license);
    }
}
