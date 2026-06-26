<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $nama = bersihkan_input($_POST['nama']);
    $username = bersihkan_input($_POST['username']);
    $password = $_POST['password'];
    $jenis_kelamin = bersihkan_input($_POST['jenis_kelamin']);
    $nik = bersihkan_input($_POST['nik']);
    $tempat_lahir = bersihkan_input($_POST['tempat_lahir']);
    $tanggal_lahir = $_POST['tanggal_lahir'] ?: NULL;
    $nama_ibu_kandung = bersihkan_input($_POST['nama_ibu_kandung']);
    $agama = bersihkan_input($_POST['agama']);
    $status_pegawai = bersihkan_input($_POST['status_pegawai']);
    $alamat = bersihkan_input($_POST['alamat']);
    $email = bersihkan_input($_POST['email']);
    $no_hp = bersihkan_input($_POST['no_hp']);
    $nip = bersihkan_input($_POST['nip']);
    $nuptk = bersihkan_input($_POST['nuptk']);
    $nrg = bersihkan_input($_POST['nrg']);
    $npwp = bersihkan_input($_POST['npwp']);
    $no_sk_pengangkatan = bersihkan_input($_POST['no_sk_pengangkatan']);
    $tahun_masuk = !empty($_POST['tahun_masuk']) ? (int)$_POST['tahun_masuk'] : NULL;
    $pendidikan_terakhir = bersihkan_input($_POST['pendidikan_terakhir']);
    $nama_universitas = bersihkan_input($_POST['nama_universitas']);
    $jenis_gtk = bersihkan_input($_POST['jenis_gtk']);
    $jabatan = bersihkan_input($_POST['jabatan']);
    
    // Informasi Keluarga
    $status_perkawinan = bersihkan_input($_POST['status_perkawinan']);
    $jumlah_anak = !empty($_POST['jumlah_anak']) ? (int)$_POST['jumlah_anak'] : 0;
    $nama_pasangan = bersihkan_input($_POST['nama_pasangan']);
    $no_hp_pasangan = bersihkan_input($_POST['no_hp_pasangan']);
    
    $mapel_ids = isset($_POST['mapel_id']) ? $_POST['mapel_id'] : [];
    
    // 1. Cek apakah username sudah ada
    $cek_username = $koneksi->prepare("SELECT id FROM users WHERE username = ?");
    $cek_username->bind_param("s", $username);
    $cek_username->execute();
    $res_username = $cek_username->get_result();
    
    // 2. Cek apakah NIK sudah ada
    $cek_nik = $koneksi->prepare("SELECT id FROM guru WHERE nik = ?");
    $cek_nik->bind_param("s", $nik);
    $cek_nik->execute();
    $res_nik = $cek_nik->get_result();

    if ($res_username->num_rows > 0) {
        $error = "Username sudah digunakan! Silakan pilih username lain.";
    } elseif ($res_nik->num_rows > 0) {
        $error = "NIK sudah terdaftar! Jika Anda sudah memiliki akun, silakan hubungi Admin.";
    } else {
        // Proses Upload File Berkas
        $upload_dir = 'uploads/guru/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        function upload_file_guru_reg($file_key, $dir) {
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
                    return $name;
                }
            }
            return '';
        }
        
        $photo = upload_file_guru_reg('photo', $upload_dir);
        $doc_sk_pertama = upload_file_guru_reg('doc_sk_pertama', $upload_dir);
        $doc_buku_rekening = upload_file_guru_reg('doc_buku_rekening', $upload_dir);
        $doc_npwp = upload_file_guru_reg('doc_npwp', $upload_dir);
        
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        // 3. Buat User Login
        $stmt = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, 'guru', ?)");
        $stmt->bind_param("sss", $username, $hashed_password, $nama);
        if ($stmt->execute()) {
            $user_id = $stmt->insert_id;
            
            // 4. Buat Biodata Lengkap Guru
            $stmt_g = $koneksi->prepare("INSERT INTO guru (
                user_id, nama, jenis_kelamin, nik, tempat_lahir, tanggal_lahir, 
                nama_ibu_kandung, agama, status_pegawai, alamat, email, no_hp, 
                nip, nuptk, nrg, npwp, no_sk_pengangkatan, tahun_masuk, 
                pendidikan_terakhir, nama_universitas, jenis_gtk, jabatan, photo,
                status_perkawinan, jumlah_anak, nama_pasangan, no_hp_pasangan,
                doc_sk_pertama, doc_buku_rekening, doc_npwp
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            
            $stmt_g->bind_param("isssssssssssssssssssssssisssss", 
                $user_id, $nama, $jenis_kelamin, $nik, $tempat_lahir, $tanggal_lahir, 
                $nama_ibu_kandung, $agama, $status_pegawai, $alamat, $email, $no_hp, 
                $nip, $nuptk, $nrg, $npwp, $no_sk_pengangkatan, $tahun_masuk, 
                $pendidikan_terakhir, $nama_universitas, $jenis_gtk, $jabatan, $photo,
                $status_perkawinan, $jumlah_anak, $nama_pasangan, $no_hp_pasangan,
                $doc_sk_pertama, $doc_buku_rekening, $doc_npwp
            );
            $stmt_g->execute();
            $guru_id = $stmt_g->insert_id;
            
            // 5. Link Mapel yang dipilih ke Guru ini
            if (!empty($mapel_ids)) {
                $stmt_m = $koneksi->prepare("UPDATE mapel SET guru_id = ? WHERE id = ?");
                foreach ($mapel_ids as $m_id) {
                    $m_id = (int)$m_id;
                    $stmt_m->bind_param("ii", $guru_id, $m_id);
                    $stmt_m->execute();
                }
            }
            
            $success = "Registrasi berhasil! Silakan login.";
        } else {
            $error = "Terjadi kesalahan sistem.";
        }
    }
}

$mapels = [];
$m_res = $koneksi->query("
    SELECT m.id, m.nama_mapel, 
           (SELECT GROUP_CONCAT(k.nama_kelas SEPARATOR ', ') FROM mapel_kelas mk JOIN kelas k ON mk.kelas_id = k.id WHERE mk.mapel_id = m.id) as daftar_kelas
    FROM mapel m 
    WHERE m.guru_id IS NULL OR m.guru_id = 0
    ORDER BY m.nama_mapel
");
while ($m = $m_res->fetch_assoc()) $mapels[] = $m;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrasi Guru - SMS (School Management System)</title>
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
        .form-control:focus, .form-select:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 12px 16px;
        }
        .btn-primary:hover {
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
            <a class="navbar-brand text-white mb-0 text-decoration-none" href="#">SMS (School Management System)</a>
        </div>
    </header>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-lg-10 col-xl-9">
                <div class="card login-card overflow-hidden">
                    <div class="card-header">
                        <img src="assets/img/logo%20%202.png" alt="Logo SMS (School Management System)" class="login-logo" style="width: 80px; height: auto; margin-bottom: 16px;">
                        <h3 class="mb-1 fw-semibold">Registrasi Akun Guru & Tendik</h3>
                        <p class="mb-0 text-white-75">SMS (School Management System)</p>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger border-0 shadow-sm py-3 mb-4">
                                <i class="fas fa-exclamation-circle me-1"></i> <?= $error ?>
                            </div>
                        <?php endif; ?>
                        <?php if($success): ?>
                            <div class="alert alert-success border-0 shadow-sm py-3 mb-4">
                                <i class="fas fa-check-circle me-1"></i> <?= $success ?> <a href="login.php" class="alert-link fw-bold">Klik di sini untuk Login</a>
                            </div>
                        <?php else: ?>
                        <form method="POST" enctype="multipart/form-data">
                            <div class="row">
                                <!-- Section 1: Informasi Login -->
                                <div class="col-12 mb-3">
                                    <h5 class="text-primary border-bottom pb-2 fw-bold"><i class="fas fa-key me-2"></i>Informasi Akun Login</h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Username Login *</label>
                                    <input type="text" class="form-control" name="username" required placeholder="Gunakan username unik untuk masuk...">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Password *</label>
                                    <input type="password" class="form-control" name="password" required placeholder="Minimal 6 karakter...">
                                </div>

                                <!-- Section 2: Informasi Pribadi -->
                                <div class="col-12 mt-3 mb-3">
                                    <h5 class="text-primary border-bottom pb-2 fw-bold"><i class="fas fa-user-circle me-2"></i>Informasi Pribadi</h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label fw-bold">Nama Lengkap (Sesuai Ijazah) *</label>
                                    <input type="text" name="nama" class="form-control" required placeholder="Nama beserta gelar lengkap...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label fw-bold">NIK (No. KTP) *</label>
                                    <input type="text" name="nik" class="form-control" required placeholder="16 digit NIK...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label fw-bold">Jenis Kelamin *</label>
                                    <select name="jenis_kelamin" class="form-select" required>
                                        <option value="">-- Pilih --</option>
                                        <option value="Laki-laki">Laki-laki</option>
                                        <option value="Perempuan">Perempuan</option>
                                    </select>
                                </div>
                                
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Tempat Lahir</label>
                                    <input type="text" name="tempat_lahir" class="form-control" placeholder="Kota/Kabupaten lahir...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Tanggal Lahir</label>
                                    <input type="date" name="tanggal_lahir" class="form-control">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Nama Ibu Kandung</label>
                                    <input type="text" name="nama_ibu_kandung" class="form-control" placeholder="Nama ibu kandung...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Agama</label>
                                    <select name="agama" class="form-select">
                                        <option value="Islam">Islam</option>
                                        <option value="Kristen">Kristen</option>
                                        <option value="Katolik">Katolik</option>
                                        <option value="Hindu">Hindu</option>
                                        <option value="Buddha">Buddha</option>
                                        <option value="Konghucu">Konghucu</option>
                                    </select>
                                </div>

                                <div class="col-md-12 mb-3">
                                    <label class="form-label">Alamat Lengkap</label>
                                    <textarea name="alamat" class="form-control" rows="2" placeholder="Nama jalan, RT/RW, Dusun, Desa, Kecamatan..."></textarea>
                                </div>

                                <!-- Section 3: Informasi Keluarga -->
                                <div class="col-12 mt-3 mb-3">
                                    <h5 class="text-primary border-bottom pb-2 fw-bold"><i class="fas fa-users me-2"></i>Informasi Keluarga (Opsional)</h5>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Status Perkawinan</label>
                                    <select name="status_perkawinan" class="form-select">
                                        <option value="">-- Pilih --</option>
                                        <option value="Belum Kawin">Belum Kawin</option>
                                        <option value="Kawin">Kawin</option>
                                        <option value="Cerai Hidup">Cerai Hidup</option>
                                        <option value="Cerai Mati">Cerai Mati</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Jumlah Anak</label>
                                    <input type="number" name="jumlah_anak" class="form-control" min="0" max="20" value="0">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Nama Suami/Istri</label>
                                    <input type="text" name="nama_pasangan" class="form-control" placeholder="Nama pasangan...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">No. HP Suami/Istri</label>
                                    <input type="text" name="no_hp_pasangan" class="form-control" placeholder="No HP pasangan...">
                                </div>

                                <!-- Section 4: Kontak -->
                                <div class="col-12 mt-3 mb-3">
                                    <h5 class="text-primary border-bottom pb-2 fw-bold"><i class="fas fa-address-book me-2"></i>Kontak</h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">No. HP / WhatsApp</label>
                                    <input type="text" name="no_hp" class="form-control" placeholder="No HP/WA aktif...">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="email" class="form-control" placeholder="Alamat email aktif...">
                                </div>

                                <!-- Section 5: Kepegawaian -->
                                <div class="col-12 mt-3 mb-3">
                                    <h5 class="text-primary border-bottom pb-2 fw-bold"><i class="fas fa-briefcase me-2"></i>Data Kepegawaian</h5>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Jenis GTK</label>
                                    <select name="jenis_gtk" class="form-select">
                                        <option value="Guru">Guru</option>
                                        <option value="Tendik">Tenaga Kependidikan</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Status Pegawai</label>
                                    <select name="status_pegawai" class="form-select">
                                        <option value="Honorer">Honorer</option>
                                        <option value="GTY/PTY">GTY/PTY</option>
                                        <option value="GTT/PTT">GTT/PTT</option>
                                        <option value="Guru Bantu Sekolah">Guru Bantu Sekolah</option>
                                        <option value="Tenaga Bantu Sekolah">Tenaga Bantu Sekolah</option>
                                        <option value="PNS">PNS</option>
                                        <option value="PPPK">PPPK</option>
                                    </select>
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Jabatan</label>
                                    <input type="text" name="jabatan" class="form-control" placeholder="Cth: Guru Mapel, Staff TU" value="Guru Mapel">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Pendidikan Terakhir</label>
                                    <input type="text" name="pendidikan_terakhir" class="form-control" placeholder="Cth: S1 Pendidikan Matematika">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Nama Universitas</label>
                                    <input type="text" name="nama_universitas" class="form-control" placeholder="Cth: Universitas Terbuka">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">NIP (Opsional)</label>
                                    <input type="text" name="nip" class="form-control" placeholder="Isi jika PNS/PPPK...">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">NUPTK (Opsional)</label>
                                    <input type="text" name="nuptk" class="form-control">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">NRG (Opsional)</label>
                                    <input type="text" name="nrg" class="form-control">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">NPWP (Opsional)</label>
                                    <input type="text" name="npwp" class="form-control">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">No SK Pengangkatan (Opsional)</label>
                                    <input type="text" name="no_sk_pengangkatan" class="form-control">
                                </div>
                                <div class="col-md-3 mb-3">
                                    <label class="form-label">Tahun Masuk</label>
                                    <input type="number" name="tahun_masuk" class="form-control" min="1980" max="2099" value="<?= date('Y') ?>">
                                </div>

                                <!-- Section 6: Berkas Dokumen -->
                                <div class="col-12 mt-3 mb-3">
                                    <h5 class="text-primary border-bottom pb-2 fw-bold"><i class="fas fa-file-pdf me-2"></i>Berkas Dokumen Pendukung (Format: PDF, JPG, PNG)</h5>
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Foto Profil (JPG/PNG)</label>
                                    <input type="file" name="photo" class="form-control" accept="image/*">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Dokumen SK Pertama</label>
                                    <input type="file" name="doc_sk_pertama" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Dokumen Buku Rekening</label>
                                    <input type="file" name="doc_buku_rekening" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                </div>
                                <div class="col-md-6 mb-3">
                                    <label class="form-label">Dokumen NPWP</label>
                                    <input type="file" name="doc_npwp" class="form-control" accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                </div>

                                <!-- Section 7: Mata Pelajaran Diampu -->
                                <div class="col-12 mb-4 mt-3">
                                    <label class="form-label fw-bold border-bottom pb-2 d-block text-primary"><i class="fas fa-book me-2"></i>Pilih Mata Pelajaran yang Anda Ampu (Kosong = Belum Ada Pengampu)</label>
                                    <div class="p-3 border rounded" style="max-height: 220px; overflow-y: auto; background: rgba(255,255,255,0.85);">
                                        <?php if(count($mapels) > 0): ?>
                                            <?php foreach($mapels as $m): ?>
                                            <div class="form-check mb-2">
                                                <input class="form-check-input" type="checkbox" name="mapel_id[]" value="<?= $m['id'] ?>" id="m_<?= $m['id'] ?>">
                                                <label class="form-check-label" for="m_<?= $m['id'] ?>">
                                                    <strong><?= htmlspecialchars($m['nama_mapel']) ?></strong>
                                                    <br><small class="text-muted">Kelas: <?= htmlspecialchars($m['daftar_kelas'] ?: 'Belum di set kelas') ?></small>
                                                </label>
                                            </div>
                                            <?php endforeach; ?>
                                        <?php else: ?>
                                            <p class="text-muted small mb-0">Tidak ada mapel kosong. Jika mapel Anda belum ada, silakan hubungi Admin.</p>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                            
                            <button type="submit" class="btn btn-primary w-100 fw-bold py-3 mb-3 rounded-pill shadow-sm"><i class="fas fa-user-plus me-1"></i> DAFTAR SEKARANG</button>
                            <div class="text-center mb-2">
                                <a href="login.php" class="text-decoration-none fw-bold">Sudah punya akun? Kembali ke Login</a>
                            </div>
                        </form>
                        <?php endif; ?>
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
</body>
</html>
