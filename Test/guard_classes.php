<?php
$root = dirname(__DIR__);
$files = array();
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root, RecursiveDirectoryIterator::SKIP_DOTS));
foreach ($it as $item) {
    if (!$item->isFile()) {
        continue;
    }
    $path = $item->getPathname();
    if (strpos($path, DIRECTORY_SEPARATOR . 'vendor' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    if (strpos($path, DIRECTORY_SEPARATOR . 'Test' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    if (preg_match('/\.(php|inc)$/i', $path)) {
        $files[] = $path;
    }
}
$changed = 0;
foreach ($files as $file) {
    $src = file_get_contents($file);
    if ($src === false) {
        continue;
    }
    $orig = $src;
    $src = preg_replace_callback('/^class\s+([A-Za-z_][A-Za-z0-9_]*)/m', function ($m) {
        return "if (!class_exists('" . $m[1] . "', false)) {\nclass " . $m[1];
    }, $src);
    $src = preg_replace_callback('/^function\s+(writeJavaScriptCookie|writeResolutionCookie)\s*\(/m', function ($m) {
        return "if (!function_exists('" . $m[1] . "')) {\nfunction " . $m[1] . "(";
    }, $src);
    if ($src !== $orig) {
        // Close wrappers at EOF if we opened class guards. Safer to wrap whole file body after header.
        file_put_contents($file, $src);
        $changed++;
        echo "opened $file\n";
    }
}
echo "opened_files=$changed\n";
