<?php
/**
 * Module Loader
 * Central loader for all Statistics sub-modules
 * 
 * @package Statistics
 * @subpackage Core
 */

// Prevent direct access
if (!defined('CMS_VERSION')) {
    exit('Direct access not allowed');
}

if (!class_exists('StatisticsModuleLoader', false)) {
class StatisticsModuleLoader
{
    private static $loaded = array();
    private static $instances = array();
    
    /**
     * Load a sub-module
     */
    public static function load($moduleName, $parentModule = null)
    {
        if (isset(self::$loaded[$moduleName])) {
            return self::$instances[$moduleName];
        }
        
        $moduleFile = dirname(__DIR__) . '/' . $moduleName;
        
        if (file_exists($moduleFile)) {
            require_once $moduleFile;
            self::$loaded[$moduleName] = true;
            
            // Create instance if parent module is provided
            if ($parentModule !== null) {
                $className = self::getClassName($moduleName);
                if (class_exists($className)) {
                    self::$instances[$moduleName] = new $className($parentModule);
                    return self::$instances[$moduleName];
                }
            }
            
            return true;
        }
        
        return false;
    }
    
    /**
     * Get class name from module path
     */
    private static function getClassName($modulePath)
    {
        $parts = explode('/', str_replace('.php', '', $modulePath));
        $className = 'Statistics' . end($parts);
        return $className;
    }
    
    /**
     * Load all core modules
     */
    public static function loadAll($parentModule)
    {
        $modules = array(
            'country/CountryDetection.php',
            'tracking/VisitorTracking.php',
            'database/DataOperations.php',
            'display/ChartDisplay.php',
        );
        
        $loaded = array();
        foreach ($modules as $module) {
            $instance = self::load($module, $parentModule);
            if ($instance) {
                $key = str_replace(array('/', '.php'), array('_', ''), $module);
                $loaded[$key] = $instance;
            }
        }
        
        return $loaded;
    }
}
} // MAS coexistence guard
