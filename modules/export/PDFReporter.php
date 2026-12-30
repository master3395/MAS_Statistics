<?php
/**
 * PDF Report Generation Module
 * Generate professional PDF reports of statistics
 * 
 * @package Statistics
 * @subpackage Export
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsPDFReporter', false)) {
class StatisticsPDFReporter
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Generate HTML for PDF conversion
     */
    public function generateReportHTML($data = array())
    {
        $totalHits = $this->parent->GetValue('count_total', '', 0); // Total unique hits/visits
        $totalPageviews = $this->parent->GetValue('count_total_pageviews', '', 0);
        
        // Count total visitors from module_stat_visitors table (unique visitors)
        $visitorCountSql = "SELECT COUNT(*) as total FROM " . cms_db_prefix() . "module_stat_visitors";
        $visitorResult = $this->db->GetRow($visitorCountSql);
        $totalVisitors = $visitorResult ? (int)$visitorResult['total'] : 0;
        
        // Get bounces from module_stat_data (stored via IncreaseValue when visitor with 1 page is cleaned)
        $totalBounces = $this->parent->GetValue('count_bounces', '', 0);
        $todayHits = $this->parent->GetValue('count_day', date('Ymd', time()), 0);
        $thisWeekHits = $this->parent->GetValue('count_week', date('YW', time()), 0);
        $thisMonthHits = $this->parent->GetValue('count_month', date('Ym', time()), 0);
        $thisYearHits = $this->parent->GetValue('count_year', date('Y', time()), 0);
        
        // Bounce rate = (Bounces / Total Hits) * 100
        // This represents the percentage of visits that were single-page visits
        $bounceRate = $totalHits > 0 ? round(($totalBounces / $totalHits) * 100, 2) : 0;
        
        // Average pages per visit = Total Pageviews / Total Hits
        $avgPagesPerVisit = $totalHits > 0 ? round($totalPageviews / $totalHits, 2) : 0;
        
        $html = '<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Statistics Report - ' . htmlspecialchars($_SERVER['HTTP_HOST']) . '</title>
    <style>
        @media print {
            body { margin: 0; padding: 20px; }
            .page-break { page-break-after: always; }
            .no-print { display: none; }
        }
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: "Segoe UI", Arial, sans-serif;
            color: #2c3e50;
            line-height: 1.6;
            background: #fff;
            padding: 20px;
        }
        .report-header {
            border-bottom: 4px solid #3498db;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .report-header h1 {
            color: #2c3e50;
            font-size: 32px;
            margin-bottom: 10px;
            font-weight: 600;
        }
        .report-header .subtitle {
            color: #7f8c8d;
            font-size: 14px;
            margin-bottom: 5px;
        }
        .report-header .date {
            color: #95a5a6;
            font-size: 13px;
        }
        .summary-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin: 30px 0;
        }
        .summary-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 25px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
        .summary-card.primary {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
        }
        .summary-card.success {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
        }
        .summary-card.warning {
            background: linear-gradient(135deg, #f39c12 0%, #e67e22 100%);
        }
        .summary-card.danger {
            background: linear-gradient(135deg, #e74c3c 0%, #c0392b 100%);
        }
        .summary-card .metric-value {
            font-size: 36px;
            font-weight: bold;
            margin-bottom: 8px;
        }
        .summary-card .metric-label {
            font-size: 14px;
            opacity: 0.9;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .summary-card .metric-subtitle {
            font-size: 12px;
            opacity: 0.8;
            margin-top: 5px;
        }
        h2 {
            color: #2c3e50;
            font-size: 24px;
            margin: 40px 0 20px 0;
            padding-bottom: 10px;
            border-bottom: 2px solid #ecf0f1;
        }
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 20px;
            margin: 20px 0;
        }
        .stat-box {
            background: #f8f9fa;
            padding: 15px;
            border-left: 4px solid #3498db;
            border-radius: 4px;
        }
        .stat-box .label {
            color: #7f8c8d;
            font-size: 13px;
            text-transform: uppercase;
            margin-bottom: 5px;
        }
        .stat-box .value {
            color: #2c3e50;
            font-size: 20px;
            font-weight: 600;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
            background: white;
            box-shadow: 0 2px 4px rgba(0,0,0,0.05);
        }
        th {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
            padding: 15px;
            text-align: left;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 0.5px;
        }
        td {
            padding: 12px 15px;
            border-bottom: 1px solid #ecf0f1;
        }
        tr:hover {
            background-color: #f8f9fa;
        }
        tr:last-child td {
            border-bottom: none;
        }
        .rank {
            font-weight: bold;
            color: #3498db;
            width: 40px;
        }
        .percentage {
            color: #27ae60;
            font-weight: 600;
            font-size: 13px;
        }
        .two-column {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 30px;
            margin: 30px 0;
        }
        .footer {
            margin-top: 60px;
            padding-top: 20px;
            border-top: 2px solid #ecf0f1;
            text-align: center;
            color: #95a5a6;
            font-size: 12px;
        }
        .footer p {
            margin: 5px 0;
        }
        @media (max-width: 768px) {
            .summary-grid {
                grid-template-columns: 1fr;
            }
            .stats-grid, .two-column {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>';
        
        // Header
        $html .= '<div class="report-header">';
        $html .= '<h1>Website Statistics Report</h1>';
        $html .= '<div class="subtitle">' . htmlspecialchars($_SERVER['HTTP_HOST']) . '</div>';
        $html .= '<div class="date">Generated: ' . date('F j, Y \a\t H:i') . '</div>';
        $html .= '</div>';
        
        // Main Summary Cards
        $html .= '<div class="summary-grid">';
        $html .= '<div class="summary-card primary">';
        $html .= '<div class="metric-value">' . number_format($totalHits) . '</div>';
        $html .= '<div class="metric-label">Total Visits</div>';
        $html .= '</div>';
        
        $html .= '<div class="summary-card" style="background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);">';
        $html .= '<div class="metric-value">' . number_format($totalPageviews) . '</div>';
        $html .= '<div class="metric-label">Total Pageviews</div>';
        $html .= '</div>';
        
        $html .= '<div class="summary-card success">';
        $html .= '<div class="metric-value">' . number_format($totalVisitors) . '</div>';
        $html .= '<div class="metric-label">Unique Visitors</div>';
        if ($totalVisitors > 0 && $totalHits > 0) {
            $visitsPerVisitor = round($totalHits / $totalVisitors, 2);
            $html .= '<div class="metric-subtitle">' . number_format($visitsPerVisitor, 2) . ' visits/visitor</div>';
        }
        $html .= '</div>';
        
        $html .= '<div class="summary-card warning">';
        $html .= '<div class="metric-value">' . number_format($totalBounces) . '</div>';
        $html .= '<div class="metric-label">Bounces</div>';
        $html .= '<div class="metric-subtitle">' . $bounceRate . '% bounce rate</div>';
        $html .= '</div>';
        
        $html .= '<div class="summary-card danger">';
        $html .= '<div class="metric-value">' . number_format($todayHits) . '</div>';
        $html .= '<div class="metric-label">Visits Today</div>';
        if ($totalHits > 0) {
            $html .= '<div class="metric-subtitle">' . number_format($avgPagesPerVisit, 2) . ' pages/visit avg</div>';
        }
        $html .= '</div>';
        $html .= '</div>';
        
        // Time Period Statistics
        $html .= '<h2>Time Period Overview</h2>';
        $html .= '<div class="stats-grid">';
        $html .= '<div class="stat-box">';
        $html .= '<div class="label">This Week</div>';
        $html .= '<div class="value">' . number_format($thisWeekHits) . '</div>';
        $html .= '</div>';
        $html .= '<div class="stat-box">';
        $html .= '<div class="label">This Month</div>';
        $html .= '<div class="value">' . number_format($thisMonthHits) . '</div>';
        $html .= '</div>';
        $html .= '<div class="stat-box">';
        $html .= '<div class="label">This Year</div>';
        $html .= '<div class="value">' . number_format($thisYearHits) . '</div>';
        $html .= '</div>';
        $html .= '<div class="stat-box">';
        $html .= '<div class="label">Bounce Rate</div>';
        $html .= '<div class="value">' . $bounceRate . '%</div>';
        $html .= '</div>';
        $html .= '</div>';
        
        // Two Column Layout for Countries and Pages
        $html .= '<div class="two-column">';
        
        // Top Countries
        if (!empty($data['countries'])) {
            $html .= '<div>';
            $html .= '<h2>Top 10 Countries</h2>';
            $html .= '<table>';
            $html .= '<tr><th style="width: 40px;">#</th><th>Country</th><th style="text-align: right;">Visits</th><th style="text-align: right;">%</th></tr>';
            $rank = 1;
            $totalCountryVisits = array_sum(array_column($data['countries'], 'count'));
            foreach ($data['countries'] as $country) {
                $countryName = $this->parent->GetCountryName($country['value'], false);
                $percentage = $totalCountryVisits > 0 ? round(($country['count'] / $totalCountryVisits) * 100, 1) : 0;
                $html .= '<tr>';
                $html .= '<td class="rank">' . $rank . '</td>';
                $html .= '<td>' . htmlspecialchars($countryName) . '</td>';
                $html .= '<td style="text-align: right;">' . number_format($country['count']) . '</td>';
                $html .= '<td style="text-align: right;" class="percentage">' . $percentage . '%</td>';
                $html .= '</tr>';
                $rank++;
            }
            $html .= '</table>';
            $html .= '</div>';
        }
        
        // Top Pages
        if (!empty($data['pages'])) {
            $html .= '<div>';
            $html .= '<h2>Top 10 Pages</h2>';
            $html .= '<table>';
            $html .= '<tr><th style="width: 40px;">#</th><th>Page</th><th style="text-align: right;">Views</th><th style="text-align: right;">%</th></tr>';
            $rank = 1;
            $totalPageVisits = array_sum(array_column($data['pages'], 'count'));
            foreach ($data['pages'] as $page) {
                $pageDisplay = strlen($page['value']) > 50 ? substr($page['value'], 0, 50) . '...' : $page['value'];
                $percentage = $totalPageVisits > 0 ? round(($page['count'] / $totalPageVisits) * 100, 1) : 0;
                $html .= '<tr>';
                $html .= '<td class="rank">' . $rank . '</td>';
                $html .= '<td title="' . htmlspecialchars($page['value']) . '">' . htmlspecialchars($pageDisplay) . '</td>';
                $html .= '<td style="text-align: right;">' . number_format($page['count']) . '</td>';
                $html .= '<td style="text-align: right;" class="percentage">' . $percentage . '%</td>';
                $html .= '</tr>';
                $rank++;
            }
            $html .= '</table>';
            $html .= '</div>';
        }
        
        $html .= '</div>'; // End two-column
        
        // Two Column Layout for Browsers and OS
        $html .= '<div class="two-column">';
        
        // Top Browsers
        if (!empty($data['browsers'])) {
            $html .= '<div>';
            $html .= '<h2>Top 10 Browsers</h2>';
            $html .= '<table>';
            $html .= '<tr><th style="width: 40px;">#</th><th>Browser</th><th style="text-align: right;">Visits</th><th style="text-align: right;">%</th></tr>';
            $rank = 1;
            $totalBrowserVisits = array_sum(array_column($data['browsers'], 'count'));
            foreach ($data['browsers'] as $browser) {
                $percentage = $totalBrowserVisits > 0 ? round(($browser['count'] / $totalBrowserVisits) * 100, 1) : 0;
                $html .= '<tr>';
                $html .= '<td class="rank">' . $rank . '</td>';
                $html .= '<td>' . htmlspecialchars($browser['value']) . '</td>';
                $html .= '<td style="text-align: right;">' . number_format($browser['count']) . '</td>';
                $html .= '<td style="text-align: right;" class="percentage">' . $percentage . '%</td>';
                $html .= '</tr>';
                $rank++;
            }
            $html .= '</table>';
            $html .= '</div>';
        }
        
        // Top Operating Systems
        if (!empty($data['os'])) {
            $html .= '<div>';
            $html .= '<h2>Top 10 Operating Systems</h2>';
            $html .= '<table>';
            $html .= '<tr><th style="width: 40px;">#</th><th>Operating System</th><th style="text-align: right;">Visits</th><th style="text-align: right;">%</th></tr>';
            $rank = 1;
            $totalOSVisits = array_sum(array_column($data['os'], 'count'));
            foreach ($data['os'] as $os) {
                $percentage = $totalOSVisits > 0 ? round(($os['count'] / $totalOSVisits) * 100, 1) : 0;
                $html .= '<tr>';
                $html .= '<td class="rank">' . $rank . '</td>';
                $html .= '<td>' . htmlspecialchars($os['value']) . '</td>';
                $html .= '<td style="text-align: right;">' . number_format($os['count']) . '</td>';
                $html .= '<td style="text-align: right;" class="percentage">' . $percentage . '%</td>';
                $html .= '</tr>';
                $rank++;
            }
            $html .= '</table>';
            $html .= '</div>';
        }
        
        $html .= '</div>'; // End two-column
        
        // Top Referrers (if available)
        if (!empty($data['referrers'])) {
            $html .= '<h2>Top 10 Referrers</h2>';
            $html .= '<table>';
            $html .= '<tr><th style="width: 40px;">#</th><th>Referrer</th><th style="text-align: right;">Visits</th><th style="text-align: right;">%</th></tr>';
            $rank = 1;
            $totalReferrerVisits = array_sum(array_column($data['referrers'], 'count'));
            foreach ($data['referrers'] as $referrer) {
                $referrerDisplay = strlen($referrer['value']) > 60 ? substr($referrer['value'], 0, 60) . '...' : $referrer['value'];
                $percentage = $totalReferrerVisits > 0 ? round(($referrer['count'] / $totalReferrerVisits) * 100, 1) : 0;
                $html .= '<tr>';
                $html .= '<td class="rank">' . $rank . '</td>';
                $html .= '<td title="' . htmlspecialchars($referrer['value']) . '">' . htmlspecialchars($referrerDisplay) . '</td>';
                $html .= '<td style="text-align: right;">' . number_format($referrer['count']) . '</td>';
                $html .= '<td style="text-align: right;" class="percentage">' . $percentage . '%</td>';
                $html .= '</tr>';
                $rank++;
            }
            $html .= '</table>';
        }
        
        // Footer
        $html .= '<div class="footer">';
        $html .= '<p><strong>Statistics Report</strong> - ' . htmlspecialchars($_SERVER['HTTP_HOST']) . '</p>';
        $html .= '<p>Powered by CMS Made Simple Statistics Module v' . $this->parent->GetVersion() . '</p>';
        $html .= '<p>Report generated on ' . date('F j, Y \a\t H:i:s') . '</p>';
        $html .= '</div>';
        
        $html .= '</body></html>';
        
        return $html;
    }
    
    /**
     * Export report as PDF (requires external library or browser print)
     */
    private function topRows($name, $limit = 10)
    {
        $sql = "SELECT seckey as value, value as count FROM " . cms_db_prefix() . "module_stat_data
                WHERE name=? ORDER BY value DESC LIMIT " . intval($limit);
        $rows = $this->db->GetArray($sql, array($name));
        return is_array($rows) ? $rows : array();
    }

    public function exportToPDF()
    {
        $data = array();
        $data['countries'] = $this->topRows('count_country');
        $data['pages'] = $this->topRows('count_access_page');
        $data['browsers'] = $this->topRows('count_browser');
        $data['os'] = $this->topRows('count_os');
        $data['referrers'] = $this->topRows('count_referer');
        $html = $this->generateReportHTML($data);
        
        // Output as HTML for browser print-to-PDF
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
        echo '<script>setTimeout(function(){ window.print(); }, 500);</script>';
        exit;
    }
    
    /**
     * Get printable HTML report (for print-to-PDF)
     */
    public function getPrintableReport()
    {
        $data = array();
        $data['countries'] = $this->topRows('count_country');
        $data['pages'] = $this->topRows('count_access_page');
        $data['browsers'] = $this->topRows('count_browser');
        $data['os'] = $this->topRows('count_os');
        $data['referrers'] = $this->topRows('count_referer');
        return $this->generateReportHTML($data);
    }
}
} // MAS coexistence guard
