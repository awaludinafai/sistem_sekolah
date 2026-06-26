<?php
require_once 'koneksi.php';
$res = $koneksi->query("DESCRIBE instansi");
$cols = [];
while ($row = $res->fetch_assoc()) {
    $cols[] = $row;
}
file_put_contents(__DIR__ . '/scratch_search.txt', print_r($cols, true));
echo "DONE";
