<?php
/**
 * Date Range Filter Module
 * Custom date range filtering for all statistics
 * 
 * @package Statistics
 * @subpackage Filters
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsDateRangeFilter', false)) {
class StatisticsDateRangeFilter
{
    private $parent;
    private $db;
    private $startDate;
    private $endDate;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Set date range
     */
    public function setDateRange($startDate, $endDate)
    {
        $this->startDate = is_numeric($startDate) ? $startDate : strtotime($startDate);
        $this->endDate = is_numeric($endDate) ? $endDate : strtotime($endDate);
    }
    
    /**
     * Get preset date ranges
     */
    public function getPresetRanges()
    {
        $now = time();
        
        return array(
            'today' => array(
                'label' => 'Today',
                'start' => strtotime('today'),
                'end' => $now
            ),
            'yesterday' => array(
                'label' => 'Yesterday',
                'start' => strtotime('yesterday'),
                'end' => strtotime('today') - 1
            ),
            'last_7_days' => array(
                'label' => 'Last 7 Days',
                'start' => strtotime('-7 days'),
                'end' => $now
            ),
            'last_30_days' => array(
                'label' => 'Last 30 Days',
                'start' => strtotime('-30 days'),
                'end' => $now
            ),
            'this_month' => array(
                'label' => 'This Month',
                'start' => strtotime('first day of this month'),
                'end' => $now
            ),
            'last_month' => array(
                'label' => 'Last Month',
                'start' => strtotime('first day of last month'),
                'end' => strtotime('last day of last month')
            ),
            'this_year' => array(
                'label' => 'This Year',
                'start' => strtotime('first day of January this year'),
                'end' => $now
            ),
            'last_year' => array(
                'label' => 'Last Year',
                'start' => strtotime('first day of January last year'),
                'end' => strtotime('last day of December last year')
            ),
            'all_time' => array(
                'label' => 'All Time',
                'start' => 0,
                'end' => $now
            )
        );
    }
    
    /**
     * Apply preset range
     */
    public function applyPreset($presetName)
    {
        $presets = $this->getPresetRanges();
        
        if (isset($presets[$presetName])) {
            $this->startDate = $presets[$presetName]['start'];
            $this->endDate = $presets[$presetName]['end'];
            return true;
        }
        
        return false;
    }
    
    /**
     * Day hit rows from dated counters. Undated totals are not sliced.
     * @return array<int,array<string,mixed>>
     */
    public function getFilteredDayStats()
    {
        if (!$this->startDate || !$this->endDate) {
            return array();
        }
        $startKey = date('Ymd', (int) $this->startDate);
        $endKey = date('Ymd', (int) $this->endDate);
        $sql = "SELECT seckey, value FROM " . cms_db_prefix() . "module_stat_data
                WHERE name='count_day' AND seckey >= ? AND seckey <= ?
                ORDER BY seckey ASC";
        $rows = $this->db->GetArray($sql, array($startKey, $endKey));
        $out = array();
        if (is_array($rows)) {
            foreach ($rows as $row) {
                $key = isset($row['seckey']) ? (string) $row['seckey'] : '';
                $label = $key;
                if (preg_match('/^(\d{4})(\d{2})(\d{2})$/', $key, $m)) {
                    $label = $m[1] . '-' . $m[2] . '-' . $m[3];
                }
                $out[] = array(
                    'date' => $label,
                    'count' => isset($row['value']) ? (int) $row['value'] : 0,
                );
            }
        }
        return $out;
    }

    /**
     * Get visitors for date range using lastseen on the live visitor table.
     */
    public function getVisitorsInRange()
    {
        if (!$this->startDate || !$this->endDate) {
            return 0;
        }
        
        $sql = "SELECT COUNT(*) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastseen >= ? AND lastseen <= ?";
        
        $count = $this->db->GetOne($sql, array($this->startDate, $this->endDate));
        
        return intval($count ?? 0);
    }
    
    /**
     * Get pageviews for date range
     */
    public function getPageviewsInRange()
    {
        if (!$this->startDate || !$this->endDate) {
            return 0;
        }
        
        $sql = "SELECT SUM(pagecount) FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastseen >= ? AND lastseen <= ?";
        
        $count = $this->db->GetOne($sql, array($this->startDate, $this->endDate));
        
        return intval($count ?? 0);
    }
    
    /**
     * Get top pages for date range
     */
    public function getTopPagesInRange($limit = 20)
    {
        if (!$this->startDate || !$this->endDate) {
            return array();
        }
        
        $sql = "SELECT lastpage as page, COUNT(*) as count FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastseen >= ? AND lastseen <= ? AND lastpage IS NOT NULL 
                GROUP BY lastpage 
                ORDER BY count DESC 
                LIMIT ?";
        
        $pages = $this->db->GetArray($sql, array($this->startDate, $this->endDate, intval($limit)));
        
        if (!$pages) {
            return array();
        }
        
        return $pages;
    }
    
    /**
     * Get top countries for date range
     */
    public function getTopCountriesInRange($limit = 20)
    {
        if (!$this->startDate || !$this->endDate) {
            return array();
        }
        
        $sql = "SELECT country, COUNT(*) as count FROM " . cms_db_prefix() . "module_stat_visitors 
                WHERE lastseen >= ? AND lastseen <= ? AND country IS NOT NULL 
                GROUP BY country 
                ORDER BY count DESC 
                LIMIT ?";
        
        $countries = $this->db->GetArray($sql, array($this->startDate, $this->endDate, intval($limit)));
        
        if (!$countries) {
            return array();
        }
        
        return $countries;
    }
    
    /**
     * Compare two date ranges
     */
    public function compareDateRanges($range1Start, $range1End, $range2Start, $range2End)
    {
        // Get data for range 1
        $this->setDateRange($range1Start, $range1End);
        $range1Visitors = $this->getVisitorsInRange();
        $range1Pageviews = $this->getPageviewsInRange();
        
        // Get data for range 2
        $this->setDateRange($range2Start, $range2End);
        $range2Visitors = $this->getVisitorsInRange();
        $range2Pageviews = $this->getPageviewsInRange();
        
        // Calculate changes
        $visitorChange = $range1Visitors - $range2Visitors;
        $pageviewChange = $range1Pageviews - $range2Pageviews;
        
        $visitorChangePct = ($range2Visitors > 0) ? round(($visitorChange / $range2Visitors) * 100, 2) : 0;
        $pageviewChangePct = ($range2Pageviews > 0) ? round(($pageviewChange / $range2Pageviews) * 100, 2) : 0;
        
        return array(
            'range1' => array(
                'visitors' => $range1Visitors,
                'pageviews' => $range1Pageviews,
                'start' => $range1Start,
                'end' => $range1End
            ),
            'range2' => array(
                'visitors' => $range2Visitors,
                'pageviews' => $range2Pageviews,
                'start' => $range2Start,
                'end' => $range2End
            ),
            'comparison' => array(
                'visitor_change' => $visitorChange,
                'visitor_change_pct' => $visitorChangePct,
                'pageview_change' => $pageviewChange,
                'pageview_change_pct' => $pageviewChangePct
            )
        );
    }
    
    /**
     * Get daily breakdown for range
     */
    public function getDailyBreakdownInRange()
    {
        if (!$this->startDate || !$this->endDate) {
            return array();
        }
        
        $breakdown = array();
        $current = $this->startDate;
        
        while ($current <= $this->endDate) {
            $dayStart = strtotime('today', $current);
            $dayEnd = strtotime('tomorrow', $current) - 1;
            
            $sql = "SELECT COUNT(*) as visitors, SUM(pagecount) as pageviews FROM " . cms_db_prefix() . "module_stat_visitors 
                    WHERE lastseen >= ? AND lastseen <= ?";
            
            $stats = $this->db->GetRow($sql, array($dayStart, $dayEnd));
            
            $breakdown[] = array(
                'date' => date('Y-m-d', $current),
                'visitors' => intval($stats['visitors'] ?? 0),
                'pageviews' => intval($stats['pageviews'] ?? 0)
            );
            
            $current = strtotime('+1 day', $current);
        }
        
        return $breakdown;
    }
}
} // MAS coexistence guard
