<?php
/**
 * Database Operations Module
 * Handles all database operations for Statistics module
 * 
 * @package Statistics
 * @subpackage Database
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsDataOperations', false)) {
class StatisticsDataOperations
{
    private $parent;
    private $db;
    
    public function __construct($parentModule)
    {
        $this->parent = $parentModule;
        $this->db = cmsms()->GetDb();
    }
    
    /**
     * Reset statistics data
     */
    public function resetData($key = "")
    {
        if ($key == "") {
            $sql = "DELETE FROM " . cms_db_prefix() . "module_stat_data";
        } else {
            $sql = "DELETE FROM " . cms_db_prefix() . "module_stat_data WHERE name=?";
        }
        
        if ($key == "") {
            $this->db->Execute($sql);
        } else {
            $this->db->Execute($sql, array($key));
        }
    }
    
    /**
     * Reset visitors data
     */
    public function resetVisitors()
    {
        $sql = "DELETE FROM " . cms_db_prefix() . "module_stat_visitors";
        $this->db->Execute($sql);
    }
    
    /**
     * Reset debug log
     */
    public function resetDebugLog()
    {
        $sql = "DELETE FROM " . cms_db_prefix() . "module_stat_logstrings";
        $this->db->Execute($sql);
    }
    
    /**
     * Get value from database
     */
    public function getValue($key)
    {
        $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data WHERE name=? AND seckey=''";
        $result = $this->db->GetOne($sql, array($key));
        
        if (!$result) {
            $result = 0;
        }
        
        return $result;
    }
    
    /**
     * Set value in database
     */
    public function setValue($key, $value)
    {
        $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data WHERE name=? AND seckey=''";
        $result = $this->db->GetOne($sql, array($key));
        
        if ($result === false) {
            $sql = "INSERT INTO " . cms_db_prefix() . "module_stat_data (name, seckey, value, updated) VALUES (?, '', ?, ?)";
            $this->db->Execute($sql, array($key, $value, time()));
        } else {
            $sql = "UPDATE " . cms_db_prefix() . "module_stat_data SET value=?, updated=? WHERE name=? AND seckey=''";
            $this->db->Execute($sql, array($value, time(), $key));
        }
    }
    
    /**
     * Increment value in database
     */
    public function incrementValue($key, $seckey = "")
    {
        if ($seckey == "") {
            $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data WHERE name=? AND seckey=''";
            $result = $this->db->GetOne($sql, array($key));
            
            if ($result === false) {
                $this->setValue($key, 1);
            } else {
                $sql = "UPDATE " . cms_db_prefix() . "module_stat_data SET value=value+1, updated=? WHERE name=? AND seckey=''";
                $this->db->Execute($sql, array(time(), $key));
            }
        } else {
            $sql = "SELECT value FROM " . cms_db_prefix() . "module_stat_data WHERE name=? AND seckey=?";
            $result = $this->db->GetOne($sql, array($key, $seckey));
            
            if ($result === false) {
                $sql = "INSERT INTO " . cms_db_prefix() . "module_stat_data (name, seckey, value, updated) VALUES (?,?,1,?)";
                $this->db->Execute($sql, array($key, $seckey, time()));
            } else {
                $sql = "UPDATE " . cms_db_prefix() . "module_stat_data SET value=value+1, updated=? WHERE name=? AND seckey=?";
                $this->db->Execute($sql, array(time(), $key, $seckey));
            }
        }
    }
    
    /**
     * Get maximum secondary key value
     */
    public function getMaxSeckey($key, $default = "")
    {
        $sql = "SELECT seckey FROM " . cms_db_prefix() . "module_stat_data WHERE name=? ORDER BY value DESC LIMIT 1";
        $result = $this->db->GetOne($sql, array($key));
        
        if ($result === false) {
            $result = $default;
        }
        
        return $result;
    }
    
    /**
     * Get all secondary keys for a given key
     */
    public function getSeckeys($key, $limit = 0)
    {
        $sql = "SELECT seckey as value, value as count FROM " . cms_db_prefix() . "module_stat_data WHERE name=? ORDER BY value DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT " . intval($limit);
        }
        
        $result = $this->db->GetArray($sql, array($key));
        
        if (!$result) {
            $result = array();
        }
        
        return $result;
    }
}
} // MAS coexistence guard
