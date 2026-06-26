<?php
require_once __DIR__ . '/../koneksi.php';

// Find a student
$stu = $koneksi->query("SELECT id, kelas_id FROM siswa LIMIT 1")->fetch_assoc();
if (!$stu) {
    die("No students in DB to test with.");
}

$siswa_id = $stu['id'];
$kelas_id = $stu['kelas_id'];
$semester = 1;
$tahun_ajaran = "2023/2024";

echo "Testing save for Student ID $siswa_id in Class ID $kelas_id...\n";

// Test Save as Wali Kelas (Guru)
$catatan = "Catatan wali kelas test.";
$catatan_kokurikuler = "Catatan kokurikuler test.";

$stmt = $koneksi->prepare("
    INSERT INTO catatan_wali (siswa_id, kelas_id, semester, tahun_ajaran, catatan, catatan_kokurikuler) 
    VALUES (?, ?, ?, ?, ?, ?) 
    ON DUPLICATE KEY UPDATE 
        catatan = ?,
        catatan_kokurikuler = ?
");
$stmt->bind_param("iiisssss", 
    $siswa_id, $kelas_id, $semester, $tahun_ajaran, $catatan, $catatan_kokurikuler,
    $catatan, $catatan_kokurikuler
);

if ($stmt->execute()) {
    echo "Save Wali Kelas: SUCCESS\n";
} else {
    echo "Save Wali Kelas: FAILED (" . $stmt->error . ")\n";
}

// Test Fetch
$cw_stmt = $koneksi->prepare("SELECT catatan, catatan_kokurikuler FROM catatan_wali WHERE siswa_id = ? AND kelas_id = ? AND semester = ? AND tahun_ajaran = ?");
$cw_stmt->bind_param("iiis", $siswa_id, $kelas_id, $semester, $tahun_ajaran);
$cw_stmt->execute();
$res = $cw_stmt->get_result()->fetch_assoc();

if ($res) {
    echo "Fetched Catatan: " . $res['catatan'] . "\n";
    echo "Fetched Catatan Kokurikuler: " . $res['catatan_kokurikuler'] . "\n";
} else {
    echo "Fetch: FAILED\n";
}
