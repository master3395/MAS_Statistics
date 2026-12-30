<?php
/**
 * Statistics Data Importer
 * Imports statistics data from JSON export file
 */

if (!defined('CMS_VERSION')) {
    exit;
}

if (!class_exists('StatisticsDataImporter', false)) {
class StatisticsDataImporter {
    private $mod;
    private $db;
    private $errors = array();
    private $warnings = array();
    private $imported = array(
        'stat_data' => 0,
        'visitors' => 0,
        'visitortrack' => 0,
        'keyword_pages' => 0,
        'dnscache' => 0,
        'logstrings' => 0
    );
    private $visitorIdMap = array(); // Maps old visitor IDs to new IDs
    
    public function __construct($module) {
        $this->mod = $module;
        $this->db = cmsms()->GetDb();
    }

    /**
     * @param array|mixed $row
     * @param string[] $keys
     */
    private function rowHasKeys($row, array $keys) {
        if (!is_array($row)) {
            return false;
        }
        foreach ($keys as $key) {
            if (!array_key_exists($key, $row)) {
                return false;
            }
        }
        return true;
    }
    
    /**
     * Import data from JSON string
     */
    public function importFromJSON($jsonData) {
        $data = json_decode($jsonData, true);
        
        if (json_last_error() !== JSON_ERROR_NONE) {
            $this->errors[] = 'Invalid JSON data: ' . json_last_error_msg();
            return false;
        }
        
        if (!isset($data['version']) || !isset($data['export_date'])) {
            $this->errors[] = 'Invalid export file format';
            return false;
        }
        
        // Validate version compatibility
        $exportVersion = $data['version'];
        $currentVersion = $this->mod->GetVersion();
        if (version_compare($exportVersion, '2.0.0', '<')) {
            $this->warnings[] = "Export file is from version {$exportVersion}, current version is {$currentVersion}. Some data may not be compatible.";
        }
        
        // Start transaction if possible
        $useTransaction = method_exists($this->db, 'StartTrans');
        if ($useTransaction) {
            $this->db->StartTrans();
        }
        
        try {
            // Import in order
            if (isset($data['stat_data'])) {
                $this->importStatData($data['stat_data']);
            }
            
            if (isset($data['visitors'])) {
                $this->importVisitors($data['visitors']);
            }
            
            if (isset($data['visitortrack'])) {
                $this->importVisitorTrack($data['visitortrack']);
            }
            
            if (isset($data['keyword_pages'])) {
                $this->importKeywordPages($data['keyword_pages']);
            }
            
            if (isset($data['dnscache'])) {
                $this->importDNSCache($data['dnscache']);
            }
            
            if (isset($data['logstrings'])) {
                $this->importLogStrings($data['logstrings']);
            }
            
            if ($useTransaction) {
                $this->db->CompleteTrans();
            }
            
            return true;
            
        } catch (Exception $e) {
            if ($useTransaction) {
                $this->db->FailTrans();
            }
            $this->errors[] = 'Import failed: ' . $e->getMessage();
            return false;
        }
    }
    
    /**
     * Import statistics data
     */
    private function importStatData($data) {
        if (empty($data)) return;
        
        $query = "INSERT INTO " . cms_db_prefix() . "module_stat_data (name, seckey, value, updated) VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE value = value + VALUES(value), updated = GREATEST(updated, VALUES(updated))";
        
        foreach ($data as $row) {
            if (!$this->rowHasKeys($row, array('name', 'seckey', 'value', 'updated'))) {
                $this->warnings[] = 'Skipped a stat_data row with missing or invalid fields';
                continue;
            }
            $params = array(
                $row['name'],
                $row['seckey'],
                $row['value'],
                $row['updated']
            );
            
            $result = $this->db->Execute($query, $params);
            if ($result) {
                $this->imported['stat_data']++;
            }
        }
    }
    
    /**
     * Import visitors
     */
    private function importVisitors($data) {
        if (empty($data)) return;
        
        // Get next sequence value
        $seqQuery = "SELECT MAX(id) as maxid FROM " . cms_db_prefix() . "module_stat_visitors";
        $seqResult = $this->db->Execute($seqQuery);
        $nextId = 1;
        if ($seqResult && !$seqResult->EOF) {
            $nextId = (int)$seqResult->fields['maxid'] + 1;
        }
        
        $query = "INSERT INTO " . cms_db_prefix() . "module_stat_visitors (id, sessionid, remoteaddr, remotehost, country, city, region, timezone, latitude, longitude, lastseen, lastpage, pagecount, referer, is_mobile) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        foreach ($data as $row) {
            if (!$this->rowHasKeys($row, array('sessionid', 'remoteaddr', 'remotehost', 'country', 'city', 'region', 'timezone', 'latitude', 'longitude', 'lastseen', 'lastpage', 'pagecount', 'referer'))) {
                $this->warnings[] = 'Skipped a visitors row with missing/incomplete fields';
                continue;
            }
            $params = array(
                $nextId,
                $row['sessionid'],
                $row['remoteaddr'],
                $row['remotehost'],
                $row['country'],
                $row['city'],
                $row['region'],
                $row['timezone'],
                $row['latitude'],
                $row['longitude'],
                $row['lastseen'],
                $row['lastpage'],
                $row['pagecount'],
                $row['referer'],
                isset($row['is_mobile']) ? $row['is_mobile'] : 0
            );
            
            $result = $this->db->Execute($query, $params);
            if ($result) {
                // Map old ID to new ID if we have it
                if (isset($row['id']) && $row['id'] !== null) {
                    $this->visitorIdMap[$row['id']] = $nextId;
                }
                $this->imported['visitors']++;
                $nextId++;
            }
        }
    }
    
    /**
     * Import visitor tracking
     */
    private function importVisitorTrack($data) {
        if (empty($data)) return;
        
        $query = "INSERT INTO " . cms_db_prefix() . "module_stat_visitortrack (visitorid, accesstime, pageid) VALUES (?, ?, ?)";
        
        foreach ($data as $row) {
            if (!$this->rowHasKeys($row, array('visitorid', 'accesstime', 'pageid'))) {
                $this->warnings[] = 'Skipped a visitortrack row with missing fields';
                continue;
            }
            $oldVisitorId = $row['visitorid'];
            // Map old visitor ID to new ID if mapping exists
            $newVisitorId = isset($this->visitorIdMap[$oldVisitorId]) ? $this->visitorIdMap[$oldVisitorId] : $oldVisitorId;
            
            $params = array(
                $newVisitorId,
                $row['accesstime'],
                $row['pageid']
            );
            
            $result = $this->db->Execute($query, $params);
            if ($result) {
                $this->imported['visitortrack']++;
            }
        }
    }
    
    /**
     * Import keyword pages
     */
    private function importKeywordPages($data) {
        if (empty($data)) return;
        
        $query = "INSERT INTO " . cms_db_prefix() . "module_stat_keyword_pages (keyword, pageid, hits) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE hits = hits + VALUES(hits)";
        
        foreach ($data as $row) {
            if (!$this->rowHasKeys($row, array('keyword', 'pageid', 'hits'))) {
                $this->warnings[] = 'Skipped a keyword_pages row with missing fields';
                continue;
            }
            $params = array(
                $row['keyword'],
                $row['pageid'],
                $row['hits']
            );
            
            $result = $this->db->Execute($query, $params);
            if ($result) {
                $this->imported['keyword_pages']++;
            }
        }
    }
    
    /**
     * Import DNS cache
     */
    private function importDNSCache($data) {
        if (empty($data)) return;
        
        $query = "INSERT INTO " . cms_db_prefix() . "module_stat_dnscache (ip, host, updated) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE host = VALUES(host), updated = VALUES(updated)";
        
        foreach ($data as $row) {
            if (!$this->rowHasKeys($row, array('ip', 'host', 'updated'))) {
                $this->warnings[] = 'Skipped a dnscache row with missing fields';
                continue;
            }
            $params = array(
                $row['ip'],
                $row['host'],
                $row['updated']
            );
            
            $result = $this->db->Execute($query, $params);
            if ($result) {
                $this->imported['dnscache']++;
            }
        }
    }
    
    /**
     * Import log strings
     */
    private function importLogStrings($data) {
        if (empty($data)) return;
        
        $query = "INSERT INTO " . cms_db_prefix() . "module_stat_logstrings (time, info) VALUES (?, ?)";
        
        foreach ($data as $row) {
            if (!$this->rowHasKeys($row, array('time', 'info'))) {
                $this->warnings[] = 'Skipped a logstrings row with missing fields';
                continue;
            }
            $params = array(
                $row['time'],
                $row['info']
            );
            
            $result = $this->db->Execute($query, $params);
            if ($result) {
                $this->imported['logstrings']++;
            }
        }
    }
    
    /**
     * Get errors
     */
    public function getErrors() {
        return $this->errors;
    }
    
    /**
     * Get warnings
     */
    public function getWarnings() {
        return $this->warnings;
    }
    
    /**
     * Get import statistics
     */
    public function getImported() {
        return $this->imported;
    }
}

} // MAS coexistence guard
