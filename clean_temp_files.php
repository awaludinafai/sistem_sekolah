<?php
header('Content-Type: text/plain');

$dir = __DIR__;
$files = scandir($dir);
$deleted = 0;

foreach ($files as $file) {
    if (strpos($file, 'temp_') === 0 && is_file($dir . '/' . $file)) {
        if (unlink($dir . '/' . $file)) {
            echo "Deleted: $file\n";
            $deleted++;
        } else {
            echo "Failed to delete: $file\n";
        }
    }
}

echo "\nTotal deleted: $deleted files.\n";
?>
