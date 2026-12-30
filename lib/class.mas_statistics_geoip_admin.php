<?php
/**
 * GeoIP admin upload and download helpers for MAS_Statistics.
 */
if (!defined('CMS_VERSION')) {
    exit;
}

class MAS_Statistics_GeoIP_Admin
{
    const MAX_UPLOAD_BYTES = 157286400; // 150 MB

    /**
     * @return array<int,string>
     */
    public static function allowedNames()
    {
        return array(
            'GeoLite2-City.mmdb',
            'GeoLite2-Country.mmdb',
            'dbip-city-lite.mmdb',
            'dbip-country-lite.mmdb',
            'GeoIP.dat',
            'GeoLiteCity.dat',
        );
    }

    /**
     * @param string $name
     * @return string
     */
    public static function safeTargetName($name)
    {
        $base = basename((string) $name);
        $allowed = self::allowedNames();
        if (in_array($base, $allowed, true)) {
            return $base;
        }
        $lower = strtolower($base);
        if (strpos($lower, 'geolite2-city') !== false && substr($lower, -5) === '.mmdb') {
            return 'GeoLite2-City.mmdb';
        }
        if (strpos($lower, 'geolite2-country') !== false && substr($lower, -5) === '.mmdb') {
            return 'GeoLite2-Country.mmdb';
        }
        if (strpos($lower, 'dbip-city') !== false && substr($lower, -5) === '.mmdb') {
            return 'dbip-city-lite.mmdb';
        }
        if (strpos($lower, 'dbip-country') !== false && substr($lower, -5) === '.mmdb') {
            return 'dbip-country-lite.mmdb';
        }
        if ($lower === 'geoip.dat' || strpos($lower, 'geolitecountry') !== false) {
            return 'GeoIP.dat';
        }
        if (strpos($lower, 'geolitecity') !== false && substr($lower, -4) === '.dat') {
            return 'GeoLiteCity.dat';
        }
        return '';
    }

    /**
     * @param array<string,mixed> $file
     * @return array{ok:bool,message:string}
     */
    public static function handleUpload(array $file)
    {
        if (empty($file['tmp_name']) || !is_uploaded_file($file['tmp_name'])) {
            return array('ok' => false, 'message' => 'upload_missing');
        }
        if (!empty($file['error']) && (int) $file['error'] !== UPLOAD_ERR_OK) {
            return array('ok' => false, 'message' => 'upload_error');
        }
        $size = isset($file['size']) ? (int) $file['size'] : 0;
        if ($size <= 0 || $size > self::MAX_UPLOAD_BYTES) {
            return array('ok' => false, 'message' => 'upload_size');
        }
        $targetName = self::safeTargetName(isset($file['name']) ? (string) $file['name'] : '');
        if ($targetName === '') {
            return array('ok' => false, 'message' => 'upload_type');
        }
        $dir = MAS_Statistics_GeoIP::geoipDir();
        if (!is_dir($dir) && !@mkdir($dir, 0755, true)) {
            return array('ok' => false, 'message' => 'upload_dir');
        }
        $dest = $dir . DIRECTORY_SEPARATOR . $targetName;
        if (!@move_uploaded_file($file['tmp_name'], $dest)) {
            return array('ok' => false, 'message' => 'upload_move');
        }
        @chmod($dest, 0644);
        MAS_Statistics_GeoIP::reset();
        return array('ok' => true, 'message' => 'upload_ok');
    }

    /**
     * Download DB-IP Lite MMDB for the current month.
     * @param string $edition city|country
     * @return array{ok:bool,message:string}
     */
    public static function downloadDbIp($edition)
    {
        $edition = ($edition === 'country') ? 'country' : 'city';
        $ym = gmdate('Y-m');
        $url = 'https://download.db-ip.com/free/dbip-' . $edition . '-lite-' . $ym . '.mmdb.gz';
        $target = ($edition === 'country') ? 'dbip-country-lite.mmdb' : 'dbip-city-lite.mmdb';
        return self::downloadGzipTo($url, $target, '', '');
    }

    /**
     * Download MaxMind GeoLite2 using config.php credentials only.
     * @param string $edition GeoLite2-City|GeoLite2-Country
     * @return array{ok:bool,message:string}
     */
    public static function downloadMaxMind($edition)
    {
        $edition = ($edition === 'GeoLite2-Country') ? 'GeoLite2-Country' : 'GeoLite2-City';
        $creds = MAS_Statistics_GeoIP::maxmindCredentials();
        if ($creds['license'] === '') {
            return array('ok' => false, 'message' => 'maxmind_missing_key');
        }
        $url = 'https://download.maxmind.com/geoip/databases/' . rawurlencode($edition) . '/download?suffix=tar.gz';
        $tmp = tempnam(sys_get_temp_dir(), 'masgeo');
        if ($tmp === false) {
            return array('ok' => false, 'message' => 'download_tmp');
        }
        $tar = $tmp . '.tar.gz';
        @unlink($tmp);
        $authUser = $creds['account'] !== '' ? $creds['account'] : $creds['license'];
        $ok = self::httpDownload($url, $tar, $authUser, $creds['license']);
        if (!$ok) {
            @unlink($tar);
            return array('ok' => false, 'message' => 'download_failed');
        }
        $extract = self::extractMmdbFromTarGz($tar, $edition . '.mmdb');
        @unlink($tar);
        MAS_Statistics_GeoIP::reset();
        return $extract;
    }

    /**
     * @param string $url
     * @param string $targetName
     * @param string $user
     * @param string $pass
     * @return array{ok:bool,message:string}
     */
    private static function downloadGzipTo($url, $targetName, $user, $pass)
    {
        $tmp = tempnam(sys_get_temp_dir(), 'masgz');
        if ($tmp === false) {
            return array('ok' => false, 'message' => 'download_tmp');
        }
        $gz = $tmp . '.gz';
        @unlink($tmp);
        if (!self::httpDownload($url, $gz, $user, $pass)) {
            @unlink($gz);
            return array('ok' => false, 'message' => 'download_failed');
        }
        $raw = @file_get_contents('compress.zlib://' . $gz);
        @unlink($gz);
        if (!is_string($raw) || $raw === '') {
            return array('ok' => false, 'message' => 'download_unpack');
        }
        $dest = MAS_Statistics_GeoIP::geoipDir() . DIRECTORY_SEPARATOR . $targetName;
        if (@file_put_contents($dest, $raw) === false) {
            return array('ok' => false, 'message' => 'download_write');
        }
        @chmod($dest, 0644);
        MAS_Statistics_GeoIP::reset();
        return array('ok' => true, 'message' => 'download_ok');
    }

    /**
     * @param string $url
     * @param string $dest
     * @param string $user
     * @param string $pass
     * @return bool
     */
    private static function httpDownload($url, $dest, $user, $pass)
    {
        if (!function_exists('curl_init')) {
            error_log('[MAS_Statistics] curl is required for GeoIP download');
            return false;
        }
        $fp = @fopen($dest, 'wb');
        if (!$fp) {
            return false;
        }
        $ch = curl_init($url);
        if ($ch === false) {
            fclose($fp);
            return false;
        }
        $opts = array(
            CURLOPT_FILE => $fp,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_MAXREDIRS => 4,
            CURLOPT_TIMEOUT => 180,
            CURLOPT_CONNECTTIMEOUT => 20,
            CURLOPT_FAILONERROR => true,
            CURLOPT_USERAGENT => 'MAS_Statistics/3.0.0',
        );
        if ($user !== '' || $pass !== '') {
            $opts[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
            $opts[CURLOPT_USERPWD] = $user . ':' . $pass;
        }
        curl_setopt_array($ch, $opts);
        $ok = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        fclose($fp);
        if ($ok === false || $code >= 400 || !is_file($dest) || filesize($dest) < 64) {
            @unlink($dest);
            error_log('[MAS_Statistics] GeoIP download failed');
            return false;
        }
        return true;
    }

    /**
     * @param string $tarGz
     * @param string $wanted
     * @return array{ok:bool,message:string}
     */
    private static function extractMmdbFromTarGz($tarGz, $wanted)
    {
        if (!class_exists('PharData')) {
            return array('ok' => false, 'message' => 'download_phar');
        }
        try {
            $phar = new PharData($tarGz);
            $found = '';
            foreach (new RecursiveIteratorIterator($phar) as $file) {
                $name = $file->getFilename();
                if (strcasecmp($name, $wanted) === 0) {
                    $found = $file->getPathname();
                    break;
                }
            }
            if ($found === '') {
                return array('ok' => false, 'message' => 'download_nommdb');
            }
            $data = @file_get_contents($found);
            if (!is_string($data) || $data === '') {
                return array('ok' => false, 'message' => 'download_unpack');
            }
            $dest = MAS_Statistics_GeoIP::geoipDir() . DIRECTORY_SEPARATOR . $wanted;
            if (@file_put_contents($dest, $data) === false) {
                return array('ok' => false, 'message' => 'download_write');
            }
            @chmod($dest, 0644);
            return array('ok' => true, 'message' => 'download_ok');
        } catch (Exception $e) {
            error_log('[MAS_Statistics] GeoIP archive extract failed');
            return array('ok' => false, 'message' => 'download_unpack');
        }
    }
}
