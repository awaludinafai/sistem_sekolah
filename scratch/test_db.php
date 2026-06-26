<?php
require_once __DIR__ . '/../koneksi.php';
$res = $koneksi->query("SHOW COLUMNS FROM catatan_wali LIKE 'catatan_kokurikuler'");
if ($res && $res->num_rows > 0) {
    echo "Column exists!";
} else {
    echo "Column DOES NOT exist!";
}
