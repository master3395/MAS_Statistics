<?php
/**
 * GeoIP2 Wrapper for Legacy Compatibility
 * 
 * This wrapper provides backward compatibility between the old GeoIP Legacy API
 * and the new GeoIP2 API, allowing existing Statistics module code to work
 * with the new GeoLite2-City.mmdb database.
 * 
 * @copyright 2025 newstargeted.com
 * @license   MIT
 */

// Prevent direct access
if (!defined('APP_INIT') && !defined('CMS_VERSION')) {
    http_response_code(404);
    exit('404 Not Found');
}

// Load GeoIP2 library via Composer autoload
require_once __DIR__ . '/../vendor/autoload.php';

use GeoIp2\Database\Reader;

/**
 * GeoIP2 Wrapper Class
 * Provides legacy-compatible functions for the Statistics module
 */
if (!class_exists('GeoIP2Wrapper', false)) {
class GeoIP2Wrapper
{
    private static $cityReader = null;
    private static $dbPath = null;
    
    /**
     * Initialize the GeoIP2 City database reader
     */
    private static function initCityReader()
    {
        if (self::$cityReader === null) {
            if (self::$dbPath === null) {
                self::$dbPath = __DIR__ . '/GeoLite2-City.mmdb';
            }
            
            if (!file_exists(self::$dbPath)) {
                trigger_error("GeoIP2: Database file not found: " . self::$dbPath, E_USER_WARNING);
                return false;
            }
            
            try {
                self::$cityReader = new Reader(self::$dbPath);
            } catch (Exception $e) {
                trigger_error("GeoIP2: Failed to open database: " . $e->getMessage(), E_USER_WARNING);
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Set custom database path
     */
    public static function setDatabasePath($path)
    {
        self::$dbPath = $path;
        self::$cityReader = null; // Reset reader to use new path
    }
    
    /**
     * Get country code by IP address
     * Legacy compatible function
     */
    public static function getCountryCode($ip)
    {
        if (!self::initCityReader()) {
            return false;
        }
        
        try {
            $record = self::$cityReader->city($ip);
            return $record->country->isoCode;
        } catch (Exception $e) {
            // IP not found or invalid
            return false;
        }
    }
    
    /**
     * Get country name by IP address
     * Legacy compatible function
     */
    public static function getCountryName($ip)
    {
        if (!self::initCityReader()) {
            return false;
        }
        
        try {
            $record = self::$cityReader->city($ip);
            return $record->country->name;
        } catch (Exception $e) {
            return false;
        }
    }
    
    /**
     * Get full city record by IP address
     * Returns object compatible with legacy geoiprecord
     */
    public static function getCityRecord($ip)
    {
        if (!is_string($ip) || $ip === '' || !filter_var($ip, FILTER_VALIDATE_IP)) {
            return null;
        }
        if (!self::initCityReader()) {
            return null;
        }
        
        try {
            $record = self::$cityReader->city($ip);
            
            // Create legacy-compatible record object
            $legacyRecord = new stdClass();
            $legacyRecord->country_code = $record->country->isoCode ?? '';
            $legacyRecord->country_code3 = $record->country->isoCode ?? '';
            $legacyRecord->country_name = $record->country->name ?? '';
            $legacyRecord->region = $record->subdivisions[0]->isoCode ?? '';
            $legacyRecord->city = $record->city->name ?? '';
            $legacyRecord->postal_code = $record->postal->code ?? '';
            $legacyRecord->latitude = $record->location->latitude ?? 0;
            $legacyRecord->longitude = $record->location->longitude ?? 0;
            $legacyRecord->area_code = 0; // Not available in GeoIP2
            $legacyRecord->dma_code = $record->location->metroCode ?? 0;
            $legacyRecord->metro_code = $record->location->metroCode ?? 0;
            $legacyRecord->continent_code = $record->continent->code ?? '';
            $legacyRecord->time_zone = $record->location->timeZone ?? '';
            
            return $legacyRecord;
        } catch (Exception $e) {
            return null;
        }
    }
    
    /**
     * Close the reader (cleanup)
     */
    public static function close()
    {
        self::$cityReader = null;
    }
}

/**
 * Legacy-compatible wrapper functions
 * These functions maintain compatibility with the old GeoIP API
 */

/**
 * Open GeoIP database (legacy compatibility)
 * Returns a pseudo-handle for compatibility
 */
if (!function_exists('geoip_open')) {
    function geoip_open($filename, $flags)
    {
        GeoIP2Wrapper::setDatabasePath($filename);
        return true;
    }
}

if (!function_exists('geoip_close')) {
    function geoip_close($gi)
    {
        GeoIP2Wrapper::close();
        return true;
    }
}

if (!function_exists('geoip_country_code_by_addr')) {
    function geoip_country_code_by_addr($gi, $addr)
    {
        return GeoIP2Wrapper::getCountryCode($addr);
    }
}

if (!function_exists('geoip_country_name_by_addr')) {
    function geoip_country_name_by_addr($gi, $addr)
    {
        return GeoIP2Wrapper::getCountryName($addr);
    }
}

if (!function_exists('GeoIP_record_by_addr')) {
    function GeoIP_record_by_addr($gi, $addr)
    {
        return GeoIP2Wrapper::getCityRecord($addr);
    }
}

if (!function_exists('GeoIP_record_from_server')) {
    function GeoIP_record_from_server($gi)
    {
        $addr = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
        if ($addr === '' || !filter_var($addr, FILTER_VALIDATE_IP)) {
            return null;
        }
        return GeoIP_record_by_addr($gi, $addr);
    }
}

if (!function_exists('geoip_country_code_by_name')) {
    function geoip_country_code_by_name($gi, $name)
    {
        $addr = gethostbyname($name);
        if (!$addr || $addr == $name) {
            return false;
        }
        return GeoIP2Wrapper::getCountryCode($addr);
    }
}

if (!function_exists('geoip_country_name_by_name')) {
    function geoip_country_name_by_name($gi, $name)
    {
        $addr = gethostbyname($name);
        if (!$addr || $addr == $name) {
            return false;
        }
        return GeoIP2Wrapper::getCountryName($addr);
    }
}

// Define legacy constants for compatibility
if (!defined('GEOIP_STANDARD')) {
    define('GEOIP_STANDARD', 0);
}
if (!defined('GEOIP_MEMORY_CACHE')) {
    define('GEOIP_MEMORY_CACHE', 1);
}
if (!defined('GEOIP_SHARED_MEMORY')) {
    define('GEOIP_SHARED_MEMORY', 2);
}
if (!defined('GEOIP_COUNTRY_EDITION')) {
    define('GEOIP_COUNTRY_EDITION', 1);
}
if (!defined('GEOIP_CITY_EDITION_REV1')) {
    define('GEOIP_CITY_EDITION_REV1', 2);
}

// Country codes array for compatibility
global $GEOIP_COUNTRY_CODES;
$GEOIP_COUNTRY_CODES = array(
    "", "AP", "EU", "AD", "AE", "AF", "AG", "AI", "AL", "AM", "CW", "AO", "AQ", "AR",
    "AS", "AT", "AU", "AW", "AZ", "BA", "BB", "BD", "BE", "BF", "BG", "BH", "BI",
    "BJ", "BM", "BN", "BO", "BR", "BS", "BT", "BV", "BW", "BY", "BZ", "CA", "CC",
    "CD", "CF", "CG", "CH", "CI", "CK", "CL", "CM", "CN", "CO", "CR", "CU", "CV",
    "CX", "CY", "CZ", "DE", "DJ", "DK", "DM", "DO", "DZ", "EC", "EE", "EG", "EH",
    "ER", "ES", "ET", "FI", "FJ", "FK", "FM", "FO", "FR", "SX", "GA", "GB", "GD",
    "GE", "GF", "GH", "GI", "GL", "GM", "GN", "GP", "GQ", "GR", "GS", "GT", "GU",
    "GW", "GY", "HK", "HM", "HN", "HR", "HT", "HU", "ID", "IE", "IL", "IN", "IO",
    "IQ", "IR", "IS", "IT", "JM", "JO", "JP", "KE", "KG", "KH", "KI", "KM", "KN",
    "KP", "KR", "KW", "KY", "KZ", "LA", "LB", "LC", "LI", "LK", "LR", "LS", "LT",
    "LU", "LV", "LY", "MA", "MC", "MD", "MG", "MH", "MK", "ML", "MM", "MN", "MO",
    "MP", "MQ", "MR", "MS", "MT", "MU", "MV", "MW", "MX", "MY", "MZ", "NA", "NC",
    "NE", "NF", "NG", "NI", "NL", "NO", "NP", "NR", "NU", "NZ", "OM", "PA", "PE",
    "PF", "PG", "PH", "PK", "PL", "PM", "PN", "PR", "PS", "PT", "PW", "PY", "QA",
    "RE", "RO", "RU", "RW", "SA", "SB", "SC", "SD", "SE", "SG", "SH", "SI", "SJ",
    "SK", "SL", "SM", "SN", "SO", "SR", "ST", "SV", "SY", "SZ", "TC", "TD", "TF",
    "TG", "TH", "TJ", "TK", "TM", "TN", "TO", "TL", "TR", "TT", "TV", "TW", "TZ",
    "UA", "UG", "UM", "US", "UY", "UZ", "VA", "VC", "VE", "VG", "VI", "VN", "VU",
    "WF", "WS", "YE", "YT", "RS", "ZA", "ZM", "ME", "ZW", "A1", "A2", "O1", "AX",
    "GG", "IM", "JE", "BL", "MF", "BQ", "SS"
);
} // MAS coexistence guard
