<?php
require_once 'koneksi.php';
$koneksi->query("ALTER TABLE keuangan ADD COLUMN nota VARCHAR(255) NULL");
echo "Done";
?>
