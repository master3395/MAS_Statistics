<?php
/**
 * Statistics Data Exporter
 * Exports all statistics data for backup/migration
 */

if (!defined('CMS_VERSION')) {
    exit;
}

if (!class_exists('StatisticsDataExporter', false)) {
class StatisticsDataExporter {
    private $mod;
    private $db;
    
    public function __construct($module) {
        $this->mod = $module;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Export all statistics data to JSON
     */
    public function exportAll($includeCache = false) {
        $data = array(
            'version' => $this->mod->GetVersion(),
            'export_date' => date('Y-m-d H:i:s'),
            'cmsms_version' => CMS_VERSION,
            'stat_data' => $this->exportStatData(),
            'visitors' => $this->exportVisitors(),
            'visitortrack' => $this->exportVisitorTrack(),
            'keyword_pages' => $this->exportKeywordPages()
        );
        
        if ($includeCache) {
            $data['dnscache'] = $this->exportDNSCache();
            $data['logstrings'] = $this->exportLogStrings();
        }
        
        return $data;
    }
    
    /**
     * Export statistics data
     */
    private function exportStatData() {
        $query = "SELECT * FROM " . cms_db_prefix() . "module_stat_data ORDER BY name, seckey";
        $result = $this->db->Execute($query);
        $data = array();
        
        if ($result && $result->RecordCount() > 0) {
            while (!$result->EOF) {
                $data[] = array(
                    'name' => $result->fields['name'],
                    'seckey' => $result->fields['seckey'],
                    'value' => (int)$result->fields['value'],
                    'updated' => (int)$result->fields['updated']
                );
                $result->MoveNext();
            }
        }
        
        return $data;
    }
    
    /**
     * Export visitors
     */
    private function exportVisitors() {
        $query = "SELECT * FROM " . cms_db_prefix() . "module_stat_visitors ORDER BY id";
        $result = $this->db->Execute($query);
        $data = array();
        
        if ($result && $result->RecordCount() > 0) {
            while (!$result->EOF) {
                $row = array(
                    'id' => (int)$result->fields['id'], // Include ID for mapping during import
                    'sessionid' => $result->fields['sessionid'],
                    'remoteaddr' => $result->fields['remoteaddr'],
                    'remotehost' => $result->fields['remotehost'],
                    'country' => $result->fields['country'],
                    'city' => $result->fields['city'],
                    'region' => $result->fields['region'],
                    'timezone' => $result->fields['timezone'],
                    'latitude' => $result->fields['latitude'],
                    'longitude' => $result->fields['longitude'],
                    'lastseen' => (int)$result->fields['lastseen'],
                    'lastpage' => (int)$result->fields['lastpage'],
                    'pagecount' => (int)$result->fields['pagecount'],
                    'referer' => $result->fields['referer'],
                    'is_mobile' => isset($result->fields['is_mobile']) ? (int)$result->fields['is_mobile'] : 0
                );
                $data[] = $row;
                $result->MoveNext();
            }
        }
        
        return $data;
    }
    
    /**
     * Export visitor tracking
     */
    private function exportVisitorTrack() {
        $query = "SELECT * FROM " . cms_db_prefix() . "module_stat_visitortrack ORDER BY visitorid, accesstime";
        $result = $this->db->Execute($query);
        $data = array();
        
        if ($result && $result->RecordCount() > 0) {
            while (!$result->EOF) {
                $data[] = array(
                    'visitorid' => (int)$result->fields['visitorid'],
                    'accesstime' => (int)$result->fields['accesstime'],
                    'pageid' => (int)$result->fields['pageid']
                );
                $result->MoveNext();
            }
        }
        
        return $data;
    }
    
    /**
     * Export keyword pages
     */
    private function exportKeywordPages() {
        $query = "SELECT * FROM " . cms_db_prefix() . "module_stat_keyword_pages ORDER BY keyword, pageid";
        $result = $this->db->Execute($query);
        $data = array();
        
        if ($result && $result->RecordCount() > 0) {
            while (!$result->EOF) {
                $data[] = array(
                    'keyword' => $result->fields['keyword'],
                    'pageid' => (int)$result->fields['pageid'],
                    'hits' => (int)$result->fields['hits']
                );
                $result->MoveNext();
            }
        }
        
        return $data;
    }
    
    /**
     * Export DNS cache (optional)
     */
    private function exportDNSCache() {
        $query = "SELECT * FROM " . cms_db_prefix() . "module_stat_dnscache";
        $result = $this->db->Execute($query);
        $data = array();
        
        if ($result && $result->RecordCount() > 0) {
            while (!$result->EOF) {
                $data[] = array(
                    'ip' => $result->fields['ip'],
                    'host' => $result->fields['host'],
                    'updated' => (int)$result->fields['updated']
                );
                $result->MoveNext();
            }
        }
        
        return $data;
    }
    
    /**
     * Export log strings (optional)
     */
    private function exportLogStrings() {
        $query = "SELECT * FROM " . cms_db_prefix() . "module_stat_logstrings ORDER BY time DESC";
        $result = $this->db->Execute($query);
        $data = array();
        
        if ($result && $result->RecordCount() > 0) {
            while (!$result->EOF) {
                $data[] = array(
                    'time' => (int)$result->fields['time'],
                    'info' => $result->fields['info']
                );
                $result->MoveNext();
            }
        }
        
        return $data;
    }
    
    /**
     * Generate download file
     */
    public function downloadExport($includeCache = false) {
        $data = $this->exportAll($includeCache);
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        
        $filename = 'statistics_export_' . date('Y-m-d_His') . '.json';
        
        header('Content-Type: application/json');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Content-Length: ' . strlen($json));
        header('Cache-Control: must-revalidate');
        header('Pragma: public');
        
        echo $json;
        exit;
    }
}

} // MAS coexistence guard
