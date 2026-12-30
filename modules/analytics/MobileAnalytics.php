<?php
/**
 * Mobile Analytics Deep Dive Module
 * Detailed mobile vs desktop analytics
 * 
 * @package Statistics
 * @subpackage Analytics
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsMobileAnalytics', false)) {
class StatisticsMobileAnalytics
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Get mobile vs desktop traffic split
     */
    public function getMobileDesktopSplit()
    {
        $mobile = $this->parent->GetValue('count_mobile');
        $desktop = $this->parent->GetValue('count_desktop');
        $total = $mobile + $desktop;
        
        return array(
            'mobile' => intval($mobile),
            'desktop' => intval($desktop),
            'total' => $total,
            'mobile_percentage' => ($total > 0) ? round(($mobile / $total) * 100, 2) : 0,
            'desktop_percentage' => ($total > 0) ? round(($desktop / $total) * 100, 2) : 0
        );
    }
    
    /**
     * Get device category breakdown (smartphone, tablet, desktop)
     */
    public function getDeviceCategories()
    {
        $smartphone = (int) $this->parent->GetValue('count_smartphone_total');
        if ($smartphone === 0) {
            $rows = $this->parent->GetValues('count_smartphone', 'value', 'DESC', -1);
            if (is_array($rows)) {
                foreach ($rows as $row) {
                    $smartphone += isset($row[1]) ? (int) $row[1] : (isset($row['value']) ? (int) $row['value'] : 0);
                }
            }
        }
        $tablet = $this->parent->GetValue('count_tablet');
        $desktop = $this->parent->GetValue('count_desktop');
        $total = $smartphone + $tablet + $desktop;
        
        return array(
            'smartphone' => intval($smartphone),
            'tablet' => intval($tablet),
            'desktop' => intval($desktop),
            'total' => $total,
            'smartphone_pct' => ($total > 0) ? round(($smartphone / $total) * 100, 2) : 0,
            'tablet_pct' => ($total > 0) ? round(($tablet / $total) * 100, 2) : 0,
            'desktop_pct' => ($total > 0) ? round(($desktop / $total) * 100, 2) : 0
        );
    }
    
    /**
     * Get mobile OS versions breakdown
     */
    public function getMobileOSVersions($limit = 20)
    {
        $sql = "SELECT seckey as os_version, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_mobile_os' ORDER BY count DESC LIMIT ?";
        
        $result = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get iOS versions breakdown
     */
    public function getiOSVersions($limit = 10)
    {
        $sql = "SELECT seckey as version, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_ios_version' ORDER BY count DESC LIMIT ?";
        
        $result = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get Android versions breakdown
     */
    public function getAndroidVersions($limit = 10)
    {
        $sql = "SELECT seckey as version, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_android_version' ORDER BY count DESC LIMIT ?";
        
        $result = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$result) {
            return array();
        }
        
        return $result;
    }
    
    /**
     * Get screen resolutions by device type
     */
    public function getScreenResolutionsByDevice()
    {
        $resolutions = array(
            'mobile' => array(),
            'tablet' => array(),
            'desktop' => array()
        );
        
        // Get mobile resolutions
        $sql = "SELECT seckey as resolution, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_mobile_resolution' ORDER BY count DESC LIMIT 10";
        $resolutions['mobile'] = $this->db->GetArray($sql) ?: array();
        
        // Get tablet resolutions
        $sql = "SELECT seckey as resolution, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_tablet_resolution' ORDER BY count DESC LIMIT 10";
        $resolutions['tablet'] = $this->db->GetArray($sql) ?: array();
        
        // Get desktop resolutions
        $sql = "SELECT seckey as resolution, value as count FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_desktop_resolution' ORDER BY count DESC LIMIT 10";
        $resolutions['desktop'] = $this->db->GetArray($sql) ?: array();
        
        return $resolutions;
    }
    
    /**
     * Get mobile vs desktop bounce rates
     */
    public function getMobileDesktopBounceRates()
    {
        $mobileBounces = $this->parent->GetValue('count_mobile_bounces');
        $mobileVisits = $this->parent->GetValue('count_mobile');
        
        $desktopBounces = $this->parent->GetValue('count_desktop_bounces');
        $desktopVisits = $this->parent->GetValue('count_desktop');
        
        return array(
            'mobile_bounce_rate' => ($mobileVisits > 0) ? round(($mobileBounces / $mobileVisits) * 100, 2) : 0,
            'desktop_bounce_rate' => ($desktopVisits > 0) ? round(($desktopBounces / $desktopVisits) * 100, 2) : 0,
            'mobile_bounces' => intval($mobileBounces),
            'desktop_bounces' => intval($desktopBounces)
        );
    }
    
    /**
     * Get average session duration by device type
     */
    public function getSessionDurationByDevice()
    {
        // Get average session duration for mobile
        $sql = "SELECT AVG(lastseen - firstseen) as avg_duration FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE is_mobile=1 AND lastseen > ?";
        
        $weekAgo = time() - (7 * 24 * 60 * 60);
        $mobileDuration = $this->db->GetOne($sql, array($weekAgo));
        
        // Get average session duration for desktop
        $sql = "SELECT AVG(lastseen - firstseen) as avg_duration FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE is_mobile=0 AND lastseen > ?";
        
        $desktopDuration = $this->db->GetOne($sql, array($weekAgo));
        
        return array(
            'mobile_avg_seconds' => intval($mobileDuration ?? 0),
            'desktop_avg_seconds' => intval($desktopDuration ?? 0),
            'mobile_avg_minutes' => round(($mobileDuration ?? 0) / 60, 2),
            'desktop_avg_minutes' => round(($desktopDuration ?? 0) / 60, 2)
        );
    }
    
    /**
     * Track device type
     */
    public function trackDeviceType($isMobile, $isTablet = false)
    {
        if ($isTablet) {
            $this->parent->IncrementValue('count_tablet');
        } elseif ($isMobile) {
            $this->parent->IncrementValue('count_mobile');
            $this->parent->IncrementValue('count_smartphone_total');
        } else {
            $this->parent->IncrementValue('count_desktop');
        }
    }
    
    /**
     * Track mobile OS version
     */
    public function trackMobileOSVersion($osVersion)
    {
        if ($osVersion && $osVersion != '') {
            $this->parent->IncrementValue('count_mobile_os', $osVersion);
            
            // Track iOS specifically
            if (stripos($osVersion, 'iOS') !== false) {
                $version = str_replace('iOS ', '', $osVersion);
                $this->parent->IncrementValue('count_ios_version', $version);
            }
            
            // Track Android specifically
            if (stripos($osVersion, 'Android') !== false) {
                $version = str_replace('Android ', '', $osVersion);
                $this->parent->IncrementValue('count_android_version', $version);
            }
        }
    }
}
} // MAS coexistence guard
