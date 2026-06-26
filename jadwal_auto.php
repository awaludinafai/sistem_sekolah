<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !isset($_POST['generate'])) {
    header("Location: jadwal.php");
    exit;
}

// Ambil pengaturan dari POST
$jam_mulai_hari = $_POST['jam_mulai_hari']; // e.g. "07:00"
$durasi_jp = (int)$_POST['durasi_jp'];
$jumlah_jp = (int)$_POST['jumlah_jp'];

$jeda_setelah_jp_1 = (int)$_POST['jeda_setelah_jp_1'];
$durasi_jeda_1 = (int)$_POST['durasi_jeda_1'];

$jeda_setelah_jp_2 = (int)$_POST['jeda_setelah_jp_2'];
$durasi_jeda_2 = (int)$_POST['durasi_jeda_2'];

// Waktu yang tersedia (dari form checkbox)
$hari_tersedia = isset($_POST['hari_aktif']) && is_array($_POST['hari_aktif']) ? $_POST['hari_aktif'] : ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat'];

// Generate Sesi Waktu (JP)
$sesi_tersedia = [];
$current_time = strtotime("1970-01-01 $jam_mulai_hari:00");

for ($i = 1; $i <= $jumlah_jp; $i++) {
    $jam_mulai = date("H:i:s", $current_time);
    $current_time += ($durasi_jp * 60);
    $jam_selesai = date("H:i:s", $current_time);
    
    $sesi_tersedia[] = [$jam_mulai, $jam_selesai];
    
    // Cek apakah ada istirahat setelah JP ini
    if ($jeda_setelah_jp_1 == $i && $durasi_jeda_1 > 0) {
        $current_time += ($durasi_jeda_1 * 60);
    }
    if ($jeda_setelah_jp_2 == $i && $durasi_jeda_2 > 0) {
        $current_time += ($durasi_jeda_2 * 60);
    }
}

// 1. Kosongkan jadwal lama
$koneksi->query("DELETE FROM jadwal WHERE tahun_ajaran = '$tahun_ajaran_aktif' AND semester = $semester_aktif");

// 2. Ambil semua kelas
$kelas_res = $koneksi->query("SELECT id FROM kelas");
$kelases = [];
while ($k = $kelas_res->fetch_assoc()) {
    $kelases[] = $k['id'];
}

// 3. Track jadwal guru (guru_id => [ hari_jam => true ])
$guru_schedule = [];

foreach ($kelases as $kelas_id) {
    // Ambil mapel untuk kelas ini
    $mapel_res = $koneksi->query("
        SELECT m.id, m.guru_id 
        FROM mapel m 
        JOIN mapel_kelas mk ON m.id = mk.mapel_id 
        WHERE mk.kelas_id = $kelas_id
    ");
    
    $mapels = [];
    while ($m = $mapel_res->fetch_assoc()) {
        $mapels[] = $m;
    }
    
    // Buat list semua slot waktu yang tersedia (hari x sesi) dan shuffle agar random
    $slots = [];
    foreach ($hari_tersedia as $h) {
        foreach ($sesi_tersedia as $s) {
            $slots[] = ['hari' => $h, 'jam_mulai' => $s[0], 'jam_selesai' => $s[1]];
        }
    }
    shuffle($slots);
    
    // Assign setiap mapel ke slot yang tidak bentrok untuk guru tersebut
    foreach ($mapels as $mapel) {
        $guru_id = $mapel['guru_id'];
        $assigned = false;
        
        foreach ($slots as $idx => $slot) {
            $slot_key = $slot['hari'] . '_' . $slot['jam_mulai'];
            
            // Cek apakah guru sudah mengajar di slot ini (di kelas lain)
            if ($guru_id && isset($guru_schedule[$guru_id][$slot_key])) {
                continue; // Bentrok, cari slot lain
            }
            
            // Jika tidak bentrok, assign!
            $stmt = $koneksi->prepare("INSERT INTO jadwal (hari, jam_mulai, jam_selesai, mapel_id, kelas_id, guru_id, tahun_ajaran, semester) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("sssiiisi", $slot['hari'], $slot['jam_mulai'], $slot['jam_selesai'], $mapel['id'], $kelas_id, $guru_id, $tahun_ajaran_aktif, $semester_aktif);
            $stmt->execute();
            
            // Tandai guru sudah mengajar di slot ini
            if ($guru_id) {
                $guru_schedule[$guru_id][$slot_key] = true;
            }
            
            // Hapus slot ini dari daftar ketersediaan kelas (agar 1 kelas tidak belajar 2 mapel di jam yang sama)
            unset($slots[$idx]);
            $assigned = true;
            break;
        }
        
        // Jika tidak ada slot tersisa yang tidak bentrok, (Kasus Edge Case: guru terlalu sibuk)
        // Dalam sistem riil perlu algoritma lebih canggih (e.g. Genetic Algorithm)
    }
}

header("Location: jadwal.php?msg=auto_success");
exit;
?>
