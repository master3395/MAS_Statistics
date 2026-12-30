<?php
/**
 * Tabbed Module Manager Help/About for MAS_Statistics.
 * Uses bundled MAS admin UI helpers when present; CMSMS core fallback otherwise.
 * Kept under 500 lines. PHP 7.4-8.6 compatible.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

class MAS_Statistics_Docs
{
    /**
     * @return array<int,array<string,string>>
     */
    public static function helpTabs()
    {
        return array(
            array('id' => 'general', 'lang' => 'help_general'),
            array('id' => 'configuration', 'lang' => 'help_configuration'),
            array('id' => 'geoip', 'lang' => 'help_geoip'),
            array('id' => 'analytics', 'lang' => 'help_analytics'),
            array('id' => 'troubleshooting', 'lang' => 'help_troubleshooting'),
        );
    }

    /**
     * @param CMSModule $mod
     * @return array<string,string>
     */
    public static function extraAssign($mod)
    {
        $php = defined('PHP_VERSION') ? (string) PHP_VERSION : '';
        $cmsmsExt = '0';
        if (class_exists('cms_utils', false) && method_exists('cms_utils', 'module_available')) {
            try {
                $cmsmsExt = cms_utils::module_available('CMSMSExt') ? '1' : '0';
            } catch (Exception $e) {
                $cmsmsExt = '0';
            }
        }
        return array(
            'mas_stat_php_live' => $php,
            'mas_stat_php_range' => '7.4 through 8.6',
            'mas_stat_have_cmsms_ext' => $cmsmsExt,
        );
    }

    /**
     * @return bool
     */
    public static function loadSharedUi()
    {
        $loader = MAS_STATISTICS_ROOT . DIRECTORY_SEPARATOR . 'lib' . DIRECTORY_SEPARATOR . 'mas_common_loader.php';
        if (!is_readable($loader)) {
            return false;
        }
        try {
            require_once $loader;
            if (!function_exists('mas_require_mas_admin_ui')) {
                return false;
            }
            mas_require_mas_admin_ui();
            return class_exists('Mas_Admin_Ui', false);
        } catch (Exception $e) {
            error_log('[MAS_Statistics] Shared Help/About helpers unavailable');
            return false;
        }
    }

    /**
     * @param CMSModule $mod
     * @return string
     */
    public static function fetchHelp($mod)
    {
        if (self::loadSharedUi()) {
            try {
                $html = Mas_Admin_Ui::fetchTabbedHelp($mod, self::helpTabs(), self::extraAssign($mod));
                if (is_string($html) && trim($html) !== '') {
                    return $html;
                }
            } catch (Exception $e) {
                error_log('[MAS_Statistics] Tabbed Help render failed');
            }
        }
        return self::fallbackHelp($mod);
    }

    /**
     * @param CMSModule $mod
     * @return string
     */
    public static function fetchAbout($mod)
    {
        if (self::loadSharedUi()) {
            try {
                $html = Mas_Admin_Ui::fetchTabbedAbout($mod, null, self::extraAssign($mod));
                if (is_string($html) && trim($html) !== '') {
                    return $html;
                }
            } catch (Exception $e) {
                error_log('[MAS_Statistics] Tabbed About render failed');
            }
        }
        return self::fallbackAbout($mod);
    }

    /**
     * CMSMS core-style Help when shared helpers are missing.
     *
     * @param CMSModule $mod
     * @return string
     */
    public static function fallbackHelp($mod)
    {
        $help = '';
        if (is_object($mod) && method_exists($mod, 'Lang')) {
            $help = (string) $mod->Lang('help');
        }
        if ($help === '' || $help === 'help') {
            $help = '<p>MAS Statistics records visits. Place {MAS_Statistics} on frontend templates.</p>';
        }
        return $help;
    }

    /**
     * CMSMS core About plus PHP range when shared helpers are missing.
     *
     * @param CMSModule $mod
     * @return string
     */
    public static function fallbackAbout($mod)
    {
        $php = htmlspecialchars(defined('PHP_VERSION') ? PHP_VERSION : '', ENT_QUOTES, 'UTF-8');
        $intro = '';
        if (is_object($mod) && method_exists($mod, 'Lang')) {
            $intro = sprintf($mod->Lang('about_php_intro'), $php);
        }
        $core = '';
        if (is_object($mod) && method_exists($mod, 'GetName')) {
            $core .= '<p><strong>Name:</strong> ' . htmlspecialchars($mod->GetFriendlyName(), ENT_QUOTES, 'UTF-8') . '</p>';
            $core .= '<p><strong>Version:</strong> ' . htmlspecialchars((string) $mod->GetVersion(), ENT_QUOTES, 'UTF-8') . '</p>';
            $core .= '<p><strong>Author:</strong> ' . htmlspecialchars((string) $mod->GetAuthor(), ENT_QUOTES, 'UTF-8') . '</p>';
            if (method_exists($mod, 'Lang')) {
                $core .= '<p>' . htmlspecialchars((string) $mod->Lang('moddescription'), ENT_QUOTES, 'UTF-8') . '</p>';
                $core .= '<p><strong>License:</strong> ' . htmlspecialchars((string) $mod->Lang('about_license_value'), ENT_QUOTES, 'UTF-8') . '</p>';
            }
        }
        return $intro . $core;
    }
}
