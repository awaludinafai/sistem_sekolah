<?php
require_once __DIR__ . '/../koneksi.php';
$res = $koneksi->query("SHOW COLUMNS FROM siswa");
while ($row = $res->fetch_assoc()) {
    echo $row['Field'] . " - " . $row['Type'] . "\n";
}
