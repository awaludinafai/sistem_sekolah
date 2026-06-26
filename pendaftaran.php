<?php
session_start();
require_once 'koneksi.php';

// Ambil Profil Instansi
$inst_res = $koneksi->query("SELECT nama_instansi, logo FROM instansi ORDER BY id DESC LIMIT 1");
$instansi = $inst_res->num_rows > 0 ? $inst_res->fetch_assoc() : ['nama_instansi' => 'SMS (School Management System)', 'logo' => ''];

$msg = '';
$msgType = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $jenis = $_POST['jenis']; // 'siswa' atau 'guru'
    $nama = bersihkan_input($_POST['nama']);
    $nomor_induk = bersihkan_input($_POST['nomor_induk']); // NISN untuk Siswa, NIP untuk Guru
    $password = $_POST['password'];
    $email = bersihkan_input($_POST['email']);
    
    // Validasi
    if(empty($nama) || empty($nomor_induk) || empty($password)) {
        $msg = "Nama, Nomor Induk (NISN/NIP), dan Password wajib diisi.";
        $msgType = "danger";
    } else {
        // Cek duplikasi di users (username)
        $stmt_cek = $koneksi->prepare("SELECT id FROM users WHERE username = ?");
        $stmt_cek->bind_param("s", $nomor_induk);
        $stmt_cek->execute();
        if ($stmt_cek->get_result()->num_rows > 0) {
            $msg = "Nomor Induk ($nomor_induk) sudah terdaftar. Silakan langsung Login.";
            $msgType = "warning";
        } else {
            // Cek duplikasi di tabel spesifik
            $duplikat = false;
            if ($jenis == 'siswa') {
                $cek_s = $koneksi->query("SELECT id FROM siswa WHERE nisn = '$nomor_induk'");
                if ($cek_s->num_rows > 0) $duplikat = true;
            } else {
                $cek_g = $koneksi->query("SELECT id FROM guru WHERE nip = '$nomor_induk'");
                if ($cek_g->num_rows > 0) $duplikat = true;
            }
            
            if ($duplikat) {
                $msg = "Data profil untuk Nomor Induk tersebut sudah ada. Silakan hubungi Admin.";
                $msgType = "warning";
            } else {
                // Proses Insert User
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                $stmt_u = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
                $stmt_u->bind_param("ssss", $nomor_induk, $hashed_password, $jenis, $nama);
                
                if ($stmt_u->execute()) {
                    $user_id = $stmt_u->insert_id;
                    
                    // Insert Biodata Awal
                    if ($jenis == 'siswa') {
                        $stmt_b = $koneksi->prepare("INSERT INTO siswa (user_id, nama, nisn, email, status_lulus) VALUES (?, ?, ?, ?, 'Belum Lulus')");
                        $stmt_b->bind_param("isss", $user_id, $nama, $nomor_induk, $email);
                        $stmt_b->execute();
                        
                        // Buatkan juga akun Ortu
                        $username_ortu = 'ortu_' . $nomor_induk;
                        $nama_ortu = "Orang Tua " . $nama;
                        $stmt_o = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, 'orang_tua', ?)");
                        $stmt_o->bind_param("sss", $username_ortu, $hashed_password, $nama_ortu);
                        $stmt_o->execute();
                    } else {
                        $stmt_b = $koneksi->prepare("INSERT INTO guru (user_id, nama, nip, email) VALUES (?, ?, ?, ?)");
                        $stmt_b->bind_param("isss", $user_id, $nama, $nomor_induk, $email);
                        $stmt_b->execute();
                    }
                    
                    $msg = "Pendaftaran berhasil! Akun Anda telah aktif. Silakan kembali ke halaman Login.";
                    $msgType = "success";
                } else {
                    $msg = "Terjadi kesalahan saat mendaftar. Coba lagi.";
                    $msgType = "danger";
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pendaftaran - <?= htmlspecialchars($instansi['nama_instansi']) ?></title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body {
            background: linear-gradient(135deg, #1e3c72 0%, #2a5298 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            padding: 20px 0;
        }
        .register-container {
            width: 100%;
            max-width: 500px;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
            backdrop-filter: blur(10px);
        }
        .logo-container {
            text-align: center;
            margin-bottom: 25px;
        }
        .logo-container img {
            width: 80px;
            height: 80px;
            object-fit: contain;
            margin-bottom: 15px;
        }
        .logo-icon {
            font-size: 60px;
            color: #1e3c72;
            margin-bottom: 15px;
        }
        .btn-register {
            background: #1e3c72;
            border: none;
            padding: 12px;
            font-weight: bold;
            letter-spacing: 1px;
            border-radius: 8px;
            transition: all 0.3s;
        }
        .btn-register:hover {
            background: #2a5298;
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(42, 82, 152, 0.4);
        }
    </style>
</head>
<body>

    <div class="register-container">
        <div class="logo-container">
            <?php if(!empty($instansi['logo'])): ?>
                <img src="uploads/instansi/<?= htmlspecialchars($instansi['logo']) ?>" alt="Logo Instansi">
            <?php else: ?>
                <i class="fas fa-school logo-icon"></i>
            <?php endif; ?>
            <h3 class="fw-bold text-dark mb-1">Pendaftaran Baru</h3>
            <p class="text-muted"><?= htmlspecialchars($instansi['nama_instansi']) ?></p>
        </div>

        <?php if($msg): ?>
            <div class="alert alert-<?= $msgType ?> alert-dismissible fade show" role="alert">
                <?= $msg ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <?php if($msgType != 'success'): ?>
        <form method="POST">
            <div class="mb-3">
                <label class="form-label fw-bold">Daftar Sebagai</label>
                <select name="jenis" id="jenis_daftar" class="form-select" required onchange="updateLabel()">
                    <option value="siswa">Siswa / Peserta Didik</option>
                    <option value="guru">Guru / Tenaga Pendidik</option>
                </select>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Nama Lengkap *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-user"></i></span>
                    <input type="text" name="nama" class="form-control" placeholder="Masukkan nama lengkap" required>
                </div>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold" id="label_induk">NISN *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-id-card"></i></span>
                    <input type="text" name="nomor_induk" class="form-control" placeholder="Masukkan Nomor Induk" required>
                </div>
                <small class="text-muted d-block mt-1">Nomor Induk akan digunakan sebagai Username Login.</small>
            </div>
            <div class="mb-3">
                <label class="form-label fw-bold">Email (Opsional)</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-envelope"></i></span>
                    <input type="email" name="email" class="form-control" placeholder="email@contoh.com">
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label fw-bold">Buat Password *</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="fas fa-lock"></i></span>
                    <input type="password" name="password" class="form-control" placeholder="Buat password login" required>
                </div>
            </div>
            <button type="submit" class="btn btn-primary btn-register w-100 text-white mb-3">DAFTAR SEKARANG</button>
        </form>
        <?php else: ?>
            <div class="text-center mt-4">
                <i class="fas fa-check-circle text-success" style="font-size: 5rem; margin-bottom: 20px;"></i>
                <p class="text-muted mb-4">Anda sekarang dapat menggunakan Username dan Password yang telah dibuat untuk masuk ke dalam sistem.</p>
            </div>
        <?php endif; ?>

        <div class="text-center mt-3">
            <span class="text-muted">Sudah punya akun? </span>
            <a href="login.php" class="text-decoration-none fw-bold" style="color: #1e3c72;">Login di sini</a>
        </div>
    </div>

    <!-- Bootstrap Bundle JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function updateLabel() {
            const jenis = document.getElementById('jenis_daftar').value;
            const label = document.getElementById('label_induk');
            if(jenis === 'guru') {
                label.innerText = 'NIP / NUPTK *';
            } else {
                label.innerText = 'NISN *';
            }
        }
    </script>
</body>
</html>
