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
$filter_status = isset($_GET['status']) ? $_GET['status'] : '';

$where = "WHERE (s.ket_ayah = 'Sudah Meninggal' OR s.ket_ibu = 'Sudah Meninggal') AND s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')";
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}

if ($filter_status == 'yatim') {
    $where .= " AND s.ket_ayah = 'Sudah Meninggal' AND (s.ket_ibu IS NULL OR s.ket_ibu != 'Sudah Meninggal')";
} elseif ($filter_status == 'piatu') {
    $where .= " AND s.ket_ibu = 'Sudah Meninggal' AND (s.ket_ayah IS NULL OR s.ket_ayah != 'Sudah Meninggal')";
} elseif ($filter_status == 'yatim_piatu') {
    $where .= " AND s.ket_ayah = 'Sudah Meninggal' AND s.ket_ibu = 'Sudah Meninggal'";
}

$nama_kelas_filter = "Semua Kelas";
if ($filter_kelas > 0) {
    $k_q = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $filter_kelas");
    if ($k_q->num_rows > 0) $nama_kelas_filter = $k_q->fetch_assoc()['nama_kelas'];
}

$status_filter_text = "Semua Status";
if ($filter_status == 'yatim') {
    $status_filter_text = "Yatim (Ayah Wafat)";
} elseif ($filter_status == 'piatu') {
    $status_filter_text = "Piatu (Ibu Wafat)";
} elseif ($filter_status == 'yatim_piatu') {
    $status_filter_text = "Yatim Piatu (Kedua Orang Tua Wafat)";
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
    <title>Rekapitulasi Siswa Yatim & Piatu - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; padding: 20px; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 2px; display: flex; align-items: center; justify-content: space-between; }
        .kop-logo { width: 90px; }
        .kop-text { text-align: center; flex-grow: 1; }
        .kop-text h2 { margin: 0 0 5px 0; font-size: 16pt; text-transform: uppercase; }
        .kop-text h1 { margin: 0 0 5px 0; font-size: 20pt; text-transform: uppercase; font-weight: bold; letter-spacing: 1px; }
        .kop-text p { margin: 0; font-size: 11pt; }
        .border-double { border-top: 1px solid #000; margin-bottom: 20px; }
        
        .title { text-align: center; margin-bottom: 10px; font-weight: bold; font-size: 14pt; text-decoration: underline; text-transform: uppercase; }
        .subtitle { text-align: center; font-size: 11pt; margin-bottom: 20px; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 10pt; }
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

    <div class="title">REKAPITULASI DATA SISWA YATIM, PIATU & YATIM PIATU</div>
    <div class="subtitle">Filter Kelas: <?= htmlspecialchars($nama_kelas_filter) ?> | Status: <?= htmlspecialchars($status_filter_text) ?></div>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NISN / NIS</th>
                <th width="20%">Nama Lengkap</th>
                <th width="5%">L/P</th>
                <th width="10%">Kelas</th>
                <th width="10%">Status</th>
                <th width="15%">Nama Ayah</th>
                <th width="15%">Nama Ibu</th>
                <th width="10%">No HP</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result && $result->num_rows > 0): $no=1; while($row = $result->fetch_assoc()): 
                $is_ayah_meninggal = ($row['ket_ayah'] == 'Sudah Meninggal');
                $is_ibu_meninggal = ($row['ket_ibu'] == 'Sudah Meninggal');
                
                if ($is_ayah_meninggal && $is_ibu_meninggal) {
                    $status_text = 'Yatim Piatu';
                } elseif ($is_ayah_meninggal) {
                    $status_text = 'Yatim';
                } else {
                    $status_text = 'Piatu';
                }

                $ayah_text = htmlspecialchars($row['nama_ayah'] ?: '-');
                if ($is_ayah_meninggal && $row['nama_ayah']) {
                    $ayah_text .= ' (Alm)';
                }
                
                $ibu_text = htmlspecialchars($row['nama_ibu'] ?: '-');
                if ($is_ibu_meninggal && $row['nama_ibu']) {
                    $ibu_text .= ' (Almh)';
                }
            ?>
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
                <td class="text-center fw-bold"><?= $status_text ?></td>
                <td><?= $ayah_text ?></td>
                <td><?= $ibu_text ?></td>
                <td class="text-center"><?= htmlspecialchars($row['no_hp'] ?? '-') ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="9" class="text-center">Belum ada data siswa yatim / piatu.</td></tr>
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
