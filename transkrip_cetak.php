<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru', 'siswa', 'orang_tua']);

if (!isset($_GET['id'])) {
    die("ID Siswa tidak ditemukan.");
}

$id = (int)$_GET['id'];

// Cek hak akses jika role siswa/orang_tua
if (in_array($_SESSION['role'], ['siswa', 'orang_tua'])) {
    $stmt = $koneksi->prepare("SELECT id FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $_SESSION['user_id']);
    $stmt->execute();
    $siswa_login = $stmt->get_result()->fetch_assoc();
    if (!$siswa_login || $siswa_login['id'] != $id) {
        die("Akses ditolak.");
    }
}

// Ambil instansi
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : null;

// Ambil data Kepala Sekolah dari instansi
$kepsek_nama = !empty($instansi['kepala_sekolah']) ? $instansi['kepala_sekolah'] : '.......................';
$kepsek_nip = !empty($instansi['nip_kepala_sekolah']) ? $instansi['nip_kepala_sekolah'] : '-';

$nama_sekolah = htmlspecialchars($instansi['nama_instansi'] ?? 'Nama Sekolah');

// Ambil data siswa
$stmt = $koneksi->prepare("
    SELECT s.*, k.nama_kelas, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    WHERE s.id = ?
");
$stmt->bind_param("i", $id);
$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

if (!$siswa) {
    die("Data Siswa tidak ditemukan.");
}

// Ambil semua nilai
$query_nilai = "
    SELECT n.*, m.nama_mapel, m.kategori 
    FROM nilai n 
    JOIN mapel m ON n.mapel_id = m.id 
    WHERE n.siswa_id = $id AND n.nilai_akhir IS NOT NULL 
    ORDER BY n.tahun_ajaran ASC, n.semester ASC, m.kategori ASC, m.nama_mapel ASC
";
$result_nilai = $koneksi->query($query_nilai);

$transkrip = [];
$mapels = [];
while ($row = $result_nilai->fetch_assoc()) {
    $periode = $row['tahun_ajaran'] . '-' . $row['semester'];
    $mapel_nama = $row['nama_mapel'];
    
    if (!in_array($periode, $transkrip)) {
        $transkrip[] = $periode;
    }
    if (!isset($mapels[$mapel_nama])) {
        $mapels[$mapel_nama] = [];
    }
    
    $mapels[$mapel_nama][$periode] = round($row['nilai_akhir']);
}

// Urutkan periode secara logis
sort($transkrip);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Transkrip Nilai - <?= htmlspecialchars($siswa['nama']) ?></title>
    <style>
        @page { size: F4 landscape; margin: 15mm; }
        body { font-family: 'Times New Roman', Times, serif; font-size: 11pt; color: #000; background: #fff; margin: 0; }
        
        .print-controls { position: fixed; top: 20px; right: 20px; background: #f8f9fa; border: 1px solid #ccc; padding: 15px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); z-index: 1000; font-family: Arial, sans-serif; }
        .print-controls button { padding: 8px 15px; background: #0d6efd; color: white; border: none; cursor: pointer; font-weight: bold; border-radius: 4px; }
        .print-controls button:hover { background: #0b5ed7; }

        .document-container { width: 100%; margin: 0 auto; background: white; box-sizing: border-box; }
        
        .kop-surat { text-align: center; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-surat h2 { margin: 0 0 5px 0; font-size: 18pt; text-transform: uppercase; }
        .kop-surat p { margin: 0; font-size: 10pt; }
        
        .judul { text-align: center; font-size: 14pt; font-weight: bold; margin-bottom: 20px; text-decoration: underline; text-transform: uppercase; }

        .biodata-table { width: 100%; margin-bottom: 20px; border: none; }
        .biodata-table td { padding: 3px 0; vertical-align: top; border: none; }
        
        .nilai-table { width: 100%; border-collapse: collapse; margin-bottom: 30px; font-size: 10pt; }
        .nilai-table th, .nilai-table td { border: 1px solid #000; padding: 6px; text-align: center; }
        .nilai-table th { background-color: #f2f2f2; font-weight: bold; }
        .nilai-table td.text-left { text-align: left; }

        .footer-area { display: flex; justify-content: space-between; margin-top: 40px; }
        .ttd-box { text-align: center; width: 250px; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; margin-top: 70px; }

        @media print {
            body { background: white; }
            .print-controls { display: none !important; }
            .document-container { box-shadow: none; }
        }
    </style>
</head>
<body>

    <div class="print-controls">
        <button onclick="window.print()">🖨️ Cetak Transkrip</button>
    </div>

    <div class="document-container">
        
        <div style="height: 20px;"></div>

        <div class="judul">TRANSKRIP NILAI AKADEMIK</div>

        <table class="biodata-table">
            <tr>
                <td width="15%">Nama Siswa</td><td width="2%">:</td><td width="45%" style="font-weight:bold; text-transform:uppercase;"><?= htmlspecialchars($siswa['nama']) ?></td>
                <td width="15%">NIS / NISN</td><td width="2%">:</td><td width="21%"><?= htmlspecialchars($siswa['nisn'] ?: '-') ?></td>
            </tr>
            <tr>
                <td>Tempat, Tgl Lahir</td><td>:</td><td><?= htmlspecialchars($siswa['tempat_lahir'] ?? '-') ?>, <?= !empty($siswa['tanggal_lahir']) ? date('d F Y', strtotime($siswa['tanggal_lahir'])) : '-' ?></td>
                <td>Program Keahlian</td><td>:</td><td style="font-weight:bold;"><?= htmlspecialchars($siswa['nama_jurusan'] ?? 'Umum') ?></td>
            </tr>
        </table>

        <?php if(empty($transkrip)): ?>
            <p style="text-align: center; font-style: italic; color: #666; margin: 40px 0;">Belum ada riwayat nilai akhir di sistem untuk siswa ini.</p>
        <?php else: ?>
            <table class="nilai-table">
                <thead>
                    <tr>
                        <th rowspan="2" width="5%">No</th>
                        <th rowspan="2" class="text-left">Mata Pelajaran</th>
                        <th colspan="<?= count($transkrip) ?>">Nilai Per Semester (Tahun Ajaran / Smt)</th>
                        <th rowspan="2" width="10%">Rata-rata Mapel</th>
                    </tr>
                    <tr>
                        <?php foreach($transkrip as $p): 
                            list($ta, $smt) = explode('-', $p);
                        ?>
                            <th><?= $ta ?><br>Smt <?= $smt ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php 
                    $no = 1;
                    $total_per_smt = array_fill_keys($transkrip, 0);
                    $count_per_smt = array_fill_keys($transkrip, 0);
                    $grand_total = 0;
                    $grand_count = 0;

                    foreach($mapels as $mapel_nama => $nilai_smt): 
                        $mapel_total = 0;
                        $mapel_count = 0;
                    ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td class="text-left"><?= htmlspecialchars($mapel_nama) ?></td>
                        
                        <?php foreach($transkrip as $p): 
                            if(isset($nilai_smt[$p])) {
                                $n = $nilai_smt[$p];
                                echo "<td>$n</td>";
                                $mapel_total += $n;
                                $mapel_count++;
                                $total_per_smt[$p] += $n;
                                $count_per_smt[$p]++;
                                $grand_total += $n;
                                $grand_count++;
                            } else {
                                echo "<td>-</td>";
                            }
                        endforeach; ?>
                        
                        <td style="font-weight:bold;">
                            <?= $mapel_count > 0 ? round($mapel_total / $mapel_count, 1) : '-' ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="2" style="text-align: right;">RATA-RATA SEMESTER</th>
                        <?php foreach($transkrip as $p): ?>
                            <th><?= $count_per_smt[$p] > 0 ? round($total_per_smt[$p] / $count_per_smt[$p], 1) : '-' ?></th>
                        <?php endforeach; ?>
                        <th style="font-size: 11pt; color: #0d6efd;">
                            <?= $grand_count > 0 ? round($grand_total / $grand_count, 1) : '-' ?>
                        </th>
                    </tr>
                </tfoot>
            </table>
        <?php endif; ?>

        <div class="footer-area">
            <div>
                <!-- Kosong untuk sisi kiri -->
            </div>
            <div class="ttd-box">
                <div><?= htmlspecialchars(!empty($instansi['kecamatan']) ? ucwords(strtolower($instansi['kecamatan'])) : '........') ?>, <?= date('d F Y') ?></div>
                <div>Kepala Sekolah,</div>
                <div class="nama"><?= htmlspecialchars($kepsek_nama) ?></div>
                <div>NIP. <?= htmlspecialchars($kepsek_nip) ?></div>
            </div>
        </div>

    </div>
</body>
</html>
