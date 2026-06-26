<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

// Ambil Profil Instansi
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : [
    'nama_instansi' => 'SMS (School Management System)', 
    'logo' => '',
    'alamat' => 'Alamat Sekolah',
    'kabupaten' => 'Kota/Kab',
    'provinsi' => 'Provinsi',
    'kode_pos' => '00000',
    'status_sekolah' => 'Negeri',
    'kepala_sekolah' => 'Nama Kepala Sekolah',
    'nip_kepala_sekolah' => 'NIP'
];

$kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

if ($kelas_id == 0 || $mapel_id == 0) {
    header("Location: nilai.php");
    exit;
}

// Ambil info mapel
$m_stmt = $koneksi->prepare("
    SELECT m.*, g.nama as guru_pengampu 
    FROM mapel m 
    LEFT JOIN guru g ON m.guru_id = g.id 
    WHERE m.id = ?
");
$m_stmt->bind_param("i", $mapel_id);
$m_stmt->execute();
$mapel = $m_stmt->get_result()->fetch_assoc();

// Ambil info kelas
$k_stmt = $koneksi->prepare("SELECT * FROM kelas WHERE id = ?");
$k_stmt->bind_param("i", $kelas_id);
$k_stmt->execute();
$kelas = $k_stmt->get_result()->fetch_assoc();

if (!$mapel || !$kelas) {
    die("Mata pelajaran atau kelas tidak ditemukan.");
}

$kkm = isset($mapel['kkm']) ? (int)$mapel['kkm'] : 75;

// Ambil siswa dan nilainya
$siswas = [];
$query = "
    SELECT s.id as siswa_id, s.nisn, s.nis, s.nama, s.jenis_kelamin, n.*
    FROM siswa s
    LEFT JOIN nilai n ON s.id = n.siswa_id AND n.mapel_id = $mapel_id AND n.semester = $semester AND n.tahun_ajaran = '$tahun_ajaran'
    WHERE s.kelas_id = $kelas_id AND s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')
    ORDER BY s.nama ASC
";
$s_res = $koneksi->query($query);
while ($s = $s_res->fetch_assoc()) {
    // Hitung rata-rata tugas
    $tugas_arr = [];
    if($s['tugas_1'] !== NULL) $tugas_arr[] = (float)$s['tugas_1'];
    if($s['tugas_2'] !== NULL) $tugas_arr[] = (float)$s['tugas_2'];
    if($s['tugas_3'] !== NULL) $tugas_arr[] = (float)$s['tugas_3'];
    if($s['tugas_4'] !== NULL) $tugas_arr[] = (float)$s['tugas_4'];
    if($s['tugas_5'] !== NULL) $tugas_arr[] = (float)$s['tugas_5'];
    $s['rata_tugas'] = count($tugas_arr) > 0 ? array_sum($tugas_arr) / count($tugas_arr) : NULL;
    
    // Hitung rata-rata ulangan harian
    $uh_arr = [];
    if($s['uh_1'] !== NULL) $uh_arr[] = (float)$s['uh_1'];
    if($s['uh_2'] !== NULL) $uh_arr[] = (float)$s['uh_2'];
    if($s['uh_3'] !== NULL) $uh_arr[] = (float)$s['uh_3'];
    if($s['uh_4'] !== NULL) $uh_arr[] = (float)$s['uh_4'];
    if($s['uh_5'] !== NULL) $uh_arr[] = (float)$s['uh_5'];
    $s['rata_uh'] = count($uh_arr) > 0 ? array_sum($uh_arr) / count($uh_arr) : NULL;
    
    $siswas[] = $s;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekap Nilai <?= htmlspecialchars($mapel['nama_mapel']) ?> Kelas <?= htmlspecialchars($kelas['nama_kelas']) ?> - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 10pt; padding: 20px; color: #000; }
        
        .title { text-align: center; margin-bottom: 5px; font-weight: bold; font-size: 13pt; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 10pt; margin-bottom: 20px; }
        
        .meta-table { width: 100%; margin-bottom: 15px; border: none; font-size: 10pt; }
        .meta-table td { padding: 3px 5px; border: none; }
        
        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 9pt; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 5px 6px; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
        
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        
        .ttd-box { width: 100%; display: flex; justify-content: flex-end; margin-top: 35px; page-break-inside: avoid; }
        .ttd { width: 250px; text-align: left; font-size: 10pt; }
        .ttd p { margin: 4px 0; }
        .ttd .nama-ttd { font-weight: bold; text-decoration: underline; margin-top: 55px; }

        @media print {
            body { padding: 0; }
            .btn-print { display: none; }
        }
        
        .btn-print {
            position: fixed; bottom: 20px; right: 20px;
            background: #28a745; color: white; border: none;
            padding: 10px 20px; font-size: 16px; border-radius: 50px;
            cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

    <div style="height: 15px;"></div>

    <div class="title">LAPORAN REKAPITULASI NILAI MATA PELAJARAN</div>
    <div class="subtitle">TAHUN PELAJARAN: <?= htmlspecialchars($tahun_ajaran) ?> | SEMESTER: <?= $semester ?> (<?= $semester == 1 ? "Ganjil" : "Genap" ?>)</div>

    <table class="meta-table">
        <tr>
            <td width="15%">Mata Pelajaran</td>
            <td width="2%">:</td>
            <td width="35%" class="fw-bold"><?= htmlspecialchars($mapel['nama_mapel']) ?></td>
            <td width="15%">Kelas</td>
            <td width="2%">:</td>
            <td width="31%" class="fw-bold"><?= htmlspecialchars($kelas['nama_kelas']) ?></td>
        </tr>
        <tr>
            <td>Guru Pengampu</td>
            <td>:</td>
            <td class="fw-bold"><?= htmlspecialchars($mapel['guru_pengampu'] ?? 'Belum ditentukan') ?></td>
            <td>KKM</td>
            <td>:</td>
            <td class="fw-bold"><?= $kkm ?></td>
        </tr>
        <tr>
            <td>Bobot Penilaian</td>
            <td>:</td>
            <td colspan="4" style="font-size: 9pt; color: #444;">
                Tugas: <?= $mapel['persen_tugas'] ?? 0 ?>% | 
                Ulangan Harian (UH): <?= $mapel['persen_uh'] ?? 0 ?>% | 
                UTS: <?= $mapel['persen_uts'] ?? 0 ?>% | 
                UAS: <?= $mapel['persen_uas'] ?? 0 ?>%<?= ($mapel['persen_absen'] ?? 0) > 0 ? ' | Kehadiran: ' . $mapel['persen_absen'] . '%' : '' ?>
            </td>
        </tr>
    </table>

    <table class="data-table">
        <thead>
            <tr>
                <th rowspan="2" width="4%">No</th>
                <th rowspan="2" width="15%">NISN / NIS</th>
                <th rowspan="2">Nama Lengkap</th>
                <th rowspan="2" width="4%">L/P</th>
                <th colspan="6">Nilai Tugas</th>
                <th colspan="6">Ulangan Harian</th>
                <th rowspan="2" width="5%">UTS</th>
                <th rowspan="2" width="5%">UAS</th>
                <?php if (($mapel['persen_absen'] ?? 0) > 0): ?>
                    <th rowspan="2" width="5%">Absen</th>
                <?php endif; ?>
                <th rowspan="2" width="7%">Nilai Akhir</th>
                <th rowspan="2" width="10%">Ketuntasan</th>
            </tr>
            <tr>
                <th width="3%">T1</th>
                <th width="3%">T2</th>
                <th width="3%">T3</th>
                <th width="3%">T4</th>
                <th width="3%">T5</th>
                <th width="4%">R<sup>2</sup></th>
                <th width="3%">U1</th>
                <th width="3%">U2</th>
                <th width="3%">U3</th>
                <th width="3%">U4</th>
                <th width="3%">U5</th>
                <th width="4%">R<sup>2</sup></th>
            </tr>
        </thead>
        <tbody>
            <?php if(count($siswas) > 0): $no=1; foreach($siswas as $s): ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($s['nisn'] ?: '-'); ?>
                    <?= !empty($s['nis']) ? '<br><small>NIS: '.htmlspecialchars($s['nis']).'</small>' : '' ?>
                </td>
                <td class="fw-bold"><?= htmlspecialchars($s['nama']) ?></td>
                <td class="text-center"><?= $s['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                
                <!-- Nilai Tugas -->
                <td class="text-center"><?= $s['tugas_1'] !== NULL ? round($s['tugas_1']) : '-' ?></td>
                <td class="text-center"><?= $s['tugas_2'] !== NULL ? round($s['tugas_2']) : '-' ?></td>
                <td class="text-center"><?= $s['tugas_3'] !== NULL ? round($s['tugas_3']) : '-' ?></td>
                <td class="text-center"><?= $s['tugas_4'] !== NULL ? round($s['tugas_4']) : '-' ?></td>
                <td class="text-center"><?= $s['tugas_5'] !== NULL ? round($s['tugas_5']) : '-' ?></td>
                <td class="text-center fw-bold"><?= $s['rata_tugas'] !== NULL ? number_format($s['rata_tugas'], 1) : '-' ?></td>
                
                <!-- Ulangan Harian -->
                <td class="text-center"><?= $s['uh_1'] !== NULL ? round($s['uh_1']) : '-' ?></td>
                <td class="text-center"><?= $s['uh_2'] !== NULL ? round($s['uh_2']) : '-' ?></td>
                <td class="text-center"><?= $s['uh_3'] !== NULL ? round($s['uh_3']) : '-' ?></td>
                <td class="text-center"><?= $s['uh_4'] !== NULL ? round($s['uh_4']) : '-' ?></td>
                <td class="text-center"><?= $s['uh_5'] !== NULL ? round($s['uh_5']) : '-' ?></td>
                <td class="text-center fw-bold"><?= $s['rata_uh'] !== NULL ? number_format($s['rata_uh'], 1) : '-' ?></td>
                
                <!-- UTS & UAS -->
                <td class="text-center"><?= $s['uts'] !== NULL ? round($s['uts']) : '-' ?></td>
                <td class="text-center"><?= $s['uas'] !== NULL ? round($s['uas']) : '-' ?></td>
                <?php if (($mapel['persen_absen'] ?? 0) > 0): ?>
                    <td class="text-center"><?= $s['absen'] !== NULL ? number_format($s['absen'], 1) . '%' : '-' ?></td>
                <?php endif; ?>
                
                <!-- Nilai Akhir -->
                <td class="text-center fw-bold"><?= $s['nilai_akhir'] !== NULL ? number_format($s['nilai_akhir'], 1) : '-' ?></td>
                
                <!-- Ketuntasan -->
                <td class="text-center fw-bold">
                    <?= $s['nilai_akhir'] !== NULL ? ($s['status_tuntas'] == 'Tuntas' ? 'Tuntas' : 'Belum Tuntas') : '-' ?>
                </td>
            </tr>
            <?php endforeach; else: ?>
            <tr>
                <td colspan="<?= ($mapel['persen_absen'] ?? 0) > 0 ? 19 : 18 ?>" class="text-center">Belum ada data siswa atau nilai pada periode ini.</td>
            </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <!-- Tanda Tangan -->
    <div class="ttd-box">
        <div class="ttd">
            <p><?= htmlspecialchars($instansi['kabupaten']) ?>, <?= date('d M Y') ?></p>
            <p>Kepala Sekolah,</p>
            <p class="nama-ttd"><?= htmlspecialchars($instansi['kepala_sekolah']) ?></p>
            <p>NIP. <?= htmlspecialchars($instansi['nip_kepala_sekolah'] ?? '-') ?></p>
        </div>
    </div>

    <button class="btn-print" onclick="window.print()">🖨️ Cetak Dokumen</button>

</body>
</html>
