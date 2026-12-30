<?php
$root = dirname(__DIR__);
$fixed = 0;
$it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root));
foreach ($it as $file) {
    if (!$file->isFile() || substr($file->getFilename(), -4) !== '.php') {
        continue;
    }
    $path = $file->getPathname();
    if (strpos($path, DIRECTORY_SEPARATOR . 'Test' . DIRECTORY_SEPARATOR) !== false) {
        continue;
    }
    $src = file_get_contents($path);
    if ($src === false || strpos($src, '} // MAS coexistence guard') === false) {
        continue;
    }
    $new = preg_replace('/\?\>\s*\}\s*\/\/ MAS coexistence guard\s*$/', "} // MAS coexistence guard\n", $src);
    if ($new !== $src && $new !== null) {
        file_put_contents($path, $new);
        $fixed++;
        echo 'fixed ' . substr($path, strlen($root) + 1) . "\n";
    }
}
echo "fixed=$fixed\n";
