<?php
$dir = dirname(__DIR__);
$files = glob($dir . '/*.php');
foreach ($files as $file) {
    $content = file_get_contents($file);
    if (strpos($content, 'status_kenaikan') !== false || strpos($content, 'kenaikan_kelas') !== false) {
        echo "Found in: " . basename($file) . "\n";
        // Find line numbers
        $lines = explode("\n", $content);
        foreach ($lines as $num => $line) {
            if (strpos($line, 'status_kenaikan') !== false || strpos($line, 'kenaikan_kelas') !== false) {
                echo "  Line " . ($num + 1) . ": " . trim($line) . "\n";
            }
        }
    }
}
