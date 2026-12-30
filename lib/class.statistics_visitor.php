<?php
if (!defined('CMS_VERSION')) {
    exit;
}

/**
 * Visitor row helpers (IP storage limits, IPv6-safe anonymization).
 */
if (!class_exists('StatisticsVisitor', false)) {
class StatisticsVisitor
{
    /** DB column width after upgrade (legacy installs used C(32)). */
    const REMOTEADDR_MAX_LEN = 45;

    /**
     * Fit address for module_stat_visitors.remoteaddr (supports full IPv6 after upgrade).
     *
     * @param string $addr
     * @param int $maxLen
     * @return string
     */
    public static function fitRemoteAddrForDb($addr, $maxLen = self::REMOTEADDR_MAX_LEN)
    {
        $addr = trim((string) $addr);
        if ($addr === '') {
            return '';
        }
        if (strlen($addr) > $maxLen) {
            return substr($addr, 0, $maxLen);
        }
        return $addr;
    }

    /**
     * Apply "half" IP anonymization without failing on IPv6.
     *
     * @param string $remoteaddr
     * @return string
     */
    public static function anonymizeHalf($remoteaddr)
    {
        $remoteaddr = trim((string) $remoteaddr);
        if ($remoteaddr === '') {
            return '';
        }
        if (filter_var($remoteaddr, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
            $addrparts = explode('.', $remoteaddr);
            if (count($addrparts) === 4) {
                return $addrparts[0] . '.' . $addrparts[1] . '.x.x';
            }
            return self::fitRemoteAddrForDb($remoteaddr);
        }
        if (strpos($remoteaddr, ':') !== false) {
            $parts = explode(':', $remoteaddr);
            $prefix = array();
            $n = min(4, count($parts));
            for ($i = 0; $i < $n; $i++) {
                if ($parts[$i] !== '') {
                    $prefix[] = $parts[$i];
                }
            }
            if (count($prefix) > 0) {
                return self::fitRemoteAddrForDb(implode(':', $prefix) . '::');
            }
            return self::fitRemoteAddrForDb('::');
        }
        return self::fitRemoteAddrForDb($remoteaddr);
    }
}
} // MAS coexistence guard
