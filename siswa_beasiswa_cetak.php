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
    'kepala_sekolah' => 'Nama Kepsek',
    'nip_kepala_sekolah' => 'NIP Kepsek'
];

$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$where = "WHERE s.is_beasiswa = 'Ya' AND s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')";
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}

$nama_kelas_filter = "Semua Kelas";
if ($filter_kelas > 0) {
    $k_q = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $filter_kelas");
    if ($k_q->num_rows > 0) $nama_kelas_filter = $k_q->fetch_assoc()['nama_kelas'];
}

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    $where
    ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
";
$result = $koneksi->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Siswa Penerima Beasiswa - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; padding: 20px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 2px; display: flex; align-items: center; justify-content: space-between; }
        .kop-logo { width: 90px; }
        .kop-text { text-align: center; flex-grow: 1; }
        .kop-text h2 { margin: 0 0 5px 0; font-size: 16pt; text-transform: uppercase; }
        .kop-text h1 { margin: 0 0 5px 0; font-size: 20pt; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; }
        .kop-text p { margin: 0; font-size: 11pt; }
        .border-double { border-top: 1px solid #000; margin-bottom: 20px; }
        
        .title { text-align: center; margin-bottom: 20px; font-weight: bold; font-size: 14pt; text-decoration: underline; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 12pt; margin-top: -15px; margin-bottom: 20px; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 11pt; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 6px 8px; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        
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

    <div class="title">REKAPITULASI SISWA PENERIMA BEASISWA</div>
    <div class="subtitle">Filter Kelas: <?= htmlspecialchars($nama_kelas_filter) ?></div>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NISN / NIS</th>
                <th width="25%">Nama Lengkap</th>
                <th width="8%">L/P</th>
                <th width="15%">Kelas</th>
                <th width="20%">Jenis Beasiswa</th>
                <th width="12%">No HP</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result->num_rows > 0): $no=1; while($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($row['nisn']) ?>
                    <?= !empty($row['nis']) ? '<br>('.htmlspecialchars($row['nis']).')' : '' ?>
                </td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td class="text-center"><?= $row['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($row['nama_kelas'] ?? '-') ?>
                    <?= !empty($row['nama_jurusan']) ? '<br><small>('.htmlspecialchars($row['nama_jurusan']).')</small>' : '' ?>
                </td>
                <td class="text-center fw-bold text-success">
                    <?= htmlspecialchars($row['jenis_beasiswa'] ?: 'Beasiswa') ?>
                </td>
                <td class="text-center"><?= htmlspecialchars($row['no_hp'] ?? '-') ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="7" class="text-center">Belum ada data siswa beasiswa.</td></tr>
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
