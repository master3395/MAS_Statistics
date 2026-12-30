<?php
/**
 * Search Keywords Enhancement Module
 * Advanced keyword tracking, trends, and visualization
 * 
 * @package Statistics
 * @subpackage Analytics
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsSearchKeywords', false)) {
class StatisticsSearchKeywords
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Get top search keywords
     */
    public function getTopKeywords($limit = 50)
    {
        $sql = "SELECT seckey as keyword, value as searches FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_search_keywords' ORDER BY searches DESC LIMIT ?";
        
        $keywords = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$keywords) {
            return array();
        }
        
        return $keywords;
    }
    
    /**
     * Get keyword trends over time
     */
    public function getKeywordTrends($keyword, $days = 30)
    {
        $trends = array();
        
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            
            $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data 
                    WHERE name=? AND seckey=?";
            
            $count = $this->db->GetOne($sql, array("count_keyword_day_{$date}", $keyword));
            
            $trends[] = array(
                'date' => $date,
                'searches' => intval($count ?? 0)
            );
        }
        
        return $trends;
    }
    
    /**
     * Get trending keywords (keywords gaining popularity)
     */
    public function getTrendingKeywords($limit = 20)
    {
        $trending = array();
        $keywords = $this->getTopKeywords(100);
        
        foreach ($keywords as $keyword) {
            // Get searches from last 7 days
            $last7Days = $this->getKeywordSearchCount($keyword['keyword'], 7);
            
            // Get searches from previous 7 days (8-14 days ago)
            $previous7Days = $this->getKeywordSearchCount($keyword['keyword'], 7, 7);
            
            if ($previous7Days > 0) {
                $growth = (($last7Days - $previous7Days) / $previous7Days) * 100;
            } else {
                $growth = $last7Days > 0 ? 100 : 0;
            }
            
            if ($growth > 0) {
                $trending[] = array(
                    'keyword' => $keyword['keyword'],
                    'current_searches' => $last7Days,
                    'previous_searches' => $previous7Days,
                    'growth_pct' => round($growth, 2)
                );
            }
        }
        
        // Sort by growth percentage
        usort($trending, function($a, $b) {
            return $b['growth_pct'] <=> $a['growth_pct'];
        });
        
        return array_slice($trending, 0, $limit);
    }
    
    /**
     * Get keyword search count for a period
     */
    private function getKeywordSearchCount($keyword, $days = 7, $offset = 0)
    {
        $count = 0;
        
        for ($i = $offset; $i < $offset + $days; $i++) {
            $date = date('Y-m-d', strtotime("-{$i} days"));
            
            $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data 
                    WHERE name=? AND seckey=?";
            
            $dayCount = $this->db->GetOne($sql, array("count_keyword_day_{$date}", $keyword));
            $count += intval($dayCount ?? 0);
        }
        
        return $count;
    }
    
    /**
     * Get keyword cloud data (for visualization)
     */
    public function getKeywordCloudData($limit = 100)
    {
        $keywords = $this->getTopKeywords($limit);
        $cloudData = array();
        
        if (empty($keywords)) {
            return array();
        }
        
        $maxCount = $keywords[0]['searches'];
        $minCount = end($keywords)['searches'];
        
        foreach ($keywords as $keyword) {
            // Normalize size between 1-10
            if ($maxCount > $minCount) {
                $size = 1 + (($keyword['searches'] - $minCount) / ($maxCount - $minCount)) * 9;
            } else {
                $size = 5;
            }
            
            $cloudData[] = array(
                'text' => $keyword['keyword'],
                'size' => round($size, 2),
                'count' => $keyword['searches']
            );
        }
        
        return $cloudData;
    }
    
    /**
     * Get keyword to landing page correlation
     */
    public function getKeywordLandingPages($limit = 20)
    {
        $sql = "SELECT keyword, page, COUNT(*) as count FROM " . cms_db_prefix() . "module_stat_keyword_pages 
                GROUP BY keyword, page 
                ORDER BY count DESC 
                LIMIT ?";
        
        $correlations = $this->db->GetArray($sql, array(intval($limit)));
        
        if (!$correlations) {
            return array();
        }
        
        return $correlations;
    }
    
    /**
     * Get organic vs paid keyword breakdown
     */
    public function getOrganicVsPaid()
    {
        $organic = $this->parent->GetValue('count_organic_keywords');
        $paid = $this->parent->GetValue('count_paid_keywords');
        $total = $organic + $paid;
        
        return array(
            'organic' => intval($organic),
            'paid' => intval($paid),
            'total' => $total,
            'organic_pct' => ($total > 0) ? round(($organic / $total) * 100, 2) : 0,
            'paid_pct' => ($total > 0) ? round(($paid / $total) * 100, 2) : 0
        );
    }
    
    /**
     * Track keyword search with date
     */
    public function trackKeywordSearch($keyword, $isPaid = false)
    {
        if ($keyword && $keyword != '') {
            // Track overall
            $this->parent->IncrementValue('count_searchkeywords', $keyword);
            
            // Track by date
            $today = date('Y-m-d');
            $this->parent->IncrementValue("count_keyword_day_{$today}", $keyword);
            
            // Track organic vs paid
            if ($isPaid) {
                $this->parent->IncrementValue('count_paid_keywords');
            } else {
                $this->parent->IncrementValue('count_organic_keywords');
            }
        }
    }
    
    /**
     * Track keyword to landing page
     */
    public function trackKeywordLandingPage($keyword, $page)
    {
        if ($keyword && $keyword != '' && $page && $page != '') {
            $sql = "INSERT INTO " . cms_db_prefix() . "module_stat_keyword_pages (keyword, page, created) 
                    VALUES (?, ?, ?)";
            
            try {
                $this->db->Execute($sql, array($keyword, $page, time()));
            } catch (Exception $e) {
    error_log('[MAS] ' . $e->getMessage());
}
        }
    }
    
    /**
     * Get keyword search volume by hour
     */
    public function getKeywordSearchByHour()
    {
        $hourly = array();
        
        for ($hour = 0; $hour < 24; $hour++) {
            $hourly[$hour] = 0;
        }
        
        // Get recent keyword searches
        $sql = "SELECT created FROM " . cms_db_prefix() . "module_stat_keyword_pages 
                WHERE created > ?";
        
        $weekAgo = time() - (7 * 24 * 60 * 60);
        $searches = $this->db->GetArray($sql, array($weekAgo));
        
        if ($searches) {
            foreach ($searches as $search) {
                $hour = intval(date('G', $search['created']));
                $hourly[$hour]++;
            }
        }
        
        return $hourly;
    }
}
} // MAS coexistence guard
