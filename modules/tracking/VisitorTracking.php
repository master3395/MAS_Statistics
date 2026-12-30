<?php
/**
 * Visitor Tracking Module
 * Handles visitor tracking, referer data, and keyword detection
 * 
 * @package Statistics
 * @subpackage Visitor Tracking
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsVisitorTracking', false)) {
class StatisticsVisitorTracking
{
    private $parent;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
    }
    
    /**
     * Replace keywords in search strings
     */
    public function replaceKeywords($keywords)
    {
        $keywords = trim($keywords);
        $result = $keywords;
        
        if ($keywords != "") {
            $replacementStrings = $this->parent->GetPreference("keywordreplacements", "");
            if ($replacementStrings != "") {
                $replacements = explode("\n", $replacementStrings);
                foreach ($replacements as $replacement) {
                    $repl_pair = explode(":", $replacement);
                    if (count($repl_pair) >= 2) {
                        $first = trim($repl_pair[0]);
                        $last = trim($repl_pair[1]);
                        if ($first != "" && $last != "") {
                            $keywords = str_replace($first, $last, $keywords);
                        }
                    }
                }
            }
            $result = $keywords;
        }
        
        return $result;
    }
    
    /**
     * Save referer data
     */
    public function saveRefererData()
    {
        $result = true;
        
        if (!isset($_SERVER['HTTP_REFERER'])) {
            return $result;
        }
        
        $referer = $_SERVER['HTTP_REFERER'];
        $refererURL = parse_url($referer);
        
        if (!isset($refererURL['host'])) {
            return $result;
        }
        
        $ignoreReferers = $this->parent->GetPreference("ignorereferers", "");
        if ($ignoreReferers != "") {
            $ignoreArray = explode("\n", $ignoreReferers);
            foreach ($ignoreArray as $ignore) {
                $ignore = trim($ignore);
                if ($ignore != "" && fnmatch($ignore, $refererURL['host'])) {
                    return $result;
                }
            }
        }
        
        $currentDomain = $_SERVER['HTTP_HOST'];
        if (strpos($refererURL['host'], $currentDomain) !== false) {
            return $result;
        }
        
        $this->parent->IncrementValue("count_referer", $refererURL['host']);
        
        // Process search keywords
        include_once(dirname(__DIR__) . '/../searchsniffer.php');
        $searchsniffer = new searchsniffer();
        $searchsniffer->Parse($referer);
        $keywords = $searchsniffer->GetKeywords();
        
        if ($keywords != "") {
            $keywords = $this->replaceKeywords($keywords);
            
            if ($this->parent->GetPreference("singlekeywords", "0") == "1") {
                $keywordArray = preg_split('/[\s,]+/', $keywords);
                foreach ($keywordArray as $keyword) {
                    $keyword = trim($keyword);
                    if ($keyword != "") {
                        $this->parent->IncrementValue("count_searchkeywords", $keyword);
                    }
                }
            } else {
                $this->parent->IncrementValue("count_searchkeywords", $keywords);
            }
        }
        
        return $result;
    }
}
} // MAS coexistence guard
