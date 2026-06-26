<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

$msg = '';
$import_logs = [];
$inserted = 0;
$updated = 0;
$errors = 0;

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['proses_import'])) {
    $import_type = isset($_POST['import_type']) ? $_POST['import_type'] : '';
    
    if (empty($import_type) || !in_array($import_type, ['siswa', 'guru'])) {
        $msg = 'error_type';
    } elseif (!isset($_FILES['csv_file']) || $_FILES['csv_file']['error'] != 0) {
        $msg = 'error_file';
    } else {
        $file = $_FILES['csv_file']['tmp_name'];
        
        // Open file
        if (($handle = fopen($file, "r")) !== FALSE) {
            // Read headers row
            $raw_headers = fgetcsv($handle, 10000, ",");
            
            if (!$raw_headers) {
                $msg = 'error_empty';
            } else {
                // Normalize headers (remove BOM and trim whitespace)
                $headers = [];
                foreach ($raw_headers as $h) {
                    $cleaned = trim(preg_replace('/[\x00-\x1F\x7F-\x9F\xEF\xBB\xBF]/', '', $h));
                    $headers[] = $cleaned;
                }
                
                if ($import_type === 'siswa') {
                    // We need at least Nama Lengkap and NIK or NISN to process
                    $idx_nama = array_search('Nama Lengkap', $headers);
                    $idx_nik = array_search('NIK', $headers);
                    $idx_nisn = array_search('NISN', $headers);
                    
                    if ($idx_nama === FALSE || ($idx_nik === FALSE && $idx_nisn === FALSE)) {
                        $msg = 'error_headers_siswa';
                    } else {
                        // Loop through CSV rows
                        while (($data = fgetcsv($handle, 10000, ",")) !== FALSE) {
                            if (count($data) !== count($headers)) {
                                $errors++;
                                $import_logs[] = "Baris " . ($inserted + $updated + $errors + 1) . ": Jumlah kolom tidak sesuai dengan header. Dilewati.";
                                continue;
                            }
                            
                            $row = array_combine($headers, $data);
                            
                            $nama = trim($row['Nama Lengkap'] ?? '');
                            $nik = trim($row['NIK'] ?? '');
                            $nisn = trim($row['NISN'] ?? '');
                            $nis = trim($row['NIS'] ?? '');
                            
                            if (empty($nama)) {
                                $errors++;
                                $import_logs[] = "Baris " . ($inserted + $updated + $errors + 1) . ": Nama Lengkap kosong. Dilewati.";
                                continue;
                            }
                            
                            // Map Kelas name to ID
                            $kelas_name = trim($row['Kelas'] ?? '');
                            $kelas_id = NULL;
                            if (!empty($kelas_name)) {
                                $k_stmt = $koneksi->prepare("SELECT id FROM kelas WHERE nama_kelas = ? LIMIT 1");
                                $k_stmt->bind_param("s", $kelas_name);
                                $k_stmt->execute();
                                $k_res = $k_stmt->get_result()->fetch_assoc();
                                if ($k_res) {
                                    $kelas_id = $k_res['id'];
                                } else {
                                    $import_logs[] = "Peringatan: Kelas '" . htmlspecialchars($kelas_name) . "' untuk siswa '" . htmlspecialchars($nama) . "' tidak ditemukan. Kolom kelas dikosongkan.";
                                }
                            }
                            
                            // Standardize dates
                            $tgl_lahir_ts = !empty($row['Tanggal Lahir']) ? strtotime(trim($row['Tanggal Lahir'])) : false;
                            $tgl_lahir = ($tgl_lahir_ts !== false) ? date('Y-m-d', $tgl_lahir_ts) : NULL;
                            
                            $tgl_terima_ts = !empty($row['Tanggal Diterima']) ? strtotime(trim($row['Tanggal Diterima'])) : false;
                            $tgl_terima = ($tgl_terima_ts !== false) ? date('Y-m-d', $tgl_terima_ts) : NULL;
                            
                            // Check if student already exists by NIK or NISN
                            $siswa_id = 0;
                            if (!empty($nik)) {
                                $chk_stmt = $koneksi->prepare("SELECT id FROM siswa WHERE nik = ? LIMIT 1");
                                $chk_stmt->bind_param("s", $nik);
                                $chk_stmt->execute();
                                $chk_res = $chk_stmt->get_result()->fetch_assoc();
                                if ($chk_res) {
                                    $siswa_id = $chk_res['id'];
                                }
                            }
                            
                            if ($siswa_id === 0 && !empty($nisn)) {
                                $chk_stmt = $koneksi->prepare("SELECT id FROM siswa WHERE nisn = ? LIMIT 1");
                                $chk_stmt->bind_param("s", $nisn);
                                $chk_stmt->execute();
                                $chk_res = $chk_stmt->get_result()->fetch_assoc();
                                if ($chk_res) {
                                    $siswa_id = $chk_res['id'];
                                }
                            }
                            
                            // Map values safely
                            $jenis_kelamin = trim($row['Jenis Kelamin'] ?? 'Laki-laki');
                            $tempat_lahir = trim($row['Tempat Lahir'] ?? '');
                            $tahun_masuk = trim($row['Tahun Masuk'] ?? '');
                            $asal_sekolah = trim($row['Asal Sekolah'] ?? '');
                            $agama = trim($row['Agama'] ?? 'Islam');
                            $jml_saudara_kandung = (int)($row['Jumlah Saudara Kandung'] ?? 0);
                            $jml_saudara_tiri = (int)($row['Jumlah Saudara Tiri'] ?? 0);
                            $alamat = trim($row['Alamat (Sesuai KK)'] ?? '');
                            $alamat_domisili = trim($row['Alamat Domisili'] ?? '');
                            $no_hp = trim($row['No HP'] ?? '');
                            $email = trim($row['Email'] ?? '');
                            $tinggi_badan = (float)($row['Tinggi Badan (cm)'] ?? 0);
                            $berat_badan = (float)($row['Berat Badan (kg)'] ?? 0);
                            $lingkar_kepala = (float)($row['Lingkar Kepala (cm)'] ?? 0);
                            $no_kartu_bantuan = trim($row['No Kartu Bantuan'] ?? '');
                            $is_beasiswa = trim($row['Penerima Beasiswa'] ?? 'Tidak') === 'Ya' ? 'Ya' : 'Tidak';
                            $jenis_beasiswa = trim($row['Jenis Beasiswa'] ?? '');
                            $status_lulus = trim($row['Status Kelulusan'] ?? 'Belum Lulus');
                            if (!in_array($status_lulus, ['Belum Lulus', 'Lulus', 'Tidak Lulus', 'Lulus Tertunda'])) {
                                $status_lulus = 'Belum Lulus';
                            }
                            $tahun_lulus = trim($row['Tahun Kelulusan'] ?? '');
                            
                            $nama_ibu = trim($row['Nama Ibu'] ?? '');
                            $tmp_tgl_lahir_ibu = trim($row['Tempat/Tgl Lahir Ibu'] ?? '');
                            $ket_ibu = trim($row['Status/Keterangan Ibu'] ?? 'Hidup');
                            $pekerjaan_ibu = trim($row['Pekerjaan Ibu'] ?? '');
                            $pendidikan_ibu = trim($row['Pendidikan Ibu'] ?? '');
                            $penghasilan_ibu = trim($row['Penghasilan Ibu'] ?? '');
                            $alamat_ibu = trim($row['Alamat Ibu'] ?? '');
                            $no_hp_ibu = trim($row['No HP Ibu'] ?? '');
                            $email_ibu = trim($row['Email Ibu'] ?? '');
                            
                            $nama_ayah = trim($row['Nama Ayah'] ?? '');
                            $tmp_tgl_lahir_ayah = trim($row['Tempat/Tgl Lahir Ayah'] ?? '');
                            $ket_ayah = trim($row['Status/Keterangan Ayah'] ?? 'Hidup');
                            $pekerjaan_ayah = trim($row['Pekerjaan Ayah'] ?? '');
                            $pendidikan_ayah = trim($row['Pendidikan Ayah'] ?? '');
                            $penghasilan_ayah = trim($row['Penghasilan Ayah'] ?? '');
                            $alamat_ayah = trim($row['Alamat Ayah'] ?? '');
                            $no_hp_ayah = trim($row['No HP Ayah'] ?? '');
                            $email_ayah = trim($row['Email Ayah'] ?? '');
                            
                            $nama_wali = trim($row['Nama Wali'] ?? '');
                            $tmp_tgl_lahir_wali = trim($row['Tempat/Tgl Lahir Wali'] ?? '');
                            $pekerjaan_wali = trim($row['Pekerjaan Wali'] ?? '');
                            $pendidikan_wali = trim($row['Pendidikan Wali'] ?? '');
                            $penghasilan_wali = trim($row['Penghasilan Wali'] ?? '');
                            $alamat_wali = trim($row['Alamat Wali'] ?? '');
                            $no_hp_wali = trim($row['No HP Wali'] ?? '');
                            $email_wali = trim($row['Email Wali'] ?? '');
                            
                            if ($siswa_id > 0) {
                                // Update existing student
                                $stmt = $koneksi->prepare("UPDATE siswa SET 
                                    nama=?, nisn=?, nis=?, kelas_id=?, nik=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, 
                                    tahun_masuk=?, tanggal_diterima=?, asal_sekolah=?, agama=?, jml_saudara_kandung=?, 
                                    jml_saudara_tiri=?, alamat=?, alamat_domisili=?, no_hp=?, email=?, tinggi_badan=?, berat_badan=?, lingkar_kepala=?,
                                    no_kartu_bantuan=?, is_beasiswa=?, jenis_beasiswa=?, status_lulus=?, tahun_lulus=?,
                                    nama_ibu=?, tmp_tgl_lahir_ibu=?, ket_ibu=?, pekerjaan_ibu=?, pendidikan_ibu=?, penghasilan_ibu=?, alamat_ibu=?, no_hp_ibu=?, email_ibu=?,
                                    nama_ayah=?, tmp_tgl_lahir_ayah=?, ket_ayah=?, pekerjaan_ayah=?, pendidikan_ayah=?, penghasilan_ayah=?, alamat_ayah=?, no_hp_ayah=?, email_ayah=?,
                                    nama_wali=?, tmp_tgl_lahir_wali=?, pekerjaan_wali=?, pendidikan_wali=?, penghasilan_wali=?, alamat_wali=?, no_hp_wali=?, email_wali=?
                                    WHERE id=?");
                                    
                                $stmt->bind_param("sssissssssssiissssdddsssssssssssssssssssssssssssssssi", 
                                    $nama, $nisn, $nis, $kelas_id, $nik, $jenis_kelamin, $tempat_lahir, $tgl_lahir,
                                    $tahun_masuk, $tgl_terima, $asal_sekolah, $agama, $jml_saudara_kandung,
                                    $jml_saudara_tiri, $alamat, $alamat_domisili, $no_hp, $email, $tinggi_badan, $berat_badan, $lingkar_kepala,
                                    $no_kartu_bantuan, $is_beasiswa, $jenis_beasiswa, $status_lulus, $tahun_lulus,
                                    $nama_ibu, $tmp_tgl_lahir_ibu, $ket_ibu, $pekerjaan_ibu, $pendidikan_ibu, $penghasilan_ibu, $alamat_ibu, $no_hp_ibu, $email_ibu,
                                    $nama_ayah, $tmp_tgl_lahir_ayah, $ket_ayah, $pekerjaan_ayah, $pendidikan_ayah, $penghasilan_ayah, $alamat_ayah, $no_hp_ayah, $email_ayah,
                                    $nama_wali, $tmp_tgl_lahir_wali, $pekerjaan_wali, $pendidikan_wali, $penghasilan_wali, $alamat_wali, $no_hp_wali, $email_wali,
                                    $siswa_id
                                );
                                $stmt->execute();
                                $updated++;
                            } else {
                                // Insert new student
                                $stmt = $koneksi->prepare("INSERT INTO siswa (
                                    nama, nisn, nis, kelas_id, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, 
                                    tahun_masuk, tanggal_diterima, asal_sekolah, agama, jml_saudara_kandung, 
                                    jml_saudara_tiri, alamat, alamat_domisili, no_hp, email, tinggi_badan, berat_badan, lingkar_kepala,
                                    no_kartu_bantuan, is_beasiswa, jenis_beasiswa, status_lulus, tahun_lulus,
                                    nama_ibu, tmp_tgl_lahir_ibu, ket_ibu, pekerjaan_ibu, pendidikan_ibu, penghasilan_ibu, alamat_ibu, no_hp_ibu, email_ibu,
                                    nama_ayah, tmp_tgl_lahir_ayah, ket_ayah, pekerjaan_ayah, pendidikan_ayah, penghasilan_ayah, alamat_ayah, no_hp_ayah, email_ayah,
                                    nama_wali, tmp_tgl_lahir_wali, pekerjaan_wali, pendidikan_wali, penghasilan_wali, alamat_wali, no_hp_wali, email_wali
                                ) VALUES (
                                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                                )");
                                
                                $stmt->bind_param("sssissssssssiissssdddsssssssssssssssssssssssssssssss", 
                                    $nama, $nisn, $nis, $kelas_id, $nik, $jenis_kelamin, $tempat_lahir, $tgl_lahir,
                                    $tahun_masuk, $tgl_terima, $asal_sekolah, $agama, $jml_saudara_kandung,
                                    $jml_saudara_tiri, $alamat, $alamat_domisili, $no_hp, $email, $tinggi_badan, $berat_badan, $lingkar_kepala,
                                    $no_kartu_bantuan, $is_beasiswa, $jenis_beasiswa, $status_lulus, $tahun_lulus,
                                    $nama_ibu, $tmp_tgl_lahir_ibu, $ket_ibu, $pekerjaan_ibu, $pendidikan_ibu, $penghasilan_ibu, $alamat_ibu, $no_hp_ibu, $email_ibu,
                                    $nama_ayah, $tmp_tgl_lahir_ayah, $ket_ayah, $pekerjaan_ayah, $pendidikan_ayah, $penghasilan_ayah, $alamat_ayah, $no_hp_ayah, $email_ayah,
                                    $nama_wali, $tmp_tgl_lahir_wali, $pekerjaan_wali, $pendidikan_wali, $penghasilan_wali, $alamat_wali, $no_hp_wali, $email_wali
                                );
                                $stmt->execute();
                                $inserted++;
                            }
                        }
                        $msg = 'success_siswa';
                    }
                } elseif ($import_type === 'guru') {
                    $idx_nama = array_search('Nama Lengkap', $headers);
                    $idx_nik = array_search('NIK', $headers);
                    
                    if ($idx_nama === FALSE || $idx_nik === FALSE) {
                        $msg = 'error_headers_guru';
                    } else {
                        while (($data = fgetcsv($handle, 10000, ",")) !== FALSE) {
                            if (count($data) !== count($headers)) {
                                $errors++;
                                $import_logs[] = "Baris " . ($inserted + $updated + $errors + 1) . ": Jumlah kolom tidak sesuai dengan header. Dilewati.";
                                continue;
                            }
                            
                            $row = array_combine($headers, $data);
                            
                            $nama = trim($row['Nama Lengkap'] ?? '');
                            $nik = trim($row['NIK'] ?? '');
                            $nip = trim($row['NIP'] ?? '');
                            
                            if (empty($nama) || empty($nik)) {
                                $errors++;
                                $import_logs[] = "Baris " . ($inserted + $updated + $errors + 1) . ": Nama Lengkap atau NIK kosong. Dilewati.";
                                continue;
                            }
                            
                            $tgl_lahir_ts = !empty($row['Tanggal Lahir']) ? strtotime(trim($row['Tanggal Lahir'])) : false;
                            $tgl_lahir = ($tgl_lahir_ts !== false) ? date('Y-m-d', $tgl_lahir_ts) : NULL;
                            
                            // Check if staff already exists by NIK or NIP
                            $guru_id = 0;
                            $chk_stmt = $koneksi->prepare("SELECT id FROM guru WHERE nik = ? LIMIT 1");
                            $chk_stmt->bind_param("s", $nik);
                            $chk_stmt->execute();
                            $chk_res = $chk_stmt->get_result()->fetch_assoc();
                            if ($chk_res) {
                                $guru_id = $chk_res['id'];
                            }
                            
                            if ($guru_id === 0 && !empty($nip)) {
                                $chk_stmt = $koneksi->prepare("SELECT id FROM guru WHERE nip = ? LIMIT 1");
                                $chk_stmt->bind_param("s", $nip);
                                $chk_stmt->execute();
                                $chk_res = $chk_stmt->get_result()->fetch_assoc();
                                if ($chk_res) {
                                    $guru_id = $chk_res['id'];
                                }
                            }
                            
                            $jenis_kelamin = trim($row['Jenis Kelamin'] ?? 'Laki-laki');
                            $tempat_lahir = trim($row['Tempat Lahir'] ?? '');
                            $nama_ibu_kandung = trim($row['Nama Ibu Kandung'] ?? '');
                            $agama = trim($row['Agama'] ?? 'Islam');
                            $status_pegawai = trim($row['Status Pegawai'] ?? 'Honor');
                            $alamat = trim($row['Alamat'] ?? '');
                            $email = trim($row['Email'] ?? '');
                            $no_hp = trim($row['No HP'] ?? '');
                            $nuptk = trim($row['NUPTK'] ?? '');
                            $nrg = trim($row['NRG'] ?? '');
                            $npwp = trim($row['NPWP'] ?? '');
                            $no_sk = trim($row['No SK Pengangkatan'] ?? '');
                            $tahun_masuk = !empty($row['Tahun Masuk']) ? (int)$row['Tahun Masuk'] : NULL;
                            $pendidikan = trim($row['Pendidikan Terakhir'] ?? '');
                            $jenis_gtk = trim($row['Jenis GTK (Guru/Tendik)'] ?? 'Guru');
                            $jabatan = trim($row['Jabatan'] ?? '');
                            
                            if ($guru_id > 0) {
                                // Update existing guru
                                $stmt = $koneksi->prepare("UPDATE guru SET 
                                    nama=?, jenis_kelamin=?, nik=?, tempat_lahir=?, tanggal_lahir=?, 
                                    nama_ibu_kandung=?, agama=?, status_pegawai=?, alamat=?, email=?, 
                                    no_hp=?, nip=?, nuptk=?, nrg=?, npwp=?, no_sk_pengangkatan=?, 
                                    tahun_masuk=?, pendidikan_terakhir=?, jenis_gtk=?, jabatan=?
                                    WHERE id=?");
                                    
                                $stmt->bind_param("ssssssssssssssssssssi", 
                                    $nama, $jenis_kelamin, $nik, $tempat_lahir, $tgl_lahir, 
                                    $nama_ibu_kandung, $agama, $status_pegawai, $alamat, $email, 
                                    $no_hp, $nip, $nuptk, $nrg, $npwp, $no_sk, 
                                    $tahun_masuk, $pendidikan, $jenis_gtk, $jabatan, 
                                    $guru_id
                                );
                                $stmt->execute();
                                $updated++;
                            } else {
                                // Insert new guru
                                $stmt = $koneksi->prepare("INSERT INTO guru (
                                    nama, jenis_kelamin, nik, tempat_lahir, tanggal_lahir, 
                                    nama_ibu_kandung, agama, status_pegawai, alamat, email, 
                                    no_hp, nip, nuptk, nrg, npwp, no_sk_pengangkatan, 
                                    tahun_masuk, pendidikan_terakhir, jenis_gtk, jabatan
                                ) VALUES (
                                    ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
                                )");
                                
                                $stmt->bind_param("ssssssssssssssssssss", 
                                    $nama, $jenis_kelamin, $nik, $tempat_lahir, $tgl_lahir, 
                                    $nama_ibu_kandung, $agama, $status_pegawai, $alamat, $email, 
                                    $no_hp, $nip, $nuptk, $nrg, $npwp, $no_sk, 
                                    $tahun_masuk, $pendidikan, $jenis_gtk, $jabatan
                                );
                                $stmt->execute();
                                $inserted++;
                            }
                        }
                        $msg = 'success_guru';
                    }
                }
            }
            fclose($handle);
        } else {
            $msg = 'error_read';
        }
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$default_type = isset($_GET['type']) ? $_GET['type'] : 'siswa';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Import Data dari Excel (CSV)</h3>
    <a href="javascript:history.back()" class="btn btn-secondary"><i class="fas fa-arrow-left me-1"></i> Kembali</a>
</div>

<?php if ($msg === 'success_siswa' || $msg === 'success_guru'): ?>
    <div class="alert alert-success border-0 shadow-sm mb-4">
        <h5 class="alert-heading fw-bold"><i class="fas fa-check-circle me-1"></i> Import Selesai!</h5>
        <p class="mb-2">Proses import data <?= $msg === 'success_siswa' ? 'Siswa' : 'Guru & Tendik' ?> telah berhasil diselesaikan dengan ringkasan sebagai berikut:</p>
        <ul class="mb-0 fw-bold">
            <li class="text-success">Data Baru Ditambahkan: <?= $inserted ?> baris</li>
            <li class="text-primary">Data Diperbarui (Upsert): <?= $updated ?> baris</li>
            <li class="text-danger">Baris Gagal/Dilewati: <?= $errors ?> baris</li>
        </ul>
    </div>
<?php elseif ($msg === 'error_type'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fas fa-exclamation-circle me-1"></i> Tipe data import tidak valid.</div>
<?php elseif ($msg === 'error_file'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fas fa-exclamation-circle me-1"></i> Gagal mengunggah file CSV. Pastikan file valid.</div>
<?php elseif ($msg === 'error_empty'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fas fa-exclamation-circle me-1"></i> File CSV kosong.</div>
<?php elseif ($msg === 'error_read'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4"><i class="fas fa-exclamation-circle me-1"></i> Gagal membuka file untuk dibaca.</div>
<?php elseif ($msg === 'error_headers_siswa'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <i class="fas fa-exclamation-circle me-1"></i> Struktur header file CSV tidak cocok untuk data Siswa. 
        Pastikan file memiliki kolom <strong>Nama Lengkap</strong> dan <strong>NIK</strong> atau <strong>NISN</strong>.
    </div>
<?php elseif ($msg === 'error_headers_guru'): ?>
    <div class="alert alert-danger border-0 shadow-sm mb-4">
        <i class="fas fa-exclamation-circle me-1"></i> Struktur header file CSV tidak cocok untuk data Guru & Tendik. 
        Pastikan file memiliki kolom <strong>Nama Lengkap</strong> dan <strong>NIK</strong>.
    </div>
<?php endif; ?>

<?php if (!empty($import_logs)): ?>
    <div class="card card-custom mb-4 border-danger">
        <div class="card-header bg-danger text-white py-2">
            <h6 class="mb-0 fw-bold"><i class="fas fa-exclamation-triangle me-1"></i> Log Catatan / Peringatan Import</h6>
        </div>
        <div class="card-body-custom py-2" style="max-height: 200px; overflow-y: auto; font-family: monospace; font-size: 13px;">
            <?php foreach ($import_logs as $log): ?>
                <div class="text-danger border-bottom py-1"><?= htmlspecialchars($log) ?></div>
            <?php endforeach; ?>
        </div>
    </div>
<?php endif; ?>

<div class="row">
    <div class="col-md-7 mb-4">
        <div class="card card-custom shadow-sm border-0">
            <div class="card-header bg-primary text-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-file-import me-2"></i> Form Unggah Berkas</h5>
            </div>
            <div class="card-body-custom">
                <form method="POST" enctype="multipart/form-data">
                    <div class="mb-3">
                        <label class="form-label fw-bold">1. Pilih Tipe Data</label>
                        <select name="import_type" class="form-select" required>
                            <option value="siswa" <?= $default_type === 'siswa' ? 'selected' : '' ?>>Siswa Aktif</option>
                            <option value="guru" <?= $default_type === 'guru' ? 'selected' : '' ?>>Data Guru & Tendik (Staff)</option>
                        </select>
                    </div>
                    <div class="mb-4">
                        <label class="form-label fw-bold">2. Pilih File CSV (Format .csv) *</label>
                        <input type="file" name="csv_file" class="form-control" accept=".csv" required>
                        <div class="form-text text-muted">Pastikan file bertipe CSV (.csv) dengan delimiter koma (,) dan encoding UTF-8 agar karakter terbaca dengan benar.</div>
                    </div>
                    <div class="d-grid">
                        <button type="submit" name="proses_import" class="btn btn-primary btn-lg fw-bold"><i class="fas fa-play me-1"></i> MULAI PROSES IMPORT</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <div class="col-md-5 mb-4">
        <div class="card card-custom shadow-sm border-0 h-100">
            <div class="card-header bg-info text-white py-3">
                <h5 class="mb-0 fw-bold"><i class="fas fa-info-circle me-2"></i> Panduan Penggunaan</h5>
            </div>
            <div class="card-body-custom">
                <h6 class="fw-bold">Langkah-langkah Import:</h6>
                <ol class="ps-3 mb-4">
                    <li>Pilih tipe data yang ingin di-import (Siswa atau Guru/Tendik).</li>
                    <li>Unduh template file CSV di bawah agar struktur kolom sesuai dengan sistem.</li>
                    <li>Buka file CSV tersebut di program pengolah angka (seperti Excel) lalu masukkan data Anda pada kolom yang tersedia.</li>
                    <li>Simpan kembali file dalam format **CSV (Comma Delimited) (.csv)**.</li>
                    <li>Unggah file CSV pada form di samping lalu klik **Mulai Proses Import**.</li>
                </ol>
                
                <h6 class="fw-bold mb-2">Unduh Template Kosong:</h6>
                <div class="d-flex gap-2">
                    <a href="export_excel.php?type=siswa&template=true" class="btn btn-outline-primary btn-sm fw-bold"><i class="fas fa-download me-1"></i> Template Siswa</a>
                    <a href="export_excel.php?type=guru&template=true" class="btn btn-outline-info btn-sm fw-bold"><i class="fas fa-download me-1"></i> Template Guru & Tendik</a>
                </div>
                
                <div class="alert alert-warning mt-4 py-2 border-0 small">
                    <i class="fas fa-exclamation-triangle me-1"></i> <strong>Sistem Pintar (Upsert):</strong> Jika NIK atau NISN/NIP yang di-import sudah ada di database, data lama siswa/guru tersebut otomatis <strong>diperbarui (updated)</strong> dengan data baru. Jika belum ada, data akan dimasukkan sebagai <strong>data baru (inserted)</strong>.
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
