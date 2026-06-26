<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

if (!isset($_GET['id'])) {
    die("ID Guru tidak ditemukan.");
}

$id = (int)$_GET['id'];

// Pastikan guru hanya bisa mencetak biodata mereka sendiri
if ($_SESSION['role'] == 'guru') {
    $stmt = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $guru_login = $stmt->get_result()->fetch_assoc();
    
    if (!$guru_login || $guru_login['id'] != $id) {
        die("Anda tidak memiliki akses untuk mencetak data ini.");
    }
}

$stmt = $koneksi->prepare("SELECT * FROM guru WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$guru = $stmt->get_result()->fetch_assoc();

if (!$guru) {
    die("Data Guru tidak ditemukan.");
}

// Ambil instansi
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : null;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Biodata - <?= htmlspecialchars($guru['nama']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 12pt; line-height: 1.5; color: #000; background: #fff; margin: 0; padding: 20px; }
        .kop-surat { display: flex; align-items: center; justify-content: center; border-bottom: 3px solid #000; padding-bottom: 15px; margin-bottom: 20px; text-align: center; }
        .kop-surat img { width: 80px; height: 80px; margin-right: 20px; }
        .kop-text h1 { font-size: 16pt; margin: 0; text-transform: uppercase; }
        .kop-text h2 { font-size: 18pt; margin: 0; font-weight: bold; text-transform: uppercase; }
        .kop-text p { font-size: 11pt; margin: 0; }
        .judul { text-align: center; font-size: 14pt; font-weight: bold; margin-bottom: 20px; text-decoration: underline; text-transform: uppercase; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        table td { padding: 5px; vertical-align: top; }
        .col-label { width: 25%; font-weight: bold; }
        .col-colon { width: 3%; text-align: center; }
        .col-value { width: 72%; }
        .foto-box { width: 3cm; height: 4cm; border: 1px solid #000; text-align: center; line-height: 4cm; float: right; margin-left: 20px; margin-bottom: 20px; background-size: cover; background-position: center; }
        .ttd-box { width: 100%; margin-top: 50px; text-align: right; }
        .ttd-box .tanggal { margin-bottom: 70px; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; }
        @media print {
            body { padding: 0; margin: 1cm; }
            button { display: none; }
        }
        .btn-print { margin-bottom: 20px; padding: 10px 20px; background: #007bff; color: white; border: none; cursor: pointer; border-radius: 5px; font-weight: bold; }
    </style>
</head>
<body>

    <button class="btn-print" onclick="window.print()">Cetak Biodata</button>

    <div style="height: 20px;"></div>

    <div class="judul">BIODATA TENAGA PENDIDIK / KEPENDIDIKAN</div>

    <div class="foto-box" style="background-image: url('uploads/guru/<?= $guru['photo'] ? htmlspecialchars($guru['photo']) : 'default.jpg' ?>');">
        <?php if(!$guru['photo']) echo "Pas Foto<br>3x4"; ?>
    </div>

    <table>
        <tr>
            <td class="col-label">Nama Lengkap</td><td class="col-colon">:</td><td class="col-value fw-bold"><?= htmlspecialchars($guru['nama'] ?? '') ?></td>
        </tr>
        <tr>
            <td class="col-label">NIP / NUPTK</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['nip'] ?: ($guru['nuptk'] ?? '-')) ?></td>
        </tr>
        <tr>
            <td class="col-label">NIK</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['nik'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Jenis Kelamin</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['jenis_kelamin'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Tempat, Tgl Lahir</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['tempat_lahir'] ?? '') ?>, <?= !empty($guru['tanggal_lahir']) ? date('d-m-Y', strtotime($guru['tanggal_lahir'])) : '-' ?></td>
        </tr>
        <tr>
            <td class="col-label">Agama</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['agama'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Status Kepegawaian</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['status_pegawai'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Jenis PTK</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['jenis_gtk'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Jabatan</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['jabatan'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Pendidikan Terakhir</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['pendidikan_terakhir'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Nama Universitas</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['nama_universitas'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Tahun Masuk</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['tahun_masuk'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Status Perkawinan</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['status_perkawinan'] ?: '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Jumlah Anak</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['jumlah_anak'] ?? '0') ?></td>
        </tr>
        <tr>
            <td class="col-label">Suami / Istri</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['nama_pasangan'] ?: '-') ?> <?= !empty($guru['no_hp_pasangan']) ? '(HP: '.htmlspecialchars($guru['no_hp_pasangan']).')' : '' ?></td>
        </tr>
        <tr>
            <td class="col-label">Berkas Lampiran</td><td class="col-colon">:</td><td class="col-value">
                SK Pengangkatan Pertama: <?= !empty($guru['doc_sk_pertama']) ? 'Ada' : 'Belum Lengkap' ?>; 
                Buku Rekening: <?= !empty($guru['doc_buku_rekening']) ? 'Ada' : 'Belum Lengkap' ?>; 
                NPWP: <?= !empty($guru['doc_npwp']) ? 'Ada' : 'Belum Lengkap' ?>
            </td>
        </tr>
        <tr>
            <td class="col-label">Alamat Lengkap</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['alamat'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">No. Telepon / HP</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['no_hp'] ?? '-') ?></td>
        </tr>
        <tr>
            <td class="col-label">Email</td><td class="col-colon">:</td><td class="col-value"><?= htmlspecialchars($guru['email'] ?? '-') ?></td>
        </tr>
    </table>

    <div class="ttd-box">
        <div class="tanggal"><?= htmlspecialchars(!empty($instansi['kecamatan']) ? ucwords(strtolower($instansi['kecamatan'])) : ($instansi['nama_instansi'] ?? 'Sekolah')) ?>, <?= date('d F Y') ?></div>
        <div class="nama"><?= htmlspecialchars($guru['nama']) ?></div>
        <div>NIP. <?= htmlspecialchars($guru['nip'] ?: '-') ?></div>
    </div>

</body>
</html>
