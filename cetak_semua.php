<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'bendahara', 'guru']);

$type = isset($_GET['type']) ? bersihkan_input($_GET['type']) : '';
if (empty($type)) {
    die("Tipe data tidak valid.");
}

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

$title = "";
$headers = [];
$rows = [];
$show_kop = true;

switch ($type) {
    case 'kelas':
        $title = "REKAPITULASI DATA RUANGAN KELAS";
        $headers = ['No', 'Tingkat', 'Nama Kelas', 'Program Keahlian', 'Wali Kelas'];
        $query = "SELECT k.*, j.nama_jurusan, g.nama as wali_kelas FROM kelas k LEFT JOIN jurusan j ON k.jurusan_id = j.id LEFT JOIN guru g ON k.wali_kelas_id = g.id ORDER BY k.tingkat ASC, k.nama_kelas ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['tingkat'],
                $row['nama_kelas'],
                $row['nama_jurusan'] ?: '-',
                $row['wali_kelas'] ?: '-'
            ];
        }
        break;

    case 'jurusan':
        $title = "REKAPITULASI PROGRAM KEAHLIAN / JURUSAN";
        $headers = ['No', 'Nama Jurusan', 'Keterangan'];
        $query = "SELECT * FROM jurusan ORDER BY nama_jurusan ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['nama_jurusan'],
                $row['keterangan'] ?: '-'
            ];
        }
        break;

    case 'tahun_pelajaran':
        $title = "REKAPITULASI TAHUN PELAJARAN";
        $headers = ['No', 'Tahun Pelajaran', 'Semester', 'Status'];
        $query = "SELECT * FROM tahun_pelajaran ORDER BY tahun_ajaran DESC, semester DESC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['tahun_ajaran'],
                $row['semester'] == 1 ? 'Ganjil' : 'Genap',
                $row['status']
            ];
        }
        break;

    case 'mapel':
        $title = "REKAPITULASI MATA PELAJARAN";
        $headers = ['No', 'Kode Mapel', 'Nama Mata Pelajaran', 'Guru Pengampu', 'Persentase Nilai'];
        $query = "SELECT m.*, g.nama as guru_pengampu FROM mapel m LEFT JOIN guru g ON m.guru_id = g.id ORDER BY m.nama_mapel ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $persen = "Tugas: " . $row['persen_tugas'] . "% | UH: " . ($row['persen_uh'] ?? 0) . "% | UTS: " . $row['persen_uts'] . "% | UAS: " . $row['persen_uas'] . "%";
            $rows[] = [
                $no++,
                $row['kode_mapel'],
                $row['nama_mapel'],
                $row['guru_pengampu'] ?: 'Belum Diatur',
                $persen
            ];
        }
        break;

    case 'jadwal':
        $title = "LAPORAN JADWAL PELAJARAN SEKOLAH";
        $headers = ['No', 'Hari', 'Jam Pelajaran', 'Kelas', 'Mata Pelajaran', 'Guru Pengampu'];
        $query = "SELECT j.*, m.nama_mapel, k.nama_kelas, g.nama as guru FROM jadwal j JOIN mapel m ON j.mapel_id = m.id JOIN kelas k ON j.kelas_id = k.id LEFT JOIN guru g ON j.guru_id = g.id ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.jam_mulai ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['hari'],
                substr($row['jam_mulai'], 0, 5) . " - " . substr($row['jam_selesai'], 0, 5),
                $row['nama_kelas'],
                $row['nama_mapel'],
                $row['guru'] ?: '-'
            ];
        }
        break;

    case 'ekskul':
        $title = "REKAPITULASI DATA EKSTRAKURIKULER";
        $headers = ['No', 'Nama Ekstrakurikuler', 'Guru Pembina'];
        $query = "SELECT e.*, g.nama as pembina FROM ekskul e LEFT JOIN guru g ON e.pembina_id = g.id ORDER BY e.nama_ekskul ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['nama_ekskul'],
                $row['pembina'] ?: 'Belum Diatur'
            ];
        }
        break;

    case 'sarpras':
        $title = "LAPORAN INVENTARIS SARANA & PRASARANA";
        $headers = ['No', 'Kode Barang', 'Nama Barang', 'Kategori', 'Jumlah', 'Baik', 'R. Ringan', 'R. Berat', 'Lokasi', 'Tgl Perolehan'];
        $query = "SELECT * FROM sarpras ORDER BY nama_barang ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['kode_barang'],
                $row['nama_barang'],
                $row['kategori'],
                $row['jumlah'],
                $row['baik'],
                $row['rusak_ringan'],
                $row['rusak_berat'],
                $row['lokasi'],
                $row['tanggal_perolehan'] ?: '-'
            ];
        }
        break;

    case 'keuangan':
        $filter_bulan = !empty($_GET['bulan']) ? $_GET['bulan'] : date('m');
        $filter_tahun = !empty($_GET['tahun']) ? $_GET['tahun'] : date('Y');
        $bulan_names = [
            '01' => 'Januari', '02' => 'Februari', '03' => 'Maret', '04' => 'April', 
            '05' => 'Mei', '06' => 'Juni', '07' => 'Juli', '08' => 'Agustus', 
            '09' => 'September', '10' => 'Oktober', '11' => 'November', '12' => 'Desember'
        ];
        $nama_bulan = $bulan_names[$filter_bulan] ?? $filter_bulan;

        $role = $_SESSION['role'];
        $user_id = $_SESSION['user_id'];
        
        $title = "LAPORAN PEMBELANJAAN (NOTA)\nPERIODE: " . strtoupper($nama_bulan) . " " . $filter_tahun;
        
        if ($role == 'guru') {
            $headers = ['No', 'Tanggal', 'Nama Barang', 'Jumlah', 'Nominal (Rp)', 'Tempat Belanja', 'Orang Berkaitan'];
            $query = "SELECT * FROM keuangan WHERE user_id = $user_id AND MONTH(tanggal) = '$filter_bulan' AND YEAR(tanggal) = '$filter_tahun' ORDER BY tanggal ASC, id ASC";
            $res = $koneksi->query($query);
            $no = 1;
            while ($row = $res->fetch_assoc()) {
                $rows[] = [
                    $no++,
                    date('d/m/Y', strtotime($row['tanggal'])),
                    $row['nama_barang'],
                    $row['jumlah_barang'],
                    number_format($row['nominal'], 0, ',', '.'),
                    $row['tempat_belanja'] ?: '-',
                    $row['orang_berkaitan']
                ];
            }
        } else {
            $headers = ['No', 'Tanggal', 'Nama Barang', 'Jumlah', 'Nominal (Rp)', 'Tempat Belanja', 'Orang Berkaitan', 'Penginput'];
            $query = "SELECT k.*, u.nama_lengkap as penginput FROM keuangan k LEFT JOIN users u ON k.user_id = u.id WHERE MONTH(k.tanggal) = '$filter_bulan' AND YEAR(k.tanggal) = '$filter_tahun' ORDER BY k.tanggal ASC, k.id ASC";
            $res = $koneksi->query($query);
            $no = 1;
            while ($row = $res->fetch_assoc()) {
                $rows[] = [
                    $no++,
                    date('d/m/Y', strtotime($row['tanggal'])),
                    $row['nama_barang'],
                    $row['jumlah_barang'],
                    number_format($row['nominal'], 0, ',', '.'),
                    $row['tempat_belanja'] ?: '-',
                    $row['orang_berkaitan'],
                    $row['penginput'] ?: '-'
                ];
            }
        }
        break;

    case 'users':
        cek_akses(['admin']);
        $tab = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';
        if ($tab == 'siswa') {
            $where_role = "role = 'siswa'";
            $title = "LAPORAN MANAJEMEN PENGGUNA - SISWA";
        } elseif ($tab == 'orang_tua') {
            $where_role = "role = 'orang_tua'";
            $title = "LAPORAN MANAJEMEN PENGGUNA - ORANG TUA";
        } else {
            $where_role = "role IN ('admin', 'kepsek', 'kurikulum', 'bendahara', 'guru', 'tendik', 'waka')";
            $title = "LAPORAN MANAJEMEN PENGGUNA\nPENDIDIK & TENAGA KEPENDIDIKAN (GTK)";
        }
        
        $headers = ['No', 'Nama Lengkap', 'Username', 'Peran / Hak Akses'];
        $query = "SELECT * FROM users WHERE $where_role ORDER BY role ASC, nama_lengkap ASC";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $rows[] = [
                $no++,
                $row['nama_lengkap'],
                $row['username'],
                strtoupper(str_replace('_', ' ', $row['role']))
            ];
        }
        break;

    default:
        die("Tipe data cetak tidak didukung.");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= str_replace("\n", " - ", $title) ?> - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <style>
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; padding: 20px; color: #000; background: #fff; }
        .kop-surat { width: 100%; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 2px; display: flex; align-items: center; justify-content: space-between; }
        .kop-logo { width: 80px; height: 80px; object-fit: contain; }
        .kop-text { text-align: center; flex-grow: 1; }
        .kop-text h2 { margin: 0 0 3px 0; font-size: 14pt; text-transform: uppercase; }
        .kop-text h1 { margin: 0 0 3px 0; font-size: 18pt; text-transform: uppercase; font-weight: bold; }
        .kop-text p { margin: 0; font-size: 9pt; }
        .border-double { border-top: 1px solid #000; margin-bottom: 20px; }
        
        .title { text-align: center; margin-top: 15px; margin-bottom: 25px; font-weight: bold; font-size: 13pt; text-transform: uppercase; line-height: 1.4; white-space: pre-line; }

        table.data-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 9.5pt; }
        table.data-table th, table.data-table td { border: 1px solid #000; padding: 6px 6px; vertical-align: middle; }
        table.data-table th { background-color: #f2f2f2; text-align: center; font-weight: bold; text-transform: uppercase; }
        
        .text-center { text-align: center; }
        .text-right { text-align: right; }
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

    <?php if ($show_kop): ?>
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
    <?php endif; ?>

    <div class="title"><?= $title ?></div>

    <table class="data-table">
        <thead>
            <tr>
                <?php foreach ($headers as $header): ?>
                    <th><?= htmlspecialchars($header) ?></th>
                <?php endforeach; ?>
            </tr>
        </thead>
        <tbody>
            <?php if (count($rows) > 0): ?>
                <?php foreach ($rows as $row): ?>
                    <tr>
                        <?php foreach ($row as $idx => $cell): ?>
                            <td class="<?= $idx === 0 || ($type === 'kelas' && $idx === 1) || ($type === 'tahun_pelajaran' && ($idx === 2 || $idx === 3)) || ($type === 'mapel' && $idx === 1) || ($type === 'jadwal' && ($idx === 1 || $idx === 2 || $idx === 3)) || ($type === 'sarpras' && ($idx === 1 || $idx === 4 || $idx === 5 || $idx === 6 || $idx === 7 || $idx === 9)) || ($type === 'keuangan' && ($idx === 1 || $idx === 3 || $idx === 4)) || ($type === 'users' && $idx === 3) ? 'text-center' : '' ?> <?= $type === 'keuangan' && $idx === 4 ? 'text-right' : '' ?>">
                                <?= htmlspecialchars($cell) ?>
                            </td>
                        <?php endforeach; ?>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="<?= count($headers) ?>" class="text-center text-muted">Belum ada data tersedia.</td>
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
