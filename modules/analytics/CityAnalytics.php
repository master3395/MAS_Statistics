<?php
/**
 * City-Level Analytics Module
 * Leverages GeoLite2-City database for detailed geographic analytics
 * 
 * @package Statistics
 * @subpackage Analytics
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsCityAnalytics', false)) {
class StatisticsCityAnalytics
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Get top cities with visitor counts
     */
    public function getTopCities($limit = 20)
    {
        $sql = "SELECT seckey as city, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name=? ORDER BY value DESC LIMIT ?";
        
        $result = $this->db->GetArray($sql, array('count_city', intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get regional breakdown (states/provinces)
     */
    public function getTopRegions($limit = 20)
    {
        $sql = "SELECT seckey as region, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name=? ORDER BY value DESC LIMIT ?";
        
        $result = $this->db->GetArray($sql, array('count_region', intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get timezone distribution
     */
    public function getTimezoneDistribution()
    {
        $sql = "SELECT seckey as timezone, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name=? ORDER BY value DESC";
        
        $result = $this->db->GetArray($sql, array('count_timezone'));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get city-country mapping data
     */
    public function getCityCountryMap($limit = 50)
    {
        // Get cities with their country codes from visitor data
        $sql = "SELECT DISTINCT city, country, COUNT(*) as visits 
                FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE city IS NOT NULL AND city != '' 
                GROUP BY city, country 
                ORDER BY visits DESC 
                LIMIT ?";
        
        $result = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Track city visit
     */
    public function trackCityVisit($city, $region = '', $timezone = '')
    {
        if ($city && $city != '') {
            $this->parent->IncrementValue('count_city', $city);
        }
        
        if ($region && $region != '') {
            $this->parent->IncrementValue('count_region', $region);
        }
        
        if ($timezone && $timezone != '') {
            $this->parent->IncrementValue('count_timezone', $timezone);
        }
    }
    
    /**
     * Get geographic coordinates for mapping
     */
    public function getVisitorCoordinates($limit = 100)
    {
        $sql = "SELECT latitude, longitude, COUNT(*) as count 
                FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE latitude IS NOT NULL AND longitude IS NOT NULL 
                GROUP BY latitude, longitude 
                ORDER BY count DESC 
                LIMIT ?";
        
        $result = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get peak hours by timezone
     */
    public function getPeakHoursByTimezone($timezone = null)
    {
        $hourCounts = array();
        
        for ($hour = 0; $hour < 24; $hour++) {
            $hourCounts[$hour] = 0;
        }
        
        // Get visit times and convert to timezone
        $sql = "SELECT lastseen FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastseen > ?";
        
        $weekAgo = time() - (7 * 24 * 60 * 60);
        $result = $this->db->GetArray($sql, array($weekAgo));
        
        if ($result) {
            foreach ($result as $row) {
                $hour = intval(date('G', $row['lastseen']));
                $hourCounts[$hour]++;
            }
        }
        
        return $hourCounts;
    }
    
    /**
     * Generate heatmap data for world map visualization
     */
    public function getHeatmapData()
    {
        // Get country counts with coordinates
        $countries = array();
        
        $sql = "SELECT seckey as country_code, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name=? ORDER BY count DESC";
        
        $result = $this->db->GetArray($sql, array('count_country'));
        
        if ($result) {
            foreach ($result as $row) {
                $countries[] = array(
                    'country' => $row['country_code'],
                    'visits' => intval($row['count'])
                );
            }
        }
        
        return $countries;
    }
}
} // MAS coexistence guard
