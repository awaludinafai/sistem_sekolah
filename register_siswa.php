<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // 1. Info Pribadi
    $nama = bersihkan_input($_POST['nama']);
    $nisn = bersihkan_input($_POST['nisn']);
    $nis = isset($_POST['nis']) ? bersihkan_input($_POST['nis']) : NULL;
    $kelas_id = !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : NULL;
    $nik = isset($_POST['nik']) ? bersihkan_input($_POST['nik']) : NULL;
    $jenis_kelamin = bersihkan_input($_POST['jenis_kelamin']);
    $tempat_lahir = isset($_POST['tempat_lahir']) ? bersihkan_input($_POST['tempat_lahir']) : NULL;
    $tanggal_lahir = !empty($_POST['tanggal_lahir']) ? $_POST['tanggal_lahir'] : NULL;
    $tahun_masuk = !empty($_POST['tahun_masuk']) ? bersihkan_input($_POST['tahun_masuk']) : $tahun_ajaran_aktif;
    $tanggal_diterima = date('Y-m-d');
    $asal_sekolah = isset($_POST['asal_sekolah']) ? bersihkan_input($_POST['asal_sekolah']) : NULL;
    $agama = isset($_POST['agama']) ? bersihkan_input($_POST['agama']) : NULL;
    
    $jml_saudara_kandung = isset($_POST['jml_saudara_kandung']) ? (int)$_POST['jml_saudara_kandung'] : 0;
    $jml_saudara_tiri = isset($_POST['jml_saudara_tiri']) ? (int)$_POST['jml_saudara_tiri'] : 0;
    $anak_ke = !empty($_POST['anak_ke']) ? (int)$_POST['anak_ke'] : 1;
    
    $alamat = isset($_POST['alamat']) ? bersihkan_input($_POST['alamat']) : NULL;
    $alamat_domisili = isset($_POST['alamat_domisili']) ? bersihkan_input($_POST['alamat_domisili']) : NULL;
    $no_hp = isset($_POST['no_hp']) ? bersihkan_input($_POST['no_hp']) : NULL;
    $email = isset($_POST['email']) ? bersihkan_input($_POST['email']) : NULL;
    
    // Ibu
    $nama_ibu = isset($_POST['nama_ibu']) ? bersihkan_input($_POST['nama_ibu']) : NULL;
    $tmp_tgl_lahir_ibu = isset($_POST['tmp_tgl_lahir_ibu']) ? bersihkan_input($_POST['tmp_tgl_lahir_ibu']) : NULL;
    $ket_ibu = isset($_POST['ket_ibu']) ? bersihkan_input($_POST['ket_ibu']) : 'Masih Hidup';
    $pekerjaan_ibu = isset($_POST['pekerjaan_ibu']) ? bersihkan_input($_POST['pekerjaan_ibu']) : NULL;
    $pendidikan_ibu = isset($_POST['pendidikan_ibu']) ? bersihkan_input($_POST['pendidikan_ibu']) : NULL;
    $penghasilan_ibu = isset($_POST['penghasilan_ibu']) ? bersihkan_input($_POST['penghasilan_ibu']) : NULL;
    $alamat_ibu = isset($_POST['alamat_ibu']) ? bersihkan_input($_POST['alamat_ibu']) : NULL;
    $no_hp_ibu = isset($_POST['no_hp_ibu']) ? bersihkan_input($_POST['no_hp_ibu']) : NULL;
    $email_ibu = isset($_POST['email_ibu']) ? bersihkan_input($_POST['email_ibu']) : NULL;
    
    // Ayah
    $nama_ayah = isset($_POST['nama_ayah']) ? bersihkan_input($_POST['nama_ayah']) : NULL;
    $tmp_tgl_lahir_ayah = isset($_POST['tmp_tgl_lahir_ayah']) ? bersihkan_input($_POST['tmp_tgl_lahir_ayah']) : NULL;
    $ket_ayah = isset($_POST['ket_ayah']) ? bersihkan_input($_POST['ket_ayah']) : 'Masih Hidup';
    $pekerjaan_ayah = isset($_POST['pekerjaan_ayah']) ? bersihkan_input($_POST['pekerjaan_ayah']) : NULL;
    $pendidikan_ayah = isset($_POST['pendidikan_ayah']) ? bersihkan_input($_POST['pendidikan_ayah']) : NULL;
    $penghasilan_ayah = isset($_POST['penghasilan_ayah']) ? bersihkan_input($_POST['penghasilan_ayah']) : NULL;
    $alamat_ayah = isset($_POST['alamat_ayah']) ? bersihkan_input($_POST['alamat_ayah']) : NULL;
    $no_hp_ayah = isset($_POST['no_hp_ayah']) ? bersihkan_input($_POST['no_hp_ayah']) : NULL;
    $email_ayah = isset($_POST['email_ayah']) ? bersihkan_input($_POST['email_ayah']) : NULL;
    
    // Wali
    $nama_wali = isset($_POST['nama_wali']) ? bersihkan_input($_POST['nama_wali']) : NULL;
    $tmp_tgl_lahir_wali = isset($_POST['tmp_tgl_lahir_wali']) ? bersihkan_input($_POST['tmp_tgl_lahir_wali']) : NULL;
    $pekerjaan_wali = isset($_POST['pekerjaan_wali']) ? bersihkan_input($_POST['pekerjaan_wali']) : NULL;
    $pendidikan_wali = isset($_POST['pendidikan_wali']) ? bersihkan_input($_POST['pendidikan_wali']) : NULL;
    $penghasilan_wali = isset($_POST['penghasilan_wali']) ? bersihkan_input($_POST['penghasilan_wali']) : NULL;
    $alamat_wali = isset($_POST['alamat_wali']) ? bersihkan_input($_POST['alamat_wali']) : NULL;
    $no_hp_wali = isset($_POST['no_hp_wali']) ? bersihkan_input($_POST['no_hp_wali']) : NULL;
    $email_wali = isset($_POST['email_wali']) ? bersihkan_input($_POST['email_wali']) : NULL;
    
    // Fisik
    $tinggi_badan = !empty($_POST['tinggi_badan']) ? (float)$_POST['tinggi_badan'] : 0.0;
    $berat_badan = !empty($_POST['berat_badan']) ? (float)$_POST['berat_badan'] : 0.0;
    $lingkar_kepala = !empty($_POST['lingkar_kepala']) ? (float)$_POST['lingkar_kepala'] : 0.0;
    
    $no_kartu_bantuan = isset($_POST['no_kartu_bantuan']) ? bersihkan_input($_POST['no_kartu_bantuan']) : NULL;
    $is_beasiswa = isset($_POST['is_beasiswa']) ? bersihkan_input($_POST['is_beasiswa']) : 'Tidak';
    $jenis_beasiswa = $is_beasiswa == 'Ya' && isset($_POST['jenis_beasiswa']) ? bersihkan_input($_POST['jenis_beasiswa']) : NULL;
    
    $username = $nisn; // Auto-generate username dari NISN
    $password = $_POST['password'];
    
    // Cek apakah username/NISN sudah ada
    $cek_u = $koneksi->query("SELECT id FROM users WHERE username = '$username'");
    $cek_s = $koneksi->query("SELECT id FROM siswa WHERE nisn = '$nisn'");
    
    if (empty($nisn)) {
        $error = "NISN tidak boleh kosong!";
    } elseif ($cek_u->num_rows > 0) {
        $error = "Username/NISN sudah digunakan!";
    } elseif ($cek_s->num_rows > 0) {
        $error = "NISN sudah terdaftar di sistem!";
    } else {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // Upload Files
        $upload_dir = 'uploads/siswa/';
        if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
        
        if (!function_exists('upload_file')) {
            function upload_file($file_key, $old_file, $dir) {
                if (isset($_FILES[$file_key]) && $_FILES[$file_key]['error'] == 0) {
                    $filename = $_FILES[$file_key]['name'];
                    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                    
                    $allowed_exts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
                    if ($file_key === 'photo') {
                        $allowed_exts = ['jpg', 'jpeg', 'png'];
                    }
                    
                    if (!in_array($ext, $allowed_exts)) {
                        $allowed_str = strtoupper(implode(', ', $allowed_exts));
                        die("<script>alert('Gagal: Format file untuk " . str_replace('doc_', '', $file_key) . " tidak valid! Hanya diperbolehkan: $allowed_str'); history.back();</script>");
                    }
                    
                    $subfolder = date('Y/m');
                    $upload_dir_sub = $dir . $subfolder . '/';
                    if (!is_dir($upload_dir_sub)) mkdir($upload_dir_sub, 0777, true);
                    
                    $name = $subfolder . '/' . time() . '_' . uniqid() . '_' . $file_key . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $filename);
                    if (move_uploaded_file($_FILES[$file_key]['tmp_name'], $dir . $name)) {
                        if ($old_file && file_exists($dir . $old_file)) @unlink($dir . $old_file);
                        return $name;
                    }
                }
                return $old_file;
            }
        }
        
        $photo = upload_file('photo', '', $upload_dir);
        $doc_ijazah = upload_file('doc_ijazah', '', $upload_dir);
        $doc_skl = upload_file('doc_skl', '', $upload_dir);
        $doc_kk = upload_file('doc_kk', '', $upload_dir);
        $doc_akte = upload_file('doc_akte', '', $upload_dir);
        $doc_ktp_ayah = upload_file('doc_ktp_ayah', '', $upload_dir);
        $doc_ktp_ibu = upload_file('doc_ktp_ibu', '', $upload_dir);
        
        // Handle Multiple Kartu Bantuan
        $doc_bantuan_arr = [];
        if (isset($_FILES['doc_bantuan']) && !empty($_FILES['doc_bantuan']['name'][0])) {
            foreach ($_FILES['doc_bantuan']['name'] as $key => $name) {
                if ($_FILES['doc_bantuan']['error'][$key] == 0) {
                    $ext = strtolower(pathinfo($name, PATHINFO_EXTENSION));
                    $allowed_exts = ['pdf', 'jpg', 'jpeg', 'png', 'doc', 'docx'];
                    if (!in_array($ext, $allowed_exts)) {
                        $allowed_str = strtoupper(implode(', ', $allowed_exts));
                        die("<script>alert('Gagal: Format file untuk Dokumen Bantuan tidak valid! Hanya diperbolehkan: $allowed_str'); history.back();</script>");
                    }
                    
                    $subfolder = date('Y/m');
                    $upload_dir_sub = $upload_dir . $subfolder . '/';
                    if (!is_dir($upload_dir_sub)) mkdir($upload_dir_sub, 0777, true);
                    
                    $b_name = $subfolder . '/' . time() . '_bantuan_' . $key . '_' . uniqid() . '_' . preg_replace("/[^a-zA-Z0-9.]/", "", $name);
                    if (move_uploaded_file($_FILES['doc_bantuan']['tmp_name'][$key], $upload_dir . $b_name)) {
                        $doc_bantuan_arr[] = $b_name;
                    }
                }
            }
        }
        $doc_bantuan = json_encode($doc_bantuan_arr);
        
        // 1. Buat User Siswa
        $stmt = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, 'siswa', ?)");
        $stmt->bind_param("sss", $username, $hashed_password, $nama);
        
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            
            // 2. Buat Biodata Siswa lengkap
            $sql = "INSERT INTO siswa (
                user_id, nama, nisn, nis, kelas_id, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, tahun_masuk, tanggal_diterima, asal_sekolah, agama, 
                jml_saudara_kandung, jml_saudara_tiri, anak_ke, alamat, alamat_domisili, no_hp, email,
                nama_ibu, tmp_tgl_lahir_ibu, ket_ibu, pekerjaan_ibu, pendidikan_ibu, penghasilan_ibu, alamat_ibu, no_hp_ibu, email_ibu,
                nama_ayah, tmp_tgl_lahir_ayah, ket_ayah, pekerjaan_ayah, pendidikan_ayah, penghasilan_ayah, alamat_ayah, no_hp_ayah, email_ayah,
                nama_wali, tmp_tgl_lahir_wali, pekerjaan_wali, pendidikan_wali, penghasilan_wali, alamat_wali, no_hp_wali, email_wali,
                tinggi_badan, berat_badan, lingkar_kepala, is_beasiswa, jenis_beasiswa, doc_ijazah, doc_skl, no_kartu_bantuan, doc_bantuan, photo, doc_kk, doc_akte, doc_ktp_ayah, doc_ktp_ibu
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            $stmt_s = $koneksi->prepare($sql);
            $stmt_s->bind_param("isssissssssssiiissssssssssssssssssssssssssssssdddsssssssssss", 
                $user_id, $nama, $nisn, $nis, $kelas_id, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $tahun_masuk, $tanggal_diterima, $asal_sekolah, $agama, 
                $jml_saudara_kandung, $jml_saudara_tiri, $anak_ke, $alamat, $alamat_domisili, $no_hp, $email,
                $nama_ibu, $tmp_tgl_lahir_ibu, $ket_ibu, $pekerjaan_ibu, $pendidikan_ibu, $penghasilan_ibu, $alamat_ibu, $no_hp_ibu, $email_ibu,
                $nama_ayah, $tmp_tgl_lahir_ayah, $ket_ayah, $pekerjaan_ayah, $pendidikan_ayah, $penghasilan_ayah, $alamat_ayah, $no_hp_ayah, $email_ayah,
                $nama_wali, $tmp_tgl_lahir_wali, $pekerjaan_wali, $pendidikan_wali, $penghasilan_wali, $alamat_wali, $no_hp_wali, $email_wali,
                $tinggi_badan, $berat_badan, $lingkar_kepala, $is_beasiswa, $jenis_beasiswa, $doc_ijazah, $doc_skl, $no_kartu_bantuan, $doc_bantuan, $photo, $doc_kk, $doc_akte, $doc_ktp_ayah, $doc_ktp_ibu
            );
            $stmt_s->execute();
            
            // 3. Buat Akun Orang Tua Otomatis
            $username_ortu = 'ortu_' . $nisn;
            $nama_ortu = "Orang Tua " . $nama;
            $stmt_o = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, 'orang_tua', ?)");
            $stmt_o->bind_param("sss", $username_ortu, $hashed_password, $nama_ortu);
            $stmt_o->execute();
            
            $success = "Registrasi berhasil! Silakan login menggunakan NISN Anda sebagai username.<br><strong>Username Anda:</strong> $username<br><strong>Username Orang Tua Anda:</strong> $username_ortu";
        } else {
            $error = "Terjadi kesalahan sistem saat registrasi.";
        }
    }
}

// Ambil daftar kelas
$kelases = [];
$k_res = $koneksi->query("SELECT id, nama_kelas, tingkat FROM kelas ORDER BY tingkat, nama_kelas");
if ($k_res) {
    while ($k = $k_res->fetch_assoc()) $kelases[] = $k;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Siswa - SMS (School Management System)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        html, body {
            height: 100%;
            margin: 0;
        }
        body {
            background: linear-gradient(180deg, #cfe2ff 0%, #e7f1ff 100%);
            display: flex;
            flex-direction: column;
            font-family: 'Inter', sans-serif;
            min-height: 100vh;
        }
        main {
            flex: 1;
            padding-bottom: 80px;
        }
        .page-header {
            background: #0d6efd;
            color: white;
            padding: 18px 0;
            box-shadow: 0 8px 24px rgba(13, 110, 253, 0.18);
        }
        .page-header .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 1.6rem;
        }
        .login-card {
            border: none;
            border-radius: 18px;
            box-shadow: 0 22px 45px rgba(13, 110, 253, 0.14);
        }
        .login-card .card-header {
            background: linear-gradient(135deg, #0d6efd 0%, #3b8cff 100%);
            border-radius: 18px 18px 0 0;
            color: white;
            text-align: center;
            padding: 30px 24px;
        }
        .login-card .card-header h3 {
            font-size: 1.75rem;
        }
        .login-card .card-body {
            padding: 30px 28px;
        }
        .form-control:focus,
        .form-select:focus,
        .form-control[type="file"]:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .nav-pills .nav-link {
            color: #495057;
            background-color: #f8f9fa;
            border: 1px solid #dee2e6;
            margin: 0 5px 10px 5px;
            font-weight: 600;
            border-radius: 8px;
            transition: all 0.2s ease;
        }
        .nav-pills .nav-link.active {
            background-color: #0d6efd;
            border-color: #0d6efd;
            color: #fff;
        }
        .btn-primary,
        .btn-success {
            background-color: #0d6efd;
            border-color: #0d6efd;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 12px 16px;
            color: #fff;
        }
        .btn-primary:hover,
        .btn-success:hover {
            background-color: #0b5ed7;
            border-color: #0b5ed7;
        }
        .footer-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            padding: 14px 0;
            text-align: center;
            color: #495057;
            font-size: 0.95rem;
            border-top: 1px solid #dee2e6;
            z-index: 1000;
        }
        .footer-bar a {
            color: #0d6efd;
            text-decoration: none;
        }
        .footer-bar a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header class="page-header">
        <div class="container d-flex justify-content-start align-items-center gap-3">
            <img src="assets/img/logo%201.png" alt="Logo" style="height: 40px; width: auto;" />
            <a class="navbar-brand text-white mb-0" href="#">SMS (School Management System)</a>
        </div>
    </header>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10">
                <div class="card login-card overflow-hidden">
                    <div class="card-header">
                        <img src="assets/img/logo%20%202.png" alt="Logo SMS (School Management System)" class="login-logo" style="width: 80px; height: auto; margin-bottom: 16px;">
                        <h3 class="mb-1 fw-semibold">Pendaftaran Siswa Baru</h3>
                        <p class="mb-0 text-white-75">SMS (School Management System)</p>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger py-2 mb-3"><i class="fas fa-exclamation-triangle me-2"></i> <?= $error ?></div>
                        <?php endif; ?>
                        <?php if($success): ?>
                            <div class="alert alert-success py-3 mb-3 text-center">
                                <h5 class="alert-heading fw-bold mb-3"><i class="fas fa-check-circle me-2 fs-4"></i> Registrasi Berhasil!</h5>
                                <p class="mb-3"><?= $success ?></p>
                                <hr>
                                <a href="login.php" class="btn btn-success text-white px-5 fw-bold mt-2">Masuk ke Halaman Login</a>
                            </div>
                        <?php else: ?>
                        <form method="POST" enctype="multipart/form-data">
                            
                            <!-- Pills Tab Navigation -->
                            <ul class="nav nav-pills nav-fill mb-4" id="pills-tab" role="tablist">
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link active" id="pills-pribadi-tab" data-bs-toggle="pill" data-bs-target="#pills-pribadi" type="button" role="tab" aria-controls="pills-pribadi" aria-selected="true">
                                        <i class="fas fa-user me-2"></i>1. Data Pribadi
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="pills-ortu-tab" data-bs-toggle="pill" data-bs-target="#pills-ortu" type="button" role="tab" aria-controls="pills-ortu" aria-selected="false">
                                        <i class="fas fa-users me-2"></i>2. Orang Tua / Wali
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="pills-berkas-tab" data-bs-toggle="pill" data-bs-target="#pills-berkas" type="button" role="tab" aria-controls="pills-berkas" aria-selected="false">
                                        <i class="fas fa-file-invoice me-2"></i>3. Fisik & Berkas
                                    </button>
                                </li>
                                <li class="nav-item" role="presentation">
                                    <button class="nav-link" id="pills-akun-tab" data-bs-toggle="pill" data-bs-target="#pills-akun" type="button" role="tab" aria-controls="pills-akun" aria-selected="false">
                                        <i class="fas fa-lock me-2"></i>4. Akun & Password
                                    </button>
                                </li>
                            </ul>

                            <div class="tab-content" id="pills-tabContent">
                                <!-- TAB 1: DATA PRIBADI -->
                                <div class="tab-pane fade show active" id="pills-pribadi" role="tabpanel" aria-labelledby="pills-pribadi-tab">
                                    <h5 class="text-primary border-bottom pb-2 mb-4">Biodata Diri Siswa</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Lengkap Siswa *</label>
                                            <input type="text" name="nama" class="form-control" required placeholder="Sesuai Akta Kelahiran">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">NISN *</label>
                                            <input type="text" name="nisn" class="form-control" required placeholder="Nomor NISN Siswa">
                                        </div>
                                        <div class="col-md-3 mb-3">
                                            <label class="form-label">NIS</label>
                                            <input type="text" name="nis" class="form-control" placeholder="Nomor Induk Sekolah">
                                        </div>
                                        
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pilih Kelas *</label>
                                            <select name="kelas_id" class="form-select" required>
                                                <option value="">-- Pilih Kelas --</option>
                                                <?php foreach($kelases as $k): ?>
                                                    <option value="<?= $k['id'] ?>">Tingkat <?= $k['tingkat'] ?> - <?= htmlspecialchars($k['nama_kelas']) ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">NIK Siswa</label>
                                            <input type="text" name="nik" class="form-control" placeholder="Nomor Induk Kependudukan">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Jenis Kelamin *</label>
                                            <select name="jenis_kelamin" class="form-select" required>
                                                <option value="">-- Pilih --</option>
                                                <option value="Laki-laki">Laki-laki</option>
                                                <option value="Perempuan">Perempuan</option>
                                            </select>
                                        </div>

                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tempat Lahir</label>
                                            <input type="text" name="tempat_lahir" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tanggal Lahir</label>
                                            <input type="date" name="tanggal_lahir" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tahun Pelajaran Masuk</label>
                                            <select name="tahun_masuk" class="form-select">
                                                <?php
                                                $tp_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                                                while ($tp = $tp_res->fetch_assoc()) {
                                                    $sel = $tp['tahun_ajaran'] == $tahun_ajaran_aktif ? 'selected' : '';
                                                    echo "<option value='" . htmlspecialchars($tp['tahun_ajaran']) . "' $sel>" . htmlspecialchars($tp['tahun_ajaran']) . "</option>";
                                                }
                                                ?>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Agama</label>
                                            <select name="agama" class="form-select">
                                                <option value="">-- Pilih Agama --</option>
                                                <option value="Islam">Islam</option>
                                                <option value="Kristen">Kristen</option>
                                                <option value="Katolik">Katolik</option>
                                                <option value="Hindu">Hindu</option>
                                                <option value="Buddha">Buddha</option>
                                                <option value="Konghucu">Konghucu</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Sekolah Asal</label>
                                            <input type="text" name="asal_sekolah" class="form-control" placeholder="Nama sekolah sebelumnya">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Anak Ke-</label>
                                            <input type="number" name="anak_ke" class="form-control" min="1" value="1">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Jml Saudara Kandung</label>
                                            <input type="number" name="jml_saudara_kandung" class="form-control" min="0" value="0">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Jml Saudara Tiri</label>
                                            <input type="number" name="jml_saudara_tiri" class="form-control" min="0" value="0">
                                        </div>

                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Alamat Lengkap Sesuai KK</label>
                                            <textarea name="alamat" class="form-control" rows="2" placeholder="Alamat lengkap RT/RW, Dusun..."></textarea>
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Alamat Domisili</label>
                                            <textarea name="alamat_domisili" class="form-control" rows="2" placeholder="Tulis alamat domisili jika berbeda dengan alamat KK..."></textarea>
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No. HP Siswa</label>
                                            <input type="text" name="no_hp" class="form-control" placeholder="08xxxxxxxx">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email Siswa</label>
                                            <input type="email" name="email" class="form-control" placeholder="siswa@domain.com">
                                        </div>
                                    </div>
                                    <div class="text-end mt-4">
                                        <button type="button" class="btn btn-primary px-4 fw-bold" onclick="switchTab('pills-ortu-tab')">Berikutnya <i class="fas fa-arrow-right ms-2"></i></button>
                                    </div>
                                </div>

                                <!-- TAB 2: DATA ORANG TUA / WALI -->
                                <div class="tab-pane fade" id="pills-ortu" role="tabpanel" aria-labelledby="pills-ortu-tab">
                                    <h5 class="text-primary border-bottom pb-2 mb-4">Biodata Ibu Kandung</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Ibu Kandung</label>
                                            <input type="text" name="nama_ibu" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tempat, Tanggal Lahir Ibu</label>
                                            <input type="text" name="tmp_tgl_lahir_ibu" class="form-control" placeholder="Contoh: Jakarta, 12-05-1980">
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <label class="form-label">Keterangan Ibu</label>
                                            <select name="ket_ibu" class="form-select">
                                                <option value="Masih Hidup">Masih Hidup</option>
                                                <option value="Sudah Meninggal">Sudah Meninggal</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pendidikan Terakhir Ibu</label>
                                            <input type="text" name="pendidikan_ibu" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pekerjaan Ibu</label>
                                            <input type="text" name="pekerjaan_ibu" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Penghasilan Bulanan Ibu</label>
                                            <input type="text" name="penghasilan_ibu" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No. HP Ibu</label>
                                            <input type="text" name="no_hp_ibu" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email Ibu</label>
                                            <input type="email" name="email_ibu" class="form-control">
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Alamat Ibu (Jika berbeda dengan alamat siswa)</label>
                                            <textarea name="alamat_ibu" class="form-control" rows="1"></textarea>
                                        </div>
                                    </div>

                                    <h5 class="text-primary border-bottom pb-2 mt-4 mb-4">Biodata Ayah Kandung</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Ayah Kandung</label>
                                            <input type="text" name="nama_ayah" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tempat, Tanggal Lahir Ayah</label>
                                            <input type="text" name="tmp_tgl_lahir_ayah" class="form-control" placeholder="Contoh: Bandung, 20-08-1975">
                                        </div>
                                        <div class="col-md-2 mb-3">
                                            <label class="form-label">Keterangan Ayah</label>
                                            <select name="ket_ayah" class="form-select">
                                                <option value="Masih Hidup">Masih Hidup</option>
                                                <option value="Sudah Meninggal">Sudah Meninggal</option>
                                            </select>
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pendidikan Terakhir Ayah</label>
                                            <input type="text" name="pendidikan_ayah" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pekerjaan Ayah</label>
                                            <input type="text" name="pekerjaan_ayah" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Penghasilan Bulanan Ayah</label>
                                            <input type="text" name="penghasilan_ayah" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No. HP Ayah</label>
                                            <input type="text" name="no_hp_ayah" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email Ayah</label>
                                            <input type="email" name="email_ayah" class="form-control">
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Alamat Ayah (Jika berbeda dengan alamat siswa)</label>
                                            <textarea name="alamat_ayah" class="form-control" rows="1"></textarea>
                                        </div>
                                    </div>

                                    <h5 class="text-primary border-bottom pb-2 mt-4 mb-4">Biodata Wali (Diisi jika siswa tinggal bersama wali)</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Nama Wali</label>
                                            <input type="text" name="nama_wali" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Tempat, Tanggal Lahir Wali</label>
                                            <input type="text" name="tmp_tgl_lahir_wali" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pendidikan Terakhir Wali</label>
                                            <input type="text" name="pendidikan_wali" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Pekerjaan Wali</label>
                                            <input type="text" name="pekerjaan_wali" class="form-control">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Penghasilan Bulanan Wali</label>
                                            <input type="text" name="penghasilan_wali" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">No. HP Wali</label>
                                            <input type="text" name="no_hp_wali" class="form-control">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label">Email Wali</label>
                                            <input type="email" name="email_wali" class="form-control">
                                        </div>
                                        <div class="col-md-12 mb-3">
                                            <label class="form-label">Alamat Wali</label>
                                            <textarea name="alamat_wali" class="form-control" rows="1"></textarea>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary px-4 fw-bold" onclick="switchTab('pills-pribadi-tab')"><i class="fas fa-arrow-left me-2"></i> Sebelumnya</button>
                                        <button type="button" class="btn btn-primary px-4 fw-bold" onclick="switchTab('pills-berkas-tab')">Berikutnya <i class="fas fa-arrow-right ms-2"></i></button>
                                    </div>
                                </div>

                                <!-- TAB 3: FISIK & BERKAS -->
                                <div class="tab-pane fade" id="pills-berkas" role="tabpanel" aria-labelledby="pills-berkas-tab">
                                    <h5 class="text-primary border-bottom pb-2 mb-4">Kondisi Fisik Siswa</h5>
                                    <div class="row mb-4">
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Tinggi Badan (cm)</label>
                                            <input type="number" step="0.1" name="tinggi_badan" class="form-control" value="0.0">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Berat Badan (kg)</label>
                                            <input type="number" step="0.1" name="berat_badan" class="form-control" value="0.0">
                                        </div>
                                        <div class="col-md-4 mb-3">
                                            <label class="form-label">Lingkar Kepala (cm)</label>
                                            <input type="number" step="0.1" name="lingkar_kepala" class="form-control" value="0.0">
                                        </div>
                                    </div>

                                    <h5 class="text-primary border-bottom pb-2 mt-4 mb-4">Informasi Beasiswa & Bantuan</h5>
                                    <div class="row mb-4">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Penerima Beasiswa?</label>
                                            <select name="is_beasiswa" id="is_beasiswa" class="form-select" onchange="toggleBeasiswaField()">
                                                <option value="Tidak">Tidak</option>
                                                <option value="Ya">Ya</option>
                                            </select>
                                        </div>
                                        <div class="col-md-6 mb-3" id="jenis_beasiswa_container" style="display: none;">
                                            <label class="form-label fw-bold">Jenis/Nama Beasiswa</label>
                                            <input type="text" name="jenis_beasiswa" class="form-control" placeholder="Contoh: KIP, Prestasi, Pemda">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">No. Kartu Bantuan (KIP/PIP/KKS dll)</label>
                                            <input type="text" name="no_kartu_bantuan" class="form-control" placeholder="Contoh: KIP-1234567">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Unggah Kartu Bantuan (Jika ada)</label>
                                            <input type="file" name="doc_bantuan[]" class="form-control" accept="image/*,.pdf" multiple>
                                            <small class="text-muted">Bisa pilih lebih dari 1 file</small>
                                        </div>
                                    </div>

                                    <h5 class="text-primary border-bottom pb-2 mt-4 mb-4">Upload Berkas Pendukung</h5>
                                    <div class="row">
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Pas Foto Siswa</label>
                                            <input type="file" name="photo" class="form-control" accept="image/*">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Dokumen Ijazah (Image/PDF)</label>
                                            <input type="file" name="doc_ijazah" class="form-control" accept="image/*,.pdf">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Dokumen SKL (Image/PDF)</label>
                                            <input type="file" name="doc_skl" class="form-control" accept="image/*,.pdf">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Kartu Keluarga (KK) (Image/PDF)</label>
                                            <input type="file" name="doc_kk" class="form-control" accept="image/*,.pdf">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">Akte Kelahiran (Image/PDF)</label>
                                            <input type="file" name="doc_akte" class="form-control" accept="image/*,.pdf">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">KTP Ayah (Image/PDF)</label>
                                            <input type="file" name="doc_ktp_ayah" class="form-control" accept="image/*,.pdf">
                                        </div>
                                        <div class="col-md-6 mb-3">
                                            <label class="form-label fw-bold">KTP Ibu (Image/PDF)</label>
                                            <input type="file" name="doc_ktp_ibu" class="form-control" accept="image/*,.pdf">
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary px-4 fw-bold" onclick="switchTab('pills-ortu-tab')"><i class="fas fa-arrow-left me-2"></i> Sebelumnya</button>
                                        <button type="button" class="btn btn-primary px-4 fw-bold" onclick="switchTab('pills-akun-tab')">Berikutnya <i class="fas fa-arrow-right ms-2"></i></button>
                                    </div>
                                </div>

                                <!-- TAB 4: AKUN & PASSWORD -->
                                <div class="tab-pane fade" id="pills-akun" role="tabpanel" aria-labelledby="pills-akun-tab">
                                    <h5 class="text-primary border-bottom pb-2 mb-4">Informasi Login Siswa</h5>
                                    <div class="row justify-content-center">
                                        <div class="col-md-8">
                                            <div class="card bg-light border-0 p-4 mb-4">
                                                <div class="d-flex align-items-center mb-3">
                                                    <i class="fas fa-info-circle text-primary fs-4 me-3"></i>
                                                    <h6 class="mb-0 fw-bold">Informasi Akun Login Anda</h6>
                                                </div>
                                                <p class="text-muted mb-0 small" style="line-height: 1.6;">
                                                    Untuk meningkatkan keselarasan data, <strong>Username Login</strong> Anda akan **digenerate secara otomatis oleh sistem menggunakan NISN** yang diinput pada Tab 1.<br>
                                                    Anda tidak perlu menulis Username secara manual.
                                                </p>
                                            </div>

                                            <div class="mb-4">
                                                <label class="form-label fw-bold">Username Login (Otomatis)</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white"><i class="fas fa-user text-muted"></i></span>
                                                    <input type="text" class="form-control bg-light" value="Otomatis terisi dari NISN" disabled>
                                                </div>
                                                <small class="text-muted">Username Anda adalah NISN Anda.</small>
                                            </div>

                                            <div class="mb-4">
                                                <label class="form-label fw-bold">Password Login *</label>
                                                <div class="input-group">
                                                    <span class="input-group-text bg-white"><i class="fas fa-lock text-muted"></i></span>
                                                    <input type="password" class="form-control" name="password" required placeholder="Tentukan password Anda sendiri">
                                                </div>
                                                <small class="text-muted">Gunakan minimal 6 karakter, kombinasi huruf dan angka.</small>
                                            </div>
                                        </div>
                                    </div>

                                    <div class="d-flex justify-content-between mt-4">
                                        <button type="button" class="btn btn-secondary px-4 fw-bold" onclick="switchTab('pills-berkas-tab')"><i class="fas fa-arrow-left me-2"></i> Sebelumnya</button>
                                        <button type="submit" class="btn btn-success px-5 fw-bold"><i class="fas fa-user-plus me-2"></i> DAFTARKAN SISWA</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <?php endif; ?>
                        
                        <div class="text-center mt-4">
                            <a href="login.php" class="text-decoration-none text-success fw-bold"><i class="fas fa-arrow-left me-1"></i> Kembali ke Halaman Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer-bar">
        &copy; <?= date('Y'); ?> SMS (School Management System). 
        <br>Powered by <a href="https://www.instagram.com/afweb.id" target="_blank">afweb.id</a>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
    function toggleBeasiswaField() {
        var select = document.getElementById('is_beasiswa');
        var container = document.getElementById('jenis_beasiswa_container');
        if (select.value === 'Ya') {
            container.style.display = 'block';
        } else {
            container.style.display = 'none';
        }
    }

    function switchTab(tabId) {
        var triggerEl = document.querySelector('#' + tabId);
        if (triggerEl) {
            bootstrap.Tab.getInstance(triggerEl).show();
            // Scroll to card header for good UX
            document.querySelector('.login-card').scrollIntoView({ behavior: 'smooth' });
        }
    }
    
    // Automatically init Tab instances if needed
    document.addEventListener('DOMContentLoaded', function () {
        var triggerTabList = [].slice.call(document.querySelectorAll('#pills-tab button'))
        triggerTabList.forEach(function (triggerEl) {
            new bootstrap.Tab(triggerEl)
        });
    });
    </script>
</body>
</html>
