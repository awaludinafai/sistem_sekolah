<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

$where_clause = "WHERE s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')";

if (!empty($_GET['ids'])) {
    $ids_array = array_map('intval', explode(',', $_GET['ids']));
    $ids_list = implode(',', $ids_array);
    $where_clause .= " AND s.id IN ($ids_list)";
} elseif (isset($_GET['kelas_id']) && (int)$_GET['kelas_id'] > 0) {
    $kelas_id = (int)$_GET['kelas_id'];
    $where_clause .= " AND s.kelas_id = $kelas_id";
}

// Ambil data siswa
$query = "
    SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    $where_clause
    ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
";
$res_siswa = $koneksi->query($query);

if (!$res_siswa || $res_siswa->num_rows == 0) {
    die("Tidak ada data siswa untuk dicetak.");
}

// Ambil instansi
$inst_res = $koneksi->query("SELECT * FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : null;

$nama_sekolah = htmlspecialchars($instansi['nama_instansi'] ?? 'Nama Sekolah');
$lokasi_sekolah = htmlspecialchars(($instansi['kecamatan'] ?? 'Kecamatan') . ' - ' . ($instansi['kabupaten'] ?? 'Kabupaten'));

$alamat_lengkap = '';
if ($instansi) {
    if (!empty($instansi['alamat'])) {
        $alamat_lengkap .= $instansi['alamat'];
    }
    if (!empty($instansi['desa'])) {
        $alamat_lengkap .= (empty($alamat_lengkap) ? '' : ' ') . 'DESA ' . $instansi['desa'];
    }
    if (!empty($instansi['kecamatan'])) {
        $alamat_lengkap .= (empty($alamat_lengkap) ? '' : ' ') . 'KECAMATAN ' . $instansi['kecamatan'];
    }
    if (!empty($instansi['kabupaten'])) {
        $alamat_lengkap .= (empty($alamat_lengkap) ? '' : ' ') . 'KABUPATEN ' . $instansi['kabupaten'];
    }
    if (!empty($instansi['provinsi'])) {
        $alamat_lengkap .= (empty($alamat_lengkap) ? '' : ' ') . 'PROVINSI ' . $instansi['provinsi'];
    }
    if (!empty($instansi['kode_pos'])) {
        $alamat_lengkap .= ' ' . $instansi['kode_pos'];
    }
}

function format_indo_date($date_str) {
    if (empty($date_str) || $date_str == '0000-00-00') return '-';
    $months = [
        'January' => 'Januari',
        'February' => 'Februari',
        'March' => 'Maret',
        'April' => 'April',
        'May' => 'Mei',
        'June' => 'Juni',
        'July' => 'Juli',
        'August' => 'Agustus',
        'September' => 'September',
        'October' => 'Oktober',
        'November' => 'November',
        'December' => 'Desember'
    ];
    $formatted = date('d F Y', strtotime($date_str));
    return strtr($formatted, $months);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Cetak Massal Biodata Siswa</title>
    <style>
        /* Base Print Styles */
        @page {
            size: A4;
            margin: 0; 
        }
        body { 
            font-family: 'Times New Roman', Times, serif; 
            font-size: 11pt; 
            line-height: 1.5; 
            color: #000; 
            background: #fff; 
            margin: 0; 
        }
        
        /* Floating Control Panel */
        .print-controls {
            position: fixed;
            top: 20px;
            right: 20px;
            background: #f8f9fa;
            border: 1px solid #ccc;
            padding: 15px;
            border-radius: 8px;
            box-shadow: 0 4px 6px rgba(0,0,0,0.1);
            z-index: 1000;
            display: flex;
            flex-direction: column;
            gap: 10px;
            font-family: Arial, sans-serif;
        }
        .print-controls label { font-size: 14px; font-weight: bold; }
        .print-controls select, .print-controls button {
            padding: 8px;
            border: 1px solid #ccc;
            border-radius: 4px;
            font-size: 14px;
        }
        .print-controls button {
            background: #0d6efd;
            color: white;
            border: none;
            cursor: pointer;
            font-weight: bold;
        }
        .print-controls button:hover { background: #0b5ed7; }

        /* Document Container */
        .document-container {
            width: 100%;
            max-width: 210mm; /* A4 width */
            margin: 0 auto;
            background: white;
            padding: 10mm;
            box-sizing: border-box;
        }

        /* Top Right Header */
        .top-right-header {
            text-align: right;
            font-weight: bold;
            font-style: italic;
            font-size: 10pt;
            margin-bottom: 30px;
        }

        .kop-surat { width: 100%; display: flex; align-items: center; justify-content: space-between; border-bottom: 3px solid #000; padding-bottom: 10px; margin-bottom: 20px; }
        .kop-logo { width: 90px; }
        .kop-text { text-align: center; flex-grow: 1; }
        .kop-text h2 { margin: 0 0 5px 0; font-size: 14pt; text-transform: uppercase; }
        .kop-text h1 { margin: 0 0 5px 0; font-size: 18pt; text-transform: uppercase; font-weight: bold; }
        .kop-text p { margin: 0; font-size: 10pt; }

        .judul { 
            text-align: center; 
            font-size: 16pt; 
            font-weight: bold; 
            margin-bottom: 30px; 
        }

        table { width: 100%; border-collapse: collapse; }
        table td { padding: 3px 5px; vertical-align: top; }
        .col-num { width: 4%; text-align: left; }
        .col-label { width: 33%; }
        .col-colon { width: 3%; text-align: center; }
        .col-value { width: 60%; }

        .sub-label { padding-left: 20px; }
        .sub-sub-label { padding-left: 40px; }

        /* Signature Area */
        .footer-area {
            display: flex;
            justify-content: space-between;
            margin-top: 20px;
            align-items: flex-end;
        }

        .foto-box { 
            width: 2cm; 
            height: 2.7cm; 
            border: 1px solid #000; 
            text-align: center; 
            background-size: cover; 
            background-position: center; 
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 8pt;
        }

        .ttd-box { 
            text-align: left; 
            width: 250px;
        }
        .ttd-box .tanggal { margin-bottom: 5px; }
        .ttd-box .jabatan { margin-bottom: 50px; }
        .ttd-box .nama { font-weight: bold; text-decoration: underline; }

        .footer-text {
            margin-top: 30px;
            font-size: 9pt;
            font-weight: bold;
        }

        .editable-date {
            border-bottom: 1px dashed #ccc;
            cursor: text;
            display: inline-block;
            min-width: 100px;
        }

        /* Cover Page styling */
        .cover-page, .school-profile-page {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            align-items: center;
            width: 100%;
            height: 260mm;
            box-sizing: border-box;
            padding: 20mm 10mm;
            text-align: center;
            page-break-after: always;
            border-bottom: 2px dashed #ccc; 
        }
        
        .main-profile-page {
            width: 100%;
            box-sizing: border-box;
            padding: 10mm 10mm;
            page-break-after: always; /* Break page to separation between students */
        }
        
        .cover-header {
            width: 100%;
            margin-top: 10mm;
        }
        .cover-title {
            font-size: 18pt;
            font-weight: bold;
            letter-spacing: 1px;
            margin-bottom: 5px;
        }
        .cover-subtitle {
            font-size: 12pt;
            font-weight: bold;
            letter-spacing: 0.5px;
            margin-bottom: 15px;
            text-transform: uppercase;
            line-height: 1.4;
        }
        .cover-school {
            font-size: 15pt;
            font-weight: bold;
            text-transform: uppercase;
            line-height: 1.3;
        }
        
        .cover-middle {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            width: 100%;
            margin-top: 20mm;
            margin-bottom: 20mm;
        }
        
        .cover-logo {
            width: 130px;
            height: auto;
            margin-bottom: 35mm;
        }
        
        .cover-details {
            width: 100%;
        }
        .detail-group {
            width: 100%;
            text-align: center;
        }
        .detail-label {
            font-size: 10pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 6px;
            letter-spacing: 0.5px;
        }
        .detail-box {
            border: 1.5px solid #000;
            padding: 8px;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            width: 75%;
            margin: 0 auto;
            min-height: 22px;
            letter-spacing: 1px;
            background: #fff;
        }
        
        .cover-footer {
            width: 100%;
            font-size: 12pt;
            font-weight: bold;
            text-transform: uppercase;
            margin-bottom: 10mm;
        }
        .foundation-name {
            font-size: 12.5pt;
            margin-bottom: 8px;
            letter-spacing: 0.5px;
        }
        .school-address {
            font-size: 9.5pt;
            font-weight: normal;
            text-transform: uppercase;
            line-height: 1.4;
            max-width: 160mm;
            margin: 0 auto;
        }

        @media print {
            body { 
                background: white; 
                padding: 15mm; 
            }
            .print-controls { display: none !important; }
            .document-container { padding: 0; max-width: none; margin: 0; box-shadow: none; }
            .editable-date { border-bottom: none; }
            .cover-page, .school-profile-page {
                height: 250mm;
                border-bottom: none;
                padding: 10mm 10mm;
            }
            .main-profile-page {
                padding-top: 25mm;
                border-bottom: none;
            }
        }
    </style>
</head>
<body>

    <div class="print-controls">
        <label>Pengaturan Cetak</label>
        <select id="paperSize" onchange="updatePaperSize()">
            <option value="A4">A4 (210 x 297 mm)</option>
            <option value="F4">F4 / Folio (215 x 330 mm)</option>
            <option value="Letter">Letter (216 x 279 mm)</option>
        </select>
        <button onclick="window.print()">🖨️ Cetak Dokumen</button>
    </div>

    <div class="document-container">
        
        <?php while ($siswa = $res_siswa->fetch_assoc()): ?>
            <!-- Cover Page (Halaman 1) -->
            <div class="cover-page">
                <div class="cover-header">
                    <div class="cover-title">LAPORAN</div>
                    <div class="cover-subtitle">HASIL PENCAPAIAN KOMPETENSI PESERTA DIDIK</div>
                    <div class="cover-school"><?= htmlspecialchars($nama_sekolah) ?></div>
                </div>
                
                <div class="cover-middle">
                    <?php if (!empty($instansi['logo']) && file_exists('uploads/' . $instansi['logo'])): ?>
                        <img src="uploads/<?= htmlspecialchars($instansi['logo']) ?>" class="cover-logo" alt="Logo Sekolah">
                    <?php else: ?>
                        <img src="assets/img/logo%201.png" class="cover-logo" alt="Logo Sekolah">
                    <?php endif; ?>
                    
                    <div class="cover-details">
                        <div class="detail-group">
                            <div class="detail-label">NAMA PESERTA DIDIK :</div>
                            <div class="detail-box"><?= htmlspecialchars(strtoupper($siswa['nama'])) ?></div>
                        </div>
                        <div class="detail-group" style="margin-top: 15px;">
                            <div class="detail-label">NISN/ NIS :</div>
                            <div class="detail-box"><?= htmlspecialchars($siswa['nisn'] ?: '-') ?> / <?= htmlspecialchars($siswa['nis'] ?: '-') ?></div>
                        </div>
                    </div>
                </div>
                
                <div class="cover-footer">
                    <div class="foundation-name"><?= !empty($instansi['naungan']) ? htmlspecialchars(strtoupper($instansi['naungan'])) : 'YAYASAN ISLAM MINNA-L-MASYRIQ' ?></div>
                    <div class="school-address">
                        <?= htmlspecialchars(strtoupper($alamat_lengkap)) ?>
                    </div>
                </div>
            </div>

            <!-- School Profile Page (Halaman 2) -->
            <div class="school-profile-page">
                <div class="cover-header">
                    <div class="cover-title">LAPORAN</div>
                    <div class="cover-subtitle">HASIL PENCAPAIAN KOMPETENSI PESERTA DIDIK</div>
                    <div class="cover-school"><?= htmlspecialchars($nama_sekolah) ?></div>
                </div>
                
                <div class="cover-middle" style="margin-top: 10mm; margin-bottom: 10mm; width: 100%;">
                    <?php if (!empty($instansi['logo']) && file_exists('uploads/' . $instansi['logo'])): ?>
                        <img src="uploads/<?= htmlspecialchars($instansi['logo']) ?>" class="cover-logo" alt="Logo Sekolah" style="margin-bottom: 15mm;">
                    <?php else: ?>
                        <img src="assets/img/logo%201.png" class="cover-logo" alt="Logo Sekolah" style="margin-bottom: 15mm;">
                    <?php endif; ?>
                    
                    <table class="school-details-table" style="width: 85%; margin: 0 auto; border-collapse: collapse; text-align: left; font-size: 11pt; line-height: 1.6;">
                        <tr>
                            <td style="width: 35%; padding: 4px 0; vertical-align: top;">Nama Sekolah</td>
                            <td style="width: 3%; text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="width: 62%; font-weight: bold; padding: 4px 0; vertical-align: top; text-transform: uppercase;"><?= htmlspecialchars($instansi['nama_instansi'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">NPSN</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['npsn'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">NIS/NSS/NDS</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['nis_nss_nds'] ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Alamat Sekolah</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['alamat'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Desa/ Kelurahan</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['desa'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Kecamatan</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['kecamatan'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Kota/ Kabupaten</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['kabupaten'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Provinsi</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['provinsi'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Kode Pos</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['kode_pos'] ?: '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">E-mail</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top; text-decoration: underline; color: #0d6efd;"><?= htmlspecialchars($instansi['email'] ?? '-') ?></td>
                        </tr>
                        <tr>
                            <td style="padding: 4px 0; vertical-align: top;">Website</td>
                            <td style="text-align: center; padding: 4px 0; vertical-align: top;">:</td>
                            <td style="padding: 4px 0; vertical-align: top;"><?= htmlspecialchars($instansi['website'] ?: '-') ?></td>
                        </tr>
                    </table>
                </div>
                
                <div class="cover-footer">
                    <div class="foundation-name"><?= !empty($instansi['naungan']) ? htmlspecialchars(strtoupper($instansi['naungan'])) : 'YAYASAN ISLAM MINNA-L-MASYRIQ' ?></div>
                    <div class="school-address">
                        <?= htmlspecialchars(strtoupper($alamat_lengkap)) ?>
                    </div>
                </div>
            </div>

            <!-- Main Profile Page (Halaman 3) -->
            <div class="main-profile-page">
                <div class="judul">IDENTITAS PESERTA DIDIK</div>

                <table>
                    <tr>
                        <td class="col-num">1.</td>
                        <td class="col-label">Nama Siswa (Lengkap)</td><td class="col-colon">:</td>
                        <td class="col-value fw-bold" style="text-transform: uppercase;"><?= htmlspecialchars($siswa['nama']) ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">2.</td>
                        <td class="col-label">NIS / NISN</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['nis'] ?: '-') ?> / <?= htmlspecialchars($siswa['nisn'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">3.</td>
                        <td class="col-label">Tempat Tanggal Lahir</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['tempat_lahir'] ?? '-') ?>, <?= format_indo_date($siswa['tanggal_lahir']) ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">4.</td>
                        <td class="col-label">Jenis Kelamin</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['jenis_kelamin'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">5.</td>
                        <td class="col-label">Agama</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['agama'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">6.</td>
                        <td class="col-label">Status Dalam Keluarga</td><td class="col-colon">:</td>
                        <td class="col-value">Anak Kandung</td> 
                    </tr>
                    <tr>
                        <td class="col-num">7.</td>
                        <td class="col-label">Anak Ke</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['anak_ke'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">8.</td>
                        <td class="col-label">Alamat Siswa</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['alamat'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">9.</td>
                        <td class="col-label">Nomer Telp. Siswa</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['no_hp'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">10.</td>
                        <td class="col-label">Sekolah Asal</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['asal_sekolah'] ?? '-') ?></td>
                    </tr>
                    
                    <tr>
                        <td class="col-num">11.</td>
                        <td class="col-label">Diterima di Sekolah ini</td><td class="col-colon">:</td>
                        <td class="col-value"></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-label">Di Kelas</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['tingkat'] ?? '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-label">Pada Tanggal</td><td class="col-colon">:</td>
                        <td class="col-value"><?= format_indo_date($siswa['tanggal_diterima']) ?></td>
                    </tr>

                    <tr>
                        <td class="col-num">12.</td>
                        <td class="col-label">Nama Orang Tua</td><td class="col-colon">:</td>
                        <td class="col-value"></td>
                    </tr>
                    <!-- AYAH -->
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-label">a. Nama Ayah</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['nama_ayah'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Tempat Tanggal Lahir</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['tmp_tgl_lahir_ayah'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Nomer Telp. Ayah</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['no_hp_ayah'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Pekerjaan</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['pekerjaan_ayah'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Alamat</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['alamat_ayah'] ?: '-') ?></td>
                    </tr>
                    <!-- IBU -->
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-label">b. Nama Ibu</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['nama_ibu'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Tempat Tanggal Lahir</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['tmp_tgl_lahir_ibu'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Nomer Telp. Ibu</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['no_hp_ibu'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Pekerjaan</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['pekerjaan_ibu'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num"></td>
                        <td class="col-label sub-sub-label">Alamat</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['alamat_ibu'] ?: '-') ?></td>
                    </tr>

                    <!-- WALI -->
                    <tr>
                        <td class="col-num">13.</td>
                        <td class="col-label">Nama Wali Siswa</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['nama_wali'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">14.</td>
                        <td class="col-label">Alamat Wali Siswa</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['alamat_wali'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">15.</td>
                        <td class="col-label">Nomer Telp. Wali Siswa</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['no_hp_wali'] ?: '-') ?></td>
                    </tr>
                    <tr>
                        <td class="col-num">16.</td>
                        <td class="col-label">Pekerjaan Wali Siswa</td><td class="col-colon">:</td>
                        <td class="col-value"><?= htmlspecialchars($siswa['pekerjaan_wali'] ?: '-') ?></td>
                    </tr>
                </table>

                <div class="footer-area">
                    <div></div> 
                    <div style="display: flex; align-items: center; gap: 30px;">
                        <div class="foto-box" <?= $siswa['photo'] ? 'style="background-image: url(\'uploads/siswa/'.htmlspecialchars($siswa['photo']).'\');"' : '' ?>>
                            <?php if(!$siswa['photo']) echo "Foto 3x4"; ?>
                        </div>

                        <div class="ttd-box">
                            <div class="tanggal"><?= htmlspecialchars(!empty($instansi['kecamatan']) ? ucwords(strtolower($instansi['kecamatan'])) : '........') ?>, <span class="editable-date" contenteditable="true" title="Klik untuk mengubah tanggal cetak"><?= format_indo_date($siswa['tanggal_diterima']) ?></span></div>
                            <div class="jabatan">Kepala Sekolah,</div>
                            <div class="nama"><?= htmlspecialchars(!empty($instansi['kepala_sekolah']) ? $instansi['kepala_sekolah'] : '.......................') ?></div>
                            <div>NIP. <?= htmlspecialchars(!empty($instansi['nip_kepala_sekolah']) ? $instansi['nip_kepala_sekolah'] : '-') ?></div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endwhile; ?>

    </div>

    <script>
        function updatePaperSize() {
            var size = document.getElementById('paperSize').value;
            var styleId = 'dynamic-page-size';
            var existingStyle = document.getElementById(styleId);
            
            if (existingStyle) {
                existingStyle.remove();
            }

            var style = document.createElement('style');
            style.id = styleId;
            
            if (size === 'F4') {
                style.innerHTML = '@page { size: 215mm 330mm; margin: 0; }';
            } else if (size === 'Letter') {
                style.innerHTML = '@page { size: Letter; margin: 0; }';
            } else {
                style.innerHTML = '@page { size: A4; margin: 0; }';
            }
            
            document.head.appendChild(style);
        }
    </script>
</body>
</html>
