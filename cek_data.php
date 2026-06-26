<?php
require_once 'koneksi.php';
$u = $koneksi->query("SELECT * FROM users WHERE username='0025953668'");
if($u->num_rows > 0) {
    print_r($u->fetch_assoc());
} else {
    echo "Tidak ada";
}
$s = $koneksi->query("SELECT * FROM siswa WHERE nisn='0025953668'");
if($s->num_rows > 0) {
    print_r($s->fetch_assoc());
} else {
    echo "Siswa tidak ada";
}
