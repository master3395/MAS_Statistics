<?php
/**
 * CSV Export Module
 * Export statistics data to CSV format
 * 
 * @package Statistics
 * @subpackage Export
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsCSVExporter', false)) {
class StatisticsCSVExporter
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Export data to CSV format
     */
    public function exportToCSV($data, $headers = array(), $filename = 'statistics.csv')
    {
        // Set headers for download
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Pragma: no-cache');
        header('Expires: 0');
        
        // Create output stream
        $output = fopen('php://output', 'w');
        
        // Add BOM for UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Write headers
        if (!empty($headers)) {
            fputcsv($output, $headers);
        }
        
        // Write data rows
        foreach ($data as $row) {
            fputcsv($output, $row);
        }
        
        fclose($output);
        exit;
    }
    
    /**
     * Export countries data
     */
    public function exportCountries()
    {
        $sql = "SELECT seckey as country_code, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_country' ORDER BY value DESC";
        
        $data = $this->db->GetArray($sql);
        if (!is_array($data)) {
            $data = array();
        }
        
        $csvData = array();
        foreach ($data as $row) {
            $csvData[] = array(
                $row['country_code'],
                $this->parent->GetCountryName($row['country_code']),
                $row['visits']
            );
        }
        
        $this->exportToCSV(
            $csvData,
            array('Country Code', 'Country Name', 'Visits'),
            'countries-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export cities data
     */
    public function exportCities()
    {
        $sql = "SELECT seckey as city, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_city' ORDER BY value DESC";
        
        $data = $this->db->GetArray($sql);
        if (!is_array($data)) {
            $data = array();
        }
        
        $csvData = array();
        foreach ($data as $row) {
            $csvData[] = array($row['city'], $row['visits']);
        }
        
        $this->exportToCSV(
            $csvData,
            array('City', 'Visits'),
            'cities-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export browsers data
     */
    public function exportBrowsers()
    {
        $sql = "SELECT seckey as browser, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_browser' ORDER BY value DESC";
        
        $data = $this->db->GetArray($sql);
        if (!is_array($data)) {
            $data = array();
        }
        
        $csvData = array();
        foreach ($data as $row) {
            $csvData[] = array($row['browser'], $row['visits']);
        }
        
        $this->exportToCSV(
            $csvData,
            array('Browser', 'Visits'),
            'browsers-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export operating systems data
     */
    public function exportOperatingSystems()
    {
        $sql = "SELECT seckey as os, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_os' ORDER BY value DESC";
        
        $data = $this->db->GetArray($sql);
        if (!is_array($data)) {
            $data = array();
        }
        
        $csvData = array();
        foreach ($data as $row) {
            $csvData[] = array($row['os'], $row['visits']);
        }
        
        $this->exportToCSV(
            $csvData,
            array('Operating System', 'Visits'),
            'operating-systems-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export referers data
     */
    public function exportReferers()
    {
        $sql = "SELECT seckey as referer, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_referer' ORDER BY value DESC";
        
        $data = $this->db->GetArray($sql);
        if (!is_array($data)) {
            $data = array();
        }
        
        $csvData = array();
        foreach ($data as $row) {
            $csvData[] = array($row['referer'], $row['visits']);
        }
        
        $this->exportToCSV(
            $csvData,
            array('Referer', 'Visits'),
            'referers-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export pages data
     */
    public function exportPages()
    {
        $sql = "SELECT seckey as page, value as visits FROM " . cms_db_prefix() . "module_stat_data 
                WHERE name='count_access_page' ORDER BY value DESC";
        
        $data = $this->db->GetArray($sql);
        if (!is_array($data)) {
            $data = array();
        }
        
        $csvData = array();
        foreach ($data as $row) {
            $csvData[] = array($row['page'], $row['visits']);
        }
        
        $this->exportToCSV(
            $csvData,
            array('Page', 'Visits'),
            'pages-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export summary statistics
     */
    public function exportSummary()
    {
        $stats = array(
            array('Total Pageviews', $this->parent->GetValue('count_total')),
            array('Total Visitors', $this->parent->GetValue('count_visitors')),
            array('Bounces', $this->parent->GetValue('count_bounces')),
            array('Most Popular Browser', $this->parent->GetMaxSeckey('count_browser')),
            array('Most Popular OS', $this->parent->GetMaxSeckey('count_os')),
            array('Most Popular Country', $this->parent->GetMaxSeckey('count_country')),
        );
        
        $this->exportToCSV(
            $stats,
            array('Metric', 'Value'),
            'summary-' . date('Y-m-d') . '.csv'
        );
    }
    
    /**
     * Export all statistics (master export)
     */
    public function exportAll()
    {
        // Create a ZIP file with all CSV exports
        $zipFile = tempnam(sys_get_temp_dir(), 'stats') . '.zip';
        $zip = new ZipArchive();
        
        if ($zip->open($zipFile, ZipArchive::CREATE) === TRUE) {
            // Add each export type
            $exports = array(
                'countries', 'cities', 'browsers', 
                'operating-systems', 'referers', 'pages', 'summary'
            );
            
            foreach ($exports as $type) {
                $csvData = $this->getExportData($type);
                if ($csvData) {
                    $zip->addFromString($type . '.csv', $csvData);
                }
            }
            
            $zip->close();
            
            // Send ZIP file
            header('Content-Type: application/zip');
            header('Content-Disposition: attachment; filename="statistics-export-' . date('Y-m-d') . '.zip"');
            header('Content-Length: ' . filesize($zipFile));
            readfile($zipFile);
            unlink($zipFile);
            exit;
        }
    }
    
    /**
     * Get export data as string (for ZIP)
     */
    private function getExportData($type)
    {
        ob_start();
        
        switch ($type) {
            case 'countries':
                $this->exportCountries();
                break;
            case 'cities':
                $this->exportCities();
                break;
            case 'browsers':
                $this->exportBrowsers();
                break;
            case 'operating-systems':
                $this->exportOperatingSystems();
                break;
            case 'referers':
                $this->exportReferers();
                break;
            case 'pages':
                $this->exportPages();
                break;
            case 'summary':
                $this->exportSummary();
                break;
        }
        
        return ob_get_clean();
    }
}
} // MAS coexistence guard
