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

$query = "SELECT * FROM guru ORDER BY nama ASC";
$result = $koneksi->query($query);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Data Guru & Tendik - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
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

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 11pt; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 6px 8px; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; }
        
        .text-center { text-align: center; }
        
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

    <div class="title">REKAPITULASI DATA GURU DAN TENAGA KEPENDIDIKAN</div>

    <table class="data-table">
        <thead>
            <tr>
                <th width="5%">No</th>
                <th width="15%">NIP / NUPTK</th>
                <th width="25%">Nama Lengkap</th>
                <th width="15%">Jenis PTK</th>
                <th width="8%">L/P</th>
                <th width="15%">Pendidikan</th>
                <th width="17%">No HP</th>
            </tr>
        </thead>
        <tbody>
            <?php if($result->num_rows > 0): $no=1; while($row = $result->fetch_assoc()): ?>
            <tr>
                <td class="text-center"><?= $no++ ?></td>
                <td class="text-center"><?= htmlspecialchars($row['nip'] ?: '-') ?></td>
                <td><?= htmlspecialchars($row['nama']) ?></td>
                <td class="text-center"><?= htmlspecialchars($row['jenis_gtk'] ?? '-') ?></td>
                <td class="text-center"><?= $row['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P' ?></td>
                <td class="text-center"><?= htmlspecialchars($row['pendidikan_terakhir'] ?? '-') ?></td>
                <td class="text-center"><?= htmlspecialchars($row['no_hp'] ?? '-') ?></td>
            </tr>
            <?php endwhile; else: ?>
            <tr><td colspan="7" class="text-center">Belum ada data guru.</td></tr>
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
