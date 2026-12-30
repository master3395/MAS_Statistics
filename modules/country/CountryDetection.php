<?php
/**
 * Country Detection Module
 * Handles all country detection functionality for Statistics module
 * 
 * @package Statistics
 * @subpackage Country Detection
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsCountryDetection', false)) {
class StatisticsCountryDetection
{
    private $parent;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
    }
    
    /**
     * Get host from IP address
     */
    public function getHostFromIP($ip, $alwaysreturnbool = false)
    {
        $retval = false;
        if ($ip == "::1") {
            $retval = "localhost";
        }
        
        if (!$retval) {
            $retval = @gethostbyaddr($ip);
            if ($retval == $ip) {
                $retval = false;
            }
        }
        
        if ($alwaysreturnbool && !$retval) {
            $retval = "NOHOSTNAME";
        }
        
        return $retval;
    }
    
    /**
     * Get super domain from hostname
     */
    public function getSuperDomain()
    {
        $result = "";
        $hostname = $this->getHostFromIP($_SERVER['REMOTE_ADDR']);
        if ($hostname) {
            $hostArray = explode(".", $hostname);
            $result = strtoupper($hostArray[count($hostArray) - 1]);
        }
        return $result;
    }
    
    /**
     * Detect country using selected method
     */
    public function detectCountry()
    {
        static $detectedas = false;
        if ($detectedas) return $detectedas;
        
        $result = false;
        $method = $this->parent->GetPreference("countrydetection", "superdomain");
        
        switch ($method) {
            case "superdomain":
                $country = $this->getSuperDomain();
                if ($country != "") {
                    $result = $country;
                }
                break;
                
            case "geoip":
                if (!defined('MAS_STATISTICS_ROOT')) {
                    define('MAS_STATISTICS_ROOT', dirname(dirname(__DIR__)));
                }
                require_once MAS_STATISTICS_ROOT . '/lib/class.mas_statistics_geoip.php';
                $ip = isset($_SERVER['REMOTE_ADDR']) ? (string) $_SERVER['REMOTE_ADDR'] : '';
                $countrycode = MAS_Statistics_GeoIP::countryCode($ip);
                if ($countrycode) {
                    $result = $countrycode;
                }
                break;
                
            default:
                break;
        }
        
        $detectedas = $result;
        return $result;
    }
    
    /**
     * Count country statistics
     */
    public function countCountry()
    {
        $result = $this->detectCountry();
        if ($result) {
            $this->parent->IncrementValue("count_country", $result);
        }
    }
    
    /**
     * Get country name from country code
     */
    public function getCountryName($countryCode)
    {
        return $this->parent->Lang("country_" . $countryCode);
    }
}
} // MAS coexistence guard
