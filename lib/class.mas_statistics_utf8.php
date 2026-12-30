<?php
/**
 * UTF-8 helper for search keywords.
 * Keeps valid UTF-8 unchanged and converts other bytes from ISO-8859-1.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

class MAS_Statistics_Utf8
{
    /**
     * @param mixed $text
     * @return string
     */
    public static function keyword($text)
    {
        $text = (string) $text;
        if ($text === '') {
            return '';
        }
        if (!function_exists('mb_check_encoding') || !function_exists('mb_convert_encoding')) {
            error_log('[MAS_Statistics] mbstring is required for keyword encoding');
            return $text;
        }
        if (mb_check_encoding($text, 'UTF-8')) {
            return $text;
        }
        $converted = mb_convert_encoding($text, 'UTF-8', 'ISO-8859-1');
        if (!is_string($converted) || $converted === '') {
            return $text;
        }
        return $converted;
    }
}
