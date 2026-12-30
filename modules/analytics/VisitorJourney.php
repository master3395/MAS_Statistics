<?php
/**
 * Visitor Journey Visualization Module
 * Track and visualize visitor paths through the site
 * 
 * @package Statistics
 * @subpackage Analytics
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsVisitorJourney', false)) {
class StatisticsVisitorJourney
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Get common page flows (most frequent paths)
     */
    public function getCommonPageFlows($limit = 20)
    {
        $limit = max(1, min(100, intval($limit)));
        $track = cms_db_prefix() . 'module_stat_visitortrack';
        // Sample recent multi-page visitors. Ordering the oldest 20k track rows
        // only returned historical one-page visits on long-lived sites.
        $sql = "SELECT t.visitorid, t.pageid, t.accesstime
                FROM $track t
                INNER JOIN (
                    SELECT visitorid
                    FROM $track
                    GROUP BY visitorid
                    HAVING COUNT(*) > 1
                    ORDER BY MAX(accesstime) DESC
                    LIMIT 250
                ) recent ON recent.visitorid = t.visitorid
                ORDER BY t.visitorid ASC, t.accesstime ASC
                LIMIT 20000";
        try {
            $rows = $this->db->GetArray($sql);
        } catch (Exception $e) {
            error_log('[MAS_Statistics] visitor journey query failed');
            return array();
        }
        if (!is_array($rows) || count($rows) === 0) {
            return array();
        }
        $counts = array();
        $prevVisitor = null;
        $prevPage = '';
        foreach ($rows as $row) {
            $vid = isset($row['visitorid']) ? (string) $row['visitorid'] : '';
            $pageId = isset($row['pageid']) ? $row['pageid'] : '';
            $alias = $this->parent->GetPageAliasFromID($pageId);
            $label = $alias ? (string) $alias : (string) $pageId;
            if ($vid === '' || $label === '') {
                continue;
            }
            if ($prevVisitor === $vid && $prevPage !== '' && $prevPage !== $label) {
                $flow = $prevPage . ' -> ' . $label;
                if (!isset($counts[$flow])) {
                    $counts[$flow] = 0;
                }
                $counts[$flow]++;
            }
            $prevVisitor = $vid;
            $prevPage = $label;
        }
        arsort($counts);
        $flows = array();
        $i = 0;
        foreach ($counts as $flow => $count) {
            $flows[] = array(
                'flow' => $flow,
                'count' => $count,
                'steps' => explode(' -> ', $flow),
                'step_count' => 2,
            );
            $i++;
            if ($i >= $limit) {
                break;
            }
        }
        return $flows;
    }
    
    /**
     * Get top visitor journeys (entry → exit paths)
     */
    public function getTopJourneys($limit = 20)
    {
        $sql = "SELECT lastpage, COUNT(*) as count FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastpage IS NOT NULL 
                GROUP BY lastpage 
                ORDER BY count DESC 
                LIMIT ?";
        
        $journeys = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$journeys) {
            return array();
        }
        
        return $journeys;
    }
    
    /**
     * Get funnel tracking data
     */
    public function getFunnelData($steps = array())
    {
        if (empty($steps)) {
            return array();
        }
        
        $funnelData = array();
        $previousCount = null;
        
        foreach ($steps as $index => $step) {
            $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_data 
                    WHERE name='count_page' AND value=?";
            
            $count = $this->db->GetOne($sql, array($step));
            $count = intval($count ?? 0);
            
            $dropoff = 0;
            $dropoffPct = 0;
            
            if ($previousCount !== null) {
                $dropoff = $previousCount - $count;
                $dropoffPct = ($previousCount > 0) ? round(($dropoff / $previousCount) * 100, 2) : 0;
            }
            
            $funnelData[] = array(
                'step' => $index + 1,
                'page' => $step,
                'visitors' => $count,
                'dropoff' => $dropoff,
                'dropoff_pct' => $dropoffPct,
                'conversion_rate' => ($index == 0) ? 100 : round(($count / $funnelData[0]['visitors']) * 100, 2)
            );
            
            $previousCount = $count;
        }
        
        return $funnelData;
    }
    
    /**
     * Get page depth statistics
     */
    public function getPageDepthStats()
    {
        $depths = array();
        
        for ($depth = 1; $depth <= 10; $depth++) {
            $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                    WHERE pagecount = ?";
            
            $count = $this->db->GetOne($sql, array($depth));
            $depths[$depth] = intval($count ?? 0);
        }
        
        // 10+ pages
        $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE pagecount > 10";
        
        $depths['10+'] = intval($this->db->GetOne($sql) ?? 0);
        
        return $depths;
    }
    
    /**
     * Get average pages per session
     */
    public function getAveragePagesPerSession()
    {
        $sql = "SELECT AVG(pagecount) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE pagecount > 0";
        
        $avg = $this->db->GetOne($sql);
        
        return round($avg ?? 0, 2);
    }
    
    /**
     * Get engagement scoring (categorize visitors)
     */
    public function getEngagementScoring()
    {
        // Bounces (1 page)
        $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE pagecount = 1";
        $bounces = intval($this->db->GetOne($sql) ?? 0);
        
        // Low engagement (2-3 pages)
        $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE pagecount BETWEEN 2 AND 3";
        $lowEngagement = intval($this->db->GetOne($sql) ?? 0);
        
        // Medium engagement (4-7 pages)
        $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE pagecount BETWEEN 4 AND 7";
        $mediumEngagement = intval($this->db->GetOne($sql) ?? 0);
        
        // High engagement (8+ pages)
        $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE pagecount >= 8";
        $highEngagement = intval($this->db->GetOne($sql) ?? 0);
        
        $total = $bounces + $lowEngagement + $mediumEngagement + $highEngagement;
        
        return array(
            'bounces' => $bounces,
            'low_engagement' => $lowEngagement,
            'medium_engagement' => $mediumEngagement,
            'high_engagement' => $highEngagement,
            'total' => $total,
            'bounce_pct' => ($total > 0) ? round(($bounces / $total) * 100, 2) : 0,
            'low_pct' => ($total > 0) ? round(($lowEngagement / $total) * 100, 2) : 0,
            'medium_pct' => ($total > 0) ? round(($mediumEngagement / $total) * 100, 2) : 0,
            'high_pct' => ($total > 0) ? round(($highEngagement / $total) * 100, 2) : 0
        );
    }
    
    /**
     * Track page flow
     */
    public function trackPageFlow($pages)
    {
        if (is_array($pages) && count($pages) > 1) {
            $flow = implode(' → ', array_slice($pages, 0, 5)); // Limit to 5 pages
            $this->parent->IncrementValue('count_page_flow', $flow);
        }
    }
    
    /**
     * Get session duration distribution
     */
    public function getSessionDurationDistribution()
    {
        $distribution = array(
            '0-30s' => 0,
            '30s-1m' => 0,
            '1-3m' => 0,
            '3-5m' => 0,
            '5-10m' => 0,
            '10m+' => 0
        );
        
        $sql = "SELECT (lastseen - firstseen) as duration FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastseen > firstseen AND lastseen > ?";
        
        $weekAgo = time() - (7 * 24 * 60 * 60);
        $sessions = $this->db->GetArray($sql, array($weekAgo));
        
        if ($sessions) {
            foreach ($sessions as $session) {
                $duration = intval($session['duration']);
                
                if ($duration < 30) {
                    $distribution['0-30s']++;
                } elseif ($duration < 60) {
                    $distribution['30s-1m']++;
                } elseif ($duration < 180) {
                    $distribution['1-3m']++;
                } elseif ($duration < 300) {
                    $distribution['3-5m']++;
                } elseif ($duration < 600) {
                    $distribution['5-10m']++;
                } else {
                    $distribution['10m+']++;
                }
            }
        }
        
        return $distribution;
    }
}
} // MAS coexistence guard
