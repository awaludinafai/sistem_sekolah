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
$filter_status = isset($_GET['status_mutasi']) ? bersihkan_input($_GET['status_mutasi']) : '';

$where = "WHERE s.status_lulus IN ('Keluar', 'Mutasi')";
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}
if (!empty($filter_status)) {
    $where .= " AND s.status_lulus = '$filter_status'";
}

$nama_kelas_filter = "Semua Kelas";
if ($filter_kelas > 0) {
    $k_q = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $filter_kelas");
    if ($k_q->num_rows > 0) $nama_kelas_filter = $k_q->fetch_assoc()['nama_kelas'];
}

$status_filter_text = empty($filter_status) ? "Semua Status (Keluar & Mutasi)" : $filter_status;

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
    <title>Rekapitulasi Siswa Keluar / Mutasi - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; padding: 20px; color: #000; background: #fff; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 2px; display: flex; align-items: center; justify-content: space-between; }
        .kop-logo { width: 80px; height: 80px; object-fit: contain; }
        .kop-text { text-align: center; flex-grow: 1; }
        .kop-text h2 { margin: 0 0 3px 0; font-size: 14pt; text-transform: uppercase; }
        .kop-text h1 { margin: 0 0 3px 0; font-size: 18pt; text-transform: uppercase; font-weight: bold; }
        .kop-text p { margin: 0; font-size: 9pt; }
        .border-double { border-top: 1px solid #000; margin-bottom: 20px; }
        
        .title { text-align: center; margin-top: 15px; margin-bottom: 25px; font-weight: bold; font-size: 13pt; text-transform: uppercase; line-height: 1.4; }
        .subtitle { text-align: center; font-size: 11pt; margin-top: -20px; margin-bottom: 25px; font-weight: normal; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 9.5pt; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 6px 8px; vertical-align: middle; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; text-transform: uppercase; }
        
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        
        .ttd-box { width: 100%; display: flex; justify-content: flex-end; margin-top: 40px; page-break-inside: avoid; }
        .ttd { width: 230px; text-align: left; }
        .ttd p { margin: 4px 0; }
        .ttd .nama-ttd { font-weight: bold; text-decoration: underline; margin-top: 55px; }

        @media print {
            body { padding: 0; }
            .btn-print { display: none !important; }
            @page {
                size: A4;
                margin: 1.5cm 1cm 1.5cm 1cm;
            }
        }
        
        .btn-print {
            position: fixed; bottom: 20px; right: 20px;
            background: #28a745; color: white; border: none;
            padding: 10px 20px; font-size: 15px; border-radius: 50px;
            cursor: pointer; box-shadow: 0 4px 6px rgba(0,0,0,0.15);
            font-family: Arial, sans-serif;
            font-weight: bold;
            z-index: 9999;
        }
        .btn-print:hover { background: #218838; }
    </style>
</head>
<body>

    <div class="kop-surat">
        <?php if (!empty($instansi['logo']) && file_exists('uploads/' . $instansi['logo'])): ?>
            <img src="uploads/<?= htmlspecialchars($instansi['logo']) ?>" class="kop-logo" alt="Logo">
        <?php else: ?>
            <div style="width: 80px;"></div>
        <?php endif; ?>
        <div class="kop-text">
            <h2>Pemerintah Provinsi <?= htmlspecialchars($instansi['provinsi']) ?></h2>
            <h1><?= htmlspecialchars($instansi['nama_instansi']) ?></h1>
            <p>Alamat: <?= htmlspecialchars($instansi['alamat']) ?>. Kec. <?= htmlspecialchars($instansi['kecamatan'] ?? '-') ?>, Kab/Kota. <?= htmlspecialchars($instansi['kabupaten']) ?> - Kode Pos <?= htmlspecialchars($instansi['kode_pos']) ?></p>
        </div>
        <div style="width: 80px;"></div>
    </div>
    <div class="border-double"></div>

    <div class="title">REKAPITULASI DATA SISWA KELUAR / MUTASI</div>
    <div class="subtitle">Filter Kelas: <?= htmlspecialchars($nama_kelas_filter) ?> | Status: <?= htmlspecialchars($status_filter_text) ?></div>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NISN / NIS</th>
                <th width="25%">Nama Lengkap</th>
                <th width="5%">L/P</th>
                <th width="15%">Kelas Terakhir</th>
                <th width="15%">Status</th>
                <th width="12%">No HP</th>
                <th>Email</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result && $result->num_rows > 0): $no=1; while($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($row['nisn']) ?>
                    <?= !empty($row['nis']) ? '<br>('.htmlspecialchars($row['nis']).')' : '' ?>
                </td>
                <td class="fw-bold"><?= htmlspecialchars($row['nama']) ?></td>
                <td class="text-center"><?= $row['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                <td class="text-center">
                    <?= htmlspecialchars($row['nama_kelas'] ?? '-') ?>
                    <?= !empty($row['nama_jurusan']) ? '<br><small>('.htmlspecialchars($row['nama_jurusan']).')</small>' : '' ?>
                </td>
                <td class="text-center fw-bold">
                    <?= htmlspecialchars($row['status_lulus']) ?>
                </td>
                <td class="text-center"><?= htmlspecialchars($row['no_hp'] ?? '-') ?></td>
                <td><?= htmlspecialchars($row['email'] ?? '-') ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="8" class="text-center">Belum ada data siswa keluar/mutasi.</td></tr>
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
