<?php
$dir = dirname(__DIR__);
$files = array_merge(
    glob($dir . '/*.php'),
    glob($dir . '/layouts/*.php'),
    glob($dir . '/assets/css/*.css')
);
foreach ($files as $file) {
    if (!file_exists($file)) continue;
    $content = file_get_contents($file);
    if (strpos($content, 'overflow') !== false || strpos($content, 'scroll') !== false) {
        echo "Found in: " . basename(dirname($file)) . '/' . basename($file) . "\n";
        $lines = explode("\n", $content);
        foreach ($lines as $num => $line) {
            if (strpos($line, 'overflow') !== false || strpos($line, 'scroll') !== false) {
                echo "  Line " . ($num + 1) . ": " . trim($line) . "\n";
            }
        }
    }
}
