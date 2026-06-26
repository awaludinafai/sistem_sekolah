<?php
require_once 'koneksi.php';

$queries = [
    "ALTER TABLE instansi ADD COLUMN provinsi VARCHAR(100) AFTER alamat",
    "ALTER TABLE instansi ADD COLUMN kabupaten VARCHAR(100) AFTER provinsi",
    "ALTER TABLE instansi ADD COLUMN kecamatan VARCHAR(100) AFTER kabupaten",
    "ALTER TABLE instansi ADD COLUMN desa VARCHAR(100) AFTER kecamatan"
];

foreach ($queries as $q) {
    try {
        $koneksi->query($q);
        echo "Success: $q<br>";
    } catch (Exception $e) {
        echo "Error or already exists: " . $e->getMessage() . "<br>";
    }
}
echo "Done.";
?>
