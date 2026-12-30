<?php
/**
 * Enhanced Bounce Rate Analytics Module
 * Detailed bounce rate analysis by page, source, and trends
 * 
 * @package Statistics
 * @subpackage Analytics
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsBounceAnalytics', false)) {
class StatisticsBounceAnalytics
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Get overall bounce rate
     */
    public function getOverallBounceRate()
    {
        $totalVisitors = $this->parent->GetValue('count_visitors');
        $totalBounces = $this->parent->GetValue('count_bounces');
        
        if ($totalVisitors == 0) {
            return 0;
        }
        
        return round(($totalBounces / $totalVisitors) * 100, 2);
    }
    
    /**
     * Get bounce rate by page
     */
    public function getBounceRateByPage($limit = 20)
    {
        $bounceRates = array();
        
        // Get pages with their visit counts
        $sql = "SELECT seckey as page, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_first_page' ORDER BY visits DESC LIMIT ?";
        
        $pages = $this->db->GetArray($sql, array(intval($limit)));
        if (!$pages) {
            $sql = "SELECT seckey as page, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                    WHERE name='count_access_page' ORDER BY visits DESC LIMIT ?";
            $pages = $this->db->GetArray($sql, array(intval($limit)));
        }
        
        if ($pages) {
            foreach ($pages as $page) {
                $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data 
                        WHERE name='count_page_bounces' AND seckey=?";
                
                $bounces = $this->db->GetOne($sql, array($page['page']));
                $bounces = intval($bounces ?? 0);
                $visits = intval($page['visits']);
                
                $bounceRates[] = array(
                    'page' => $page['page'],
                    'visits' => $visits,
                    'bounces' => $bounces,
                    'bounce_rate' => ($visits > 0) ? round(($bounces / $visits) * 100, 2) : 0
                );
            }
        }
        
        // Sort by bounce rate (highest first)
        usort($bounceRates, function($a, $b) {
            return $b['bounce_rate'] <=> $a['bounce_rate'];
        });
        
        return $bounceRates;
    }
    
    /**
     * Get bounce rate by traffic source (referer)
     */
    public function getBounceRateBySource($limit = 20)
    {
        $sourceRates = array();
        
        // Get referers with their visit counts
        $sql = "SELECT seckey as referer, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_referer' ORDER BY visits DESC LIMIT ?";
        
        $sources = $this->db->GetArray($sql, array(intval($limit)));
        
        if ($sources) {
            foreach ($sources as $source) {
                $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data 
                        WHERE name='count_source_bounces' AND seckey=?";
                
                $bounces = $this->db->GetOne($sql, array($source['referer']));
                $bounces = intval($bounces ?? 0);
                $visits = intval($source['visits']);
                
                $quality = 'Good';
                $bounceRate = ($visits > 0) ? round(($bounces / $visits) * 100, 2) : 0;
                
                if ($bounceRate > 70) {
                    $quality = 'Poor';
                } elseif ($bounceRate > 50) {
                    $quality = 'Average';
                }
                
                $sourceRates[] = array(
                    'source' => $source['referer'],
                    'visits' => $visits,
                    'bounces' => $bounces,
                    'bounce_rate' => $bounceRate,
                    'quality' => $quality
                );
            }
        }
        
        return $sourceRates;
    }
    
    /**
     * Get bounce rate trends over time
     */
    public function getBounceRateTrends($days = 30)
    {
        $trends = array();
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            $dayKey = date('Ymd', strtotime("-{$i} days"));
            
            $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data 
                    WHERE name='count_day' AND seckey=?";
            
            $visits = $this->db->GetOne($sql, array($dayKey));
            $visits = intval($visits ?? 0);
            
            $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data 
                    WHERE name='count_day_bounces' AND seckey=?";
            
            $bounces = $this->db->GetOne($sql, array($dayKey));
            $bounces = intval($bounces ?? 0);
            
            $bounceRate = ($visits > 0) ? round(($bounces / $visits) * 100, 2) : 0;
            
            $trends[] = array(
                'date' => $date,
                'visits' => $visits,
                'bounces' => $bounces,
                'bounce_rate' => $bounceRate
            );
        }
        
        return $trends;
    }
    
    /**
     * Get pages with highest bounce rates (problem pages)
     */
    public function getProblemPages($minVisits = 10, $limit = 10)
    {
        $bounceRates = $this->getBounceRateByPage(100);
        $problems = array();
        
        foreach ($bounceRates as $page) {
            if ($page['visits'] >= $minVisits && $page['bounce_rate'] > 60) {
                $problems[] = $page;
            }
        }
        
        return array_slice($problems, 0, $limit);
    }
    
    /**
     * Get pages with lowest bounce rates (best performers)
     */
    public function getBestPerformingPages($minVisits = 10, $limit = 10)
    {
        $bounceRates = $this->getBounceRateByPage(100);
        $best = array();
        
        foreach ($bounceRates as $page) {
            if ($page['visits'] >= $minVisits) {
                $best[] = $page;
            }
        }
        
        // Sort by bounce rate (lowest first)
        usort($best, function($a, $b) {
            return $a['bounce_rate'] <=> $b['bounce_rate'];
        });
        
        return array_slice($best, 0, $limit);
    }
    
    /**
     * Track page bounce
     */
    public function trackPageBounce($page)
    {
        if ($page && $page != '') {
            $this->parent->IncrementValue('count_page_bounces', $page);
        }
    }
    
    /**
     * Track source bounce
     */
    public function trackSourceBounce($source)
    {
        if ($source && $source != '') {
            $this->parent->IncrementValue('count_source_bounces', $source);
        }
    }
    
    /**
     * Track daily bounce
     */
    public function trackDailyBounce()
    {
        $today = date('Y-m-d');
        $this->parent->IncrementValue('count_day_bounces', $today);
    }
}
} // MAS coexistence guard
