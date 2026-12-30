<?php
/**
 * Inherit owner/group from the installed host tree after writing module files.
 *
 * @package MAS_Common
 */
if (!defined('MAS_HOST_OWNERSHIP_LOADED')) {
    define('MAS_HOST_OWNERSHIP_LOADED', true);
}

if (!function_exists('mas_inherit_host_file_ownership')) {
    /**
     * Copy owner and group from a sibling or parent path on the installed host.
     * Uses numeric fileowner()/filegroup() values. Leaves ownership unchanged
     * when those values cannot be determined. Never invents a username.
     *
     * @param string $path Generated file or directory
     * @param string|null $reference Preferred sibling or module directory
     * @return void
     */
    function mas_inherit_host_file_ownership($path, $reference = null)
    {
        try {
            $path = (string) $path;
            if ($path === '' || (!is_file($path) && !is_dir($path))) {
                return;
            }

            $candidates = array();
            if (is_string($reference) && $reference !== '') {
                $candidates[] = $reference;
            }
            $parent = dirname($path);
            $candidates[] = $parent;
            if ($parent !== '' && $parent !== '.' && $parent !== '/' && $parent !== '\\') {
                $candidates[] = dirname($parent);
            }

            $uid = null;
            $gid = null;
            foreach ($candidates as $candidate) {
                if (!is_string($candidate) || $candidate === '' || !file_exists($candidate)) {
                    continue;
                }
                if ($uid === null) {
                    $tryUid = @fileowner($candidate);
                    if ($tryUid !== false) {
                        $uid = $tryUid;
                    }
                }
                if ($gid === null) {
                    $tryGid = @filegroup($candidate);
                    if ($tryGid !== false) {
                        $gid = $tryGid;
                    }
                }
                if ($uid !== null && $gid !== null) {
                    break;
                }
            }

            if ($uid !== null && function_exists('chown')) {
                @chown($path, $uid);
            }
            if ($gid !== null && function_exists('chgrp')) {
                @chgrp($path, $gid);
            }
        } catch (Exception $e) {
            error_log('[MAS_Common] host ownership inherit failed');
        }
    }
}
