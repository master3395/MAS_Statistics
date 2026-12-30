<?php
$file = dirname(__DIR__) . '/numbers/digidisplayer/digidisplayer.php';
$src = file_get_contents($file);
if (strpos($src, "class DigiDisplayer") === false) {
    fwrite(STDERR, "DigiDisplayer class missing\n");
    exit(1);
}
if (strpos($src, "class_exists('DigiDisplayer'") !== false) {
    echo "already wrapped\n";
    exit(0);
}
$src = preg_replace('/class DigiDisplayer/', "if (!class_exists('DigiDisplayer', false)) {\nclass DigiDisplayer", $src, 1);
$src = rtrim($src) . "\n} // MAS coexistence guard\n";
file_put_contents($file, $src);
echo "wrapped DigiDisplayer\n";
