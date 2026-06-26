<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);

$siswa_ids_raw = isset($_GET['siswa_ids']) ? $_GET['siswa_ids'] : '';
$semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
$tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$kelas_id_get = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;

if (empty($siswa_ids_raw)) {
    die("Tidak ada siswa yang dipilih untuk dicetak.");
}

// Clean and convert to array of IDs
$siswa_ids = array_filter(array_map('intval', explode(',', $siswa_ids_raw)));
if (empty($siswa_ids)) {
    die("Daftar ID Siswa tidak valid.");
}

$role = $_SESSION['role'];
$user_id = $_SESSION['user_id'];

if ($role == 'guru') {
    $g_res = $koneksi->query("SELECT id FROM guru WHERE user_id = $user_id");
    $guru_id = $g_res && $g_res->num_rows > 0 ? $g_res->fetch_assoc()['id'] : 0;
    
    // Get all class IDs for students being printed
    $siswa_ids_placeholders = implode(',', $siswa_ids);
    $classes_res = $koneksi->query("SELECT DISTINCT kelas_id FROM siswa WHERE id IN ($siswa_ids_placeholders)");
    $student_class_ids = [];
    if ($classes_res) {
        while ($c_row = $classes_res->fetch_assoc()) {
            $student_class_ids[] = (int)$c_row['kelas_id'];
        }
    }
    
    if (empty($student_class_ids)) {
        die("Akses Ditolak: Data siswa tidak ditemukan.");
    }
    
    // Check that ALL distinct class IDs belong to this wali kelas
    $student_class_ids_str = implode(',', $student_class_ids);
    $cek_wali = $koneksi->query("SELECT COUNT(*) as count FROM kelas WHERE id IN ($student_class_ids_str) AND wali_kelas_id = $guru_id");
    $wali_count = $cek_wali ? (int)$cek_wali->fetch_assoc()['count'] : 0;
    
    if ($wali_count < count($student_class_ids)) {
        die("Akses Ditolak: Anda hanya dapat mencetak rapor massal untuk kelas yang Anda ampu sebagai Wali Kelas.");
    }
}

// Fetch Profil Instansi
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res && $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : [
    'nama_instansi' => 'SMS (School Management System)',
    'logo' => '',
    'alamat' => '-',
    'kecamatan' => 'Salem',
    'kabupaten' => 'Brebes',
    'kepala_sekolah' => '-',
    'nip_kepala_sekolah' => '-'
];

// Helpers
if (!function_exists('get_fase_dari_tingkat')) {
    function get_fase_dari_tingkat($tingkat) {
        if ($tingkat >= 1 && $tingkat <= 2) return 'A';
        if ($tingkat >= 3 && $tingkat <= 4) return 'B';
        if ($tingkat >= 5 && $tingkat <= 6) return 'C';
        if ($tingkat >= 7 && $tingkat <= 9) return 'D';
        if ($tingkat == 10) return 'E';
        if ($tingkat >= 11 && $tingkat <= 12) return 'F';
        return '-';
    }
}
if (!function_exists('format_tanggal_indonesia')) {
    function format_tanggal_indonesia($date_str) {
        if (empty($date_str) || $date_str == '0000-00-00') return '...................';
        $months = [
            1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        $time = strtotime($date_str);
        $day = date('j', $time);
        $month = $months[(int)date('n', $time)];
        $year = date('Y', $time);
        return "$day $month $year";
    }
}

// Fetch report card date for the selected year from tahun_pelajaran
$tanggal_rapor = null;
$tp_res = $koneksi->query("SELECT tanggal_rapor_1, tanggal_rapor_2 FROM tahun_pelajaran WHERE tahun_ajaran = '$tahun_ajaran' LIMIT 1");
if ($tp_res && $tp = $tp_res->fetch_assoc()) {
    $tanggal_rapor = ($semester == 1) ? $tp['tanggal_rapor_1'] : $tp['tanggal_rapor_2'];
}
$tempat_rapor = $instansi['kecamatan'] ?? ($instansi['kabupaten'] ?? 'Salem');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cetak Rapor Massal - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        @page {
            size: A4;
            margin: 0;
        }
        body {
            background: #f4f6f9 !important; /* Soft grey background for screen preview */
            color: black !important;
            font-size: 11pt !important;
            font-family: 'Times New Roman', Times, serif !important;
        }
        .rapor-wrapper {
            position: relative;
            background: white;
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            margin: 30px auto;
            max-width: 210mm;
            min-height: 297mm;
            padding: 20px;
            box-sizing: border-box;
        }
        .table-print-style {
            width: 100% !important;
            border-collapse: collapse !important;
            border: 1px solid #000 !important;
            margin-bottom: 15px !important;
        }
        .table-print-style th, .table-print-style td {
            border: 1px solid #000 !important;
            padding: 6px 8px !important;
            background-color: transparent !important;
            color: #000 !important;
        }
        @media print {
            @page {
                size: A4;
                margin: 0;
            }
            html, body {
                background: white !important;
                padding: 0 !important;
                margin: 0 !important;
            }
            .rapor-wrapper {
                page-break-after: always;
                box-shadow: none;
                margin: 0;
                padding: 15mm;
                max-width: none;
                height: 297mm;
                max-height: 297mm;
                overflow: hidden;
                box-sizing: border-box;
            }
            .rapor-wrapper:last-child {
                page-break-after: avoid;
            }
            .btn-print {
                display: none !important;
            }
        }
        .btn-print {
            position: fixed;
            bottom: 20px;
            right: 20px;
            z-index: 9999;
            background: #28a745;
            color: white;
            border: none;
            padding: 10px 20px;
            font-size: 16px;
            border-radius: 50px;
            cursor: pointer;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        }
    </style>
</head>
<body>

<button class="btn-print" onclick="window.print()"><i class="fas fa-print me-1"></i> Cetak Rapor</button>

<?php
foreach ($siswa_ids as $siswa_id) {
    // 1. Fetch siswa
    $nilais = [];
    $siswa_stmt = $koneksi->query("SELECT * FROM siswa WHERE id = $siswa_id");
    if ($siswa_stmt->num_rows == 0) continue;
    $siswa = $siswa_stmt->fetch_assoc();
    
    // 2. Determine kelas_id
    $cur_kelas_id = ($kelas_id_get > 0) ? $kelas_id_get : $siswa['kelas_id'];
    
    // 3. Fetch info kelas
    $k_stmt = $koneksi->query("SELECT * FROM kelas WHERE id = " . ($cur_kelas_id ?: 0));
    $kelas = $k_stmt->num_rows > 0 ? $k_stmt->fetch_assoc() : ['nama_kelas' => 'Belum Diatur', 'tingkat' => 0];
    
    // 4. Fetch KHS/Grades
    $query_nilai = "
        SELECT 
            m.id as mapel_id, 
            m.nama_mapel, 
            m.kategori, 
            m.no_urut, 
            g.nama as guru_pengampu,
            n.*
        FROM mapel m
        JOIN mapel_kelas mk ON m.id = mk.mapel_id
        LEFT JOIN guru g ON m.guru_id = g.id
        LEFT JOIN nilai n ON m.id = n.mapel_id 
            AND n.siswa_id = $siswa_id 
            AND n.kelas_id = $cur_kelas_id 
            AND n.semester = $semester 
            AND n.tahun_ajaran = '$tahun_ajaran'
        WHERE mk.kelas_id = $cur_kelas_id
        ORDER BY m.no_urut ASC, m.nama_mapel ASC
    ";
    $res_nilai = $koneksi->query($query_nilai);
    if ($res_nilai) {
        while ($row = $res_nilai->fetch_assoc()) {
            $nilais[] = $row;
        }
    }
    
    $intrakurikuler = [];
    $kokurikuler = [];
    foreach ($nilais as $n) {
        if (strtolower($n['kategori'] ?? '') === 'kokurikuler') {
            $kokurikuler[] = $n;
        } else {
            $intrakurikuler[] = $n;
        }
    }
    
    // 5. Fetch ekskul
    $ekskul_nilais = [];
    $ekskul_query = "
        SELECT en.*, e.nama_ekskul 
        FROM ekskul_nilai en
        JOIN ekskul e ON en.ekskul_id = e.id
        WHERE en.siswa_id = $siswa_id AND en.semester = $semester AND en.tahun_ajaran = '$tahun_ajaran'
        ORDER BY e.nama_ekskul ASC
    ";
    $ekskul_res = $koneksi->query($ekskul_query);
    if ($ekskul_res) {
        while ($row = $ekskul_res->fetch_assoc()) {
            $ekskul_nilais[] = $row;
        }
    }
    
    // 6. Fetch Catatan Wali Kelas & Kokurikuler
    $catatan_wali = '';
    $catatan_kokurikuler = '';
    $cw_stmt = $koneksi->prepare("SELECT catatan, catatan_kokurikuler FROM catatan_wali WHERE siswa_id = ? AND kelas_id = ? AND semester = ? AND tahun_ajaran = ?");
    $cw_stmt->bind_param("iiis", $siswa_id, $cur_kelas_id, $semester, $tahun_ajaran);
    $cw_stmt->execute();
    $cw_res = $cw_stmt->get_result()->fetch_assoc();
    if ($cw_res) {
        $catatan_wali = $cw_res['catatan'];
        $catatan_kokurikuler = $cw_res['catatan_kokurikuler'];
    }

    // Tentukan status kenaikan / kelulusan secara dinamis dari data siswa
    $status_kenaikan = null;
    $kelas_tujuan_nama = '';

    if ($siswa['status_lulus'] == 'Lulus') {
        $status_kenaikan = 'Lulus';
    } elseif ($siswa['status_lulus'] == 'Tidak Lulus') {
        $status_kenaikan = 'Tidak Lulus';
    } else {
        // Jika siswa masih aktif, cek apakah kelasnya sekarang berbeda dengan kelas rapor ini
        $current_kelas_id = $siswa['kelas_id'];
        if ($current_kelas_id > 0 && $current_kelas_id != $cur_kelas_id) {
            $curr_k_res = $koneksi->query("SELECT nama_kelas, tingkat FROM kelas WHERE id = $current_kelas_id");
            $curr_k = $curr_k_res ? $curr_k_res->fetch_assoc() : null;
            
            $rapor_k_res = $koneksi->query("SELECT tingkat FROM kelas WHERE id = $cur_kelas_id");
            $rapor_k = $rapor_k_res ? $rapor_k_res->fetch_assoc() : null;
            
            if ($curr_k && $rapor_k && $curr_k['tingkat'] > $rapor_k['tingkat']) {
                $status_kenaikan = 'Naik';
                $kelas_tujuan_nama = $curr_k['nama_kelas'];
            }
        }
    }
    
    // 7. Fetch info wali kelas
    $nama_wali = '-';
    $nip_wali = '-';
    if (!empty($cur_kelas_id)) {
        $wk_res = $koneksi->query("
            SELECT g.nama as nama_wali, g.nip as nip_wali 
            FROM kelas k 
            LEFT JOIN guru g ON k.wali_kelas_id = g.id 
            WHERE k.id = $cur_kelas_id
        ");
        if ($wk_res && $wk = $wk_res->fetch_assoc()) {
            $nama_wali = $wk['nama_wali'] ?? '-';
            $nip_wali = $wk['nip_wali'] ?? '-';
        }
    }
    
    // 8. Hitung Kehadiran dari database catatan_wali
    $sakit = 0;
    $izin = 0;
    $alpa = 0;
    $abs_res = $koneksi->query("
        SELECT sakit, izin, alpa 
        FROM catatan_wali 
        WHERE siswa_id = $siswa_id AND kelas_id = $cur_kelas_id AND semester = $semester AND tahun_ajaran = '$tahun_ajaran'
    ");
    if ($abs_res && $abs = $abs_res->fetch_assoc()) {
        $sakit = $abs['sakit'] ?? 0;
        $izin = $abs['izin'] ?? 0;
        $alpa = $abs['alpa'] ?? 0;
    }
    ?>
    <div class="rapor-wrapper">
        <!-- Header & Biodata Cetak KHS -->
        <div class="mb-4" style="font-family: 'Times New Roman', Times, serif;">
            <table class="table-metadata" style="width: 100%; border: none; font-size: 11pt; margin-bottom: 10px;">
                <tr>
                    <td width="15%" style="padding: 2px 0;">Nama Murid</td>
                    <td width="2%" style="padding: 2px 0;">:</td>
                    <td width="43%" style="padding: 2px 0; font-weight: bold;"><?= htmlspecialchars(strtoupper($siswa['nama'])) ?></td>
                    <td width="15%" style="padding: 2px 0; padding-left: 20px;">Kelas</td>
                    <td width="2%" style="padding: 2px 0;">:</td>
                    <td width="23%" style="padding: 2px 0;"><?= htmlspecialchars($kelas['nama_kelas']) ?></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">NIS/NISN</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($siswa['nis'] ?: '-') ?> / <?= htmlspecialchars($siswa['nisn'] ?: '-') ?></td>
                    <td style="padding: 2px 0; padding-left: 20px;">Fase</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($instansi['fase'] ?: get_fase_dari_tingkat($kelas['tingkat'])) ?></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Sekolah</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0; font-weight: bold;"><?= htmlspecialchars(strtoupper($instansi['nama_instansi'])) ?></td>
                    <td style="padding: 2px 0; padding-left: 20px;">Semester</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= $semester ?></td>
                </tr>
                <tr>
                    <td style="padding: 2px 0;">Alamat</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($instansi['alamat']) ?></td>
                    <td style="padding: 2px 0; padding-left: 20px;">Tahun Ajaran</td>
                    <td style="padding: 2px 0;">:</td>
                    <td style="padding: 2px 0;"><?= htmlspecialchars($tahun_ajaran) ?></td>
                </tr>
            </table>
            <hr style="border: 1px solid #000; opacity: 1; margin: 10px 0 15px 0;">
            <div class="text-center mb-3">
                <h5 class="fw-bold mb-0 text-dark" style="font-size: 14pt; letter-spacing: 1px;">LAPORAN HASIL BELAJAR</h5>
            </div>
        </div>

        <!-- Tabel Nilai -->
        <table class="table-print-style">
            <thead class="table-light">
                <tr>
                    <th width="5%" class="text-center" style="font-weight: bold;">No</th>
                    <th style="font-weight: bold;">Mata Pelajaran</th>
                    <th width="15%" class="text-center" style="font-weight: bold;">Nilai Akhir</th>
                    <th width="45%" style="font-weight: bold;">Capaian Kompetensi</th>
                </tr>
            </thead>
            <tbody>
                <!-- Intrakurikuler header -->
                <?php if(count($intrakurikuler) > 0): $no=1; foreach($intrakurikuler as $n): ?>
                <tr>
                    <td class="text-center"><?= $no++ ?></td>
                    <td><span class="fw-bold d-block"><?= htmlspecialchars($n['nama_mapel']) ?></span></td>
                    <td class="text-center">
                        <h5 class="mb-0 fw-bold" style="font-size: 11pt;"><?= $n['nilai_akhir'] !== NULL ? number_format($n['nilai_akhir'], 0) : '-' ?></h5>
                    </td>
                    <td class="small" style="font-size: 10pt; line-height: 1.3;">
                        <?php 
                        $capaian = [];
                        if (!empty($n['catatan_tercapai'])) {
                            $capaian[] = $n['catatan_tercapai'];
                        }
                        if (!empty($n['catatan_belum_tercapai'])) {
                            $capaian[] = $n['catatan_belum_tercapai'];
                        }
                        echo htmlspecialchars(implode('. ', $capaian) ?: '-');
                        ?>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="4" class="text-center text-muted py-4">Belum ada nilai intrakurikuler yang diinputkan untuk semester ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Kokurikuler -->
        <div style="font-family: 'Times New Roman', Times, serif; font-size: 11pt; margin-top: 15px;">
            <table class="table-print-style" style="width: 100%;">
                <thead>
                    <tr class="table-light">
                        <th class="fw-bold text-center" style="font-weight: bold; padding: 6px 10px;">Kokurikuler</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="height: 90px; padding: 10px; vertical-align: top; font-style: italic; font-size: 10pt; line-height: 1.4;">
                            <?= !empty($catatan_kokurikuler) ? nl2br(htmlspecialchars($catatan_kokurikuler)) : 'Belum ada catatan kokurikuler.' ?>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Penilaian Ekskul -->
        <div style="font-family: 'Times New Roman', Times, serif; font-size: 11pt; font-weight: bold; margin-top: 15px; margin-bottom: 5px;">
            Ekstrakurikuler
        </div>
        <table class="table-print-style">
            <thead class="table-light">
                <tr>
                    <th width="5%" class="text-center" style="font-weight: bold;">No</th>
                    <th width="45%" style="font-weight: bold;">Kegiatan Ekstrakurikuler</th>
                    <th width="50%" style="font-weight: bold;">Keterangan</th>
                </tr>
            </thead>
            <tbody>
                <?php if(count($ekskul_nilais) > 0): $no_ekskul=1; foreach($ekskul_nilais as $en): ?>
                <tr>
                    <td class="text-center"><?= $no_ekskul++ ?></td>
                    <td class="fw-bold"><?= htmlspecialchars($en['nama_ekskul']) ?></td>
                    <td style="font-size: 10pt;">
                        Melaksanakan kegiatan dengan predikat <strong><?= htmlspecialchars($en['nilai']) ?></strong>. <?= htmlspecialchars($en['catatan_pembina'] ?: '-') ?>
                    </td>
                </tr>
                <?php endforeach; else: ?>
                <tr><td colspan="3" class="text-center text-muted py-3">Belum ada penilaian ekstrakurikuler untuk semester ini.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>

        <!-- Kehadiran & Catatan Wali (Side-by-Side) -->
        <div class="row mt-3" style="font-family: 'Times New Roman', Times, serif;">
            <!-- Kehadiran -->
            <div class="col-5">
                <table class="table-print-style text-center align-middle" style="margin-bottom: 0 !important;">
                    <thead>
                        <tr class="table-light">
                            <th colspan="3" class="fw-bold text-center" style="font-weight: bold;">Kehadiran</th>
                        </tr>
                    </thead>
                    <tbody class="text-start">
                        <tr>
                            <td width="60%" style="padding: 6px 10px; white-space: nowrap;">Sakit</td>
                            <td width="5%" style="padding: 6px 0;" class="text-center">:</td>
                            <td width="35%" style="padding: 6px 10px;" class="text-center"><?= $sakit ?> hari</td>
                        </tr>
                        <tr>
                            <td style="padding: 6px 10px; white-space: nowrap;">Izin</td>
                            <td style="padding: 6px 0;" class="text-center">:</td>
                            <td class="text-center" style="padding: 6px 10px;"><?= $izin ?> hari</td>
                        </tr>
                        <tr>
                            <td style="padding: 6px 10px; white-space: nowrap;">Tanpa Keterangan</td>
                            <td style="padding: 6px 0;" class="text-center">:</td>
                            <td class="text-center" style="padding: 6px 10px;"><?= $alpa ?> hari</td>
                        </tr>
                    </tbody>
                </table>
            </div>
            
            <!-- Catatan Wali Kelas -->
            <div class="col-7">
                <table class="table-print-style" style="height: 100%; margin-bottom: 0 !important;">
                    <thead>
                        <tr class="table-light">
                            <th class="fw-bold text-center" style="font-weight: bold;">Catatan Wali Kelas</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td style="height: 65px; padding: 10px; vertical-align: top; font-style: italic; font-size: 10pt; line-height: 1.4;">
                                <?= !empty($catatan_wali) ? nl2br(htmlspecialchars($catatan_wali)) : 'Belum ada catatan dari Wali Kelas.' ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Keterangan Kenaikan Kelas (Semester 2 Only) -->
        <?php if ($semester == 2): ?>
            <div class="mt-3" style="font-family: 'Times New Roman', Times, serif;">
                <table class="table-print-style" style="margin-bottom: 0 !important;">
                    <tbody>
                        <tr>
                            <td style="padding: 10px 12px; font-weight: bold; font-size: 11pt;" class="text-center">
                                <?php
                                $status_str = 'Keterangan Kenaikan Kelas : ';
                                if (($status_kenaikan ?? '') == 'Naik' && !empty($kelas_tujuan_nama)) {
                                    $status_str .= 'Naik ke kelas <strong style="text-decoration: underline;">' . htmlspecialchars($kelas_tujuan_nama) . '</strong>';
                                } elseif (($status_kenaikan ?? '') == 'Tinggal') {
                                    $status_str .= 'Tinggal di kelas <strong style="text-decoration: underline;">' . htmlspecialchars($kelas['nama_kelas']) . '</strong>';
                                } elseif (($status_kenaikan ?? '') == 'Lulus') {
                                    $status_str .= 'Dinyatakan <strong style="text-decoration: underline;">Lulus</strong>';
                                } elseif (($status_kenaikan ?? '') == 'Tidak Lulus') {
                                    $status_str .= 'Dinyatakan <strong style="text-decoration: underline;">Tidak Lulus</strong>';
                                } else {
                                    $status_str .= 'Naik / Tidak Naik ke kelas ......................';
                                }
                                echo $status_str;
                                ?>
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>

        <!-- Tanggapan Orang Tua -->
        <div class="mt-3" style="font-family: 'Times New Roman', Times, serif;">
            <table class="table-print-style" style="margin-bottom: 0 !important;">
                <thead>
                    <tr class="table-light">
                        <th class="fw-bold text-center" style="font-weight: bold; padding: 6px 10px;">Tanggapan Orang Tua/Wali Murid</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td style="height: 60px;"></td>
                    </tr>
                </tbody>
            </table>
        </div>

        <!-- Tanda Tangan & Tanggal -->
        <div class="mt-3" style="font-family: 'Times New Roman', Times, serif; font-size: 11pt;">
            <div class="row text-center">
                <div class="col-4">
                    <div>&nbsp;</div>
                    <div>Orang Tua/Wali Murid</div>
                    <div style="margin-top: 50px;" class="fw-bold">....................................</div>
                </div>
                <div class="col-4">
                    <div>&nbsp;</div>
                    <div>Wali Kelas</div>
                    <div style="margin-top: 50px;" class="fw-bold text-decoration-underline"><?= htmlspecialchars($nama_wali) ?></div>
                    <div class="small">NIP. <?= htmlspecialchars($nip_wali ?: '-') ?></div>
                </div>
                <div class="col-4">
                    <div><?= htmlspecialchars($tempat_rapor) ?>, <?= format_tanggal_indonesia($tanggal_rapor) ?></div>
                    <div>Kepala Sekolah</div>
                    <div style="margin-top: 50px;" class="fw-bold text-decoration-underline"><?= htmlspecialchars($instansi['kepala_sekolah']) ?></div>
                    <div class="small">NIP. <?= htmlspecialchars($instansi['nip_kepala_sekolah'] ?: '-') ?></div>
                </div>
            </div>
        </div>
    </div>
<?php } ?>

<script>
window.addEventListener('DOMContentLoaded', (event) => {
    setTimeout(() => {
        window.print();
    }, 500);
});
</script>
</body>
</html>
