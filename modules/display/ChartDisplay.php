<?php
/**
 * Chart Display Module
 * Handles all chart and graph display functionality
 * 
 * @package Statistics
 * @subpackage Display
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsChartDisplay', false)) {
class StatisticsChartDisplay
{
    private $parent;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
    }
    
    /**
     * Get length indicator for charts
     */
    public function getLengthIndicator($units)
    {
        $maxval = 0;
        foreach ($units as $key => $value) {
            if ($value[1] > $maxval) {
                $maxval = $value[1];
            }
        }
        
        $retval = "";
        $len = strlen($maxval);
        for ($i = 0; $i < $len; $i++) {
            $retval .= "0";
        }
        
        return $retval;
    }
    
    /**
     * Get maximum result value from array
     */
    public function getMaxResultValue($values)
    {
        $max = 0;
        foreach ($values as $value) {
            if ($value[1] > $max) {
                $max = $value[1];
            }
        }
        return $max;
    }
    
    /**
     * Get total result value from array
     */
    public function getTotalResultValue($values)
    {
        $total = 0;
        foreach ($values as $value) {
            $total += $value[1];
        }
        return $total;
    }
    
    /**
     * Generate HTML for chart display
     */
    public function generateChartHTML($title, $icon, $values, $label, $total = -1, $max = -1, $dotslabel = "&nbsp;")
    {
        if ($total == -1) {
            $total = $this->getTotalResultValue($values);
        }
        if ($max == -1) {
            $max = $this->getMaxResultValue($values);
        }
        
        $html = '<div class="statistics-chart">';
        $html .= '<h3>' . htmlspecialchars($title) . '</h3>';
        
        if (!empty($values)) {
            $html .= '<table class="statistics-chart-table">';
            foreach ($values as $item) {
                $label_text = htmlspecialchars($item[0]);
                $value = intval($item[1]);
                $percentage = ($max > 0) ? round(($value / $max) * 100) : 0;
                
                $html .= '<tr>';
                $html .= '<td class="label">' . $label_text . '</td>';
                $html .= '<td class="bar">';
                $html .= '<div class="bar-container">';
                $html .= '<div class="bar-fill" style="width: ' . $percentage . '%"></div>';
                $html .= '</div>';
                $html .= '</td>';
                $html .= '<td class="value">' . $value . '</td>';
                $html .= '</tr>';
            }
            $html .= '</table>';
        } else {
            $html .= '<p>' . $this->parent->Lang('nodata') . '</p>';
        }
        
        $html .= '</div>';
        
        return $html;
    }
}
} // MAS coexistence guard
