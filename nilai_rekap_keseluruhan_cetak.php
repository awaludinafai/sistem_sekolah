<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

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

$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$jenis_rekap = isset($_GET['jenis_rekap']) ? $_GET['jenis_rekap'] : 'semester';
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

$where = "WHERE s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')"; // Hanya siswa aktif
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}

if ($jenis_rekap == 'tahunan') {
    $query = "
        SELECT 
            s.id as siswa_id, s.nisn, s.nis, s.nama, s.jenis_kelamin, k.nama_kelas, k.tingkat, j.nama_jurusan,
            AVG(n.nilai_akhir) as rata_rata,
            COUNT(n.id) as total_mapel,
            SUM(CASE WHEN n.status_tuntas = 'Tuntas' THEN 1 ELSE 0 END) as total_tuntas
        FROM siswa s
        LEFT JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN jurusan j ON k.jurusan_id = j.id
        LEFT JOIN nilai n ON s.id = n.siswa_id AND n.tahun_ajaran = '$tahun_ajaran'
        $where
        GROUP BY s.id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
    ";
} else {
    $query = "
        SELECT 
            s.id as siswa_id, s.nisn, s.nis, s.nama, s.jenis_kelamin, k.nama_kelas, k.tingkat, j.nama_jurusan,
            AVG(n.nilai_akhir) as rata_rata,
            COUNT(n.id) as total_mapel,
            SUM(CASE WHEN n.status_tuntas = 'Tuntas' THEN 1 ELSE 0 END) as total_tuntas
        FROM siswa s
        LEFT JOIN kelas k ON s.kelas_id = k.id
        LEFT JOIN jurusan j ON k.jurusan_id = j.id
        LEFT JOIN nilai n ON s.id = n.siswa_id AND n.semester = $semester AND n.tahun_ajaran = '$tahun_ajaran'
        $where
        GROUP BY s.id
        ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
    ";
}
$result = $koneksi->query($query);

$nama_kelas_filter = "Semua Kelas";
if ($filter_kelas > 0) {
    $k_q = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $filter_kelas");
    if ($k_q->num_rows > 0) $nama_kelas_filter = $k_q->fetch_assoc()['nama_kelas'];
}

$periode_text = "";
if ($jenis_rekap == 'tahunan') {
    $periode_text = "Satu Tahun Ajaran (" . htmlspecialchars($tahun_ajaran) . ")";
} else {
    $periode_text = "Semester " . $semester . " (" . ($semester == 1 ? "Ganjil" : "Genap") . ") - TA " . htmlspecialchars($tahun_ajaran);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Penilaian Siswa Keseluruhan - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; padding: 20px; color: #000; }
        
        .title { text-align: center; margin-bottom: 5px; font-weight: bold; font-size: 14pt; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 11pt; margin-bottom: 25px; font-weight: bold; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 6px 8px; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
        
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        
        .ttd-box { width: 100%; display: flex; justify-content: flex-end; margin-top: 40px; page-break-inside: avoid; }
        .ttd { width: 250px; text-align: left; }
        .ttd p { margin: 5px 0; }
        .ttd .nama-ttd { font-weight: bold; text-decoration: underline; margin-top: 60px; }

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

    <div style="height: 20px;"></div>

    <div class="title">REKAPITULASI PENILAIAN SISWA KESELURUHAN</div>
    <div class="subtitle">KELAS: <?= htmlspecialchars($nama_kelas_filter) ?> | PERIODE: <?= $periode_text ?></div>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NISN / NIS</th>
                <th>Nama Lengkap</th>
                <th width="15%">Kelas</th>
                <th width="5%">L/P</th>
                <th width="10%">Mapel Dinilai</th>
                <th width="10%">Mapel Tuntas</th>
                <th width="10%">Rata-rata Nilai</th>
                <th width="15%">Status Ketuntasan</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            if($result && $result->num_rows > 0): 
                $no = 1; 
                while($row = $result->fetch_assoc()): 
                    $rata = $row['rata_rata'] !== NULL ? round($row['rata_rata'], 1) : '-';
                    $status_tuntas = '-';
                    
                    if ($row['total_mapel'] > 0) {
                        if ($row['total_tuntas'] == $row['total_mapel']) {
                            $status_tuntas = 'Tuntas Semua';
                        } else {
                            $status_tuntas = 'Belum Tuntas Semua';
                        }
                    }
            ?>
            <tr>
                <td class="text-center"><?= $no++; ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($row['nisn'] ?: '-'); ?>
                    <?= !empty($row['nis']) ? '<br><small>NIS: '.htmlspecialchars($row['nis']).'</small>' : '' ?>
                </td>
                <td class="fw-bold"><?= htmlspecialchars($row['nama']); ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($row['nama_kelas'] ?? 'Belum Diatur'); ?>
                </td>
                <td class="text-center"><?= $row['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                <td class="text-center"><?= $row['total_mapel'] ?></td>
                <td class="text-center"><?= $row['total_tuntas'] ?></td>
                <td class="text-center fw-bold"><?= $rata ?></td>
                <td class="text-center"><?= $status_tuntas ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr>
                <td colspan="9" class="text-center">Belum ada data rekap penilaian ditemukan.</td>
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
