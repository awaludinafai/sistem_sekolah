<?php
require_once 'koneksi.php';
$res = $koneksi->query("DESCRIBE siswa");
while ($row = $res->fetch_assoc()) {
    if (in_array($row['Field'], ['agama', 'anak_ke', 'jml_saudara_kandung'])) {
        echo $row['Field'] . ": " . $row['Type'] . " (Null: " . $row['Null'] . ", Default: " . $row['Default'] . ")\n";
    }
}
?>
