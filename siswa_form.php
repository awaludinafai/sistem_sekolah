<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

// Pastikan struktur tabel siswa terupdate sebelum proses form
$updates = [
    "ALTER TABLE siswa ADD COLUMN status_lulus ENUM('Belum Lulus', 'Lulus', 'Tidak Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi') NOT NULL DEFAULT 'Belum Lulus' AFTER photo",
    "ALTER TABLE siswa ADD COLUMN nis VARCHAR(20) NULL AFTER nisn",
    "ALTER TABLE siswa ADD COLUMN tanggal_diterima DATE NULL AFTER tahun_masuk",
    "ALTER TABLE siswa ADD COLUMN no_kartu_bantuan VARCHAR(50) NULL",
    "ALTER TABLE siswa ADD COLUMN is_beasiswa ENUM('Tidak', 'Ya') NOT NULL DEFAULT 'Tidak'",
    "ALTER TABLE siswa ADD COLUMN jenis_beasiswa VARCHAR(100) NULL",
    "ALTER TABLE siswa ADD COLUMN alamat_domisili TEXT NULL AFTER alamat",
    "ALTER TABLE siswa ADD COLUMN doc_kk VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN doc_akte VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN doc_ktp_ayah VARCHAR(255) NULL",
    "ALTER TABLE siswa ADD COLUMN doc_ktp_ibu VARCHAR(255) NULL"
];
foreach ($updates as $q) {
    try { $koneksi->query($q); } catch (Exception $e) {}
}

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$siswa = null;

if ($id > 0) {
    $stmt = $koneksi->prepare("SELECT * FROM siswa WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $siswa = $stmt->get_result()->fetch_assoc();
    if (!$siswa) {
        header("Location: siswa.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    // Info Pribadi
    $nama = bersihkan_input($_POST['nama']);
    $nisn = bersihkan_input($_POST['nisn']);
    $nis = bersihkan_input($_POST['nis']);
    $kelas_id = !empty($_POST['kelas_id']) ? (int)$_POST['kelas_id'] : NULL;
    $nik = bersihkan_input($_POST['nik']);
    $jenis_kelamin = bersihkan_input($_POST['jenis_kelamin']);
    $tempat_lahir = bersihkan_input($_POST['tempat_lahir']);
    $tanggal_lahir = $_POST['tanggal_lahir'] ?: NULL;
    $tahun_masuk = bersihkan_input($_POST['tahun_masuk']);
    $tanggal_diterima = $_POST['tanggal_diterima'] ?: NULL;
    $asal_sekolah = bersihkan_input($_POST['asal_sekolah']);
    $agama = bersihkan_input($_POST['agama']);
    $jml_saudara_kandung = (int)$_POST['jml_saudara_kandung'];
    $jml_saudara_tiri = (int)$_POST['jml_saudara_tiri'];
    $anak_ke = !empty($_POST['anak_ke']) ? (int)$_POST['anak_ke'] : 1;
    $alamat = bersihkan_input($_POST['alamat']);
    $alamat_domisili = bersihkan_input($_POST['alamat_domisili']);
    $no_hp = bersihkan_input($_POST['no_hp']);
    $email = bersihkan_input($_POST['email']);
    
    // Cek duplikasi NISN di tabel siswa
    if (!empty($nisn)) {
        $stmt_cek_nisn = $koneksi->prepare("SELECT id, nama FROM siswa WHERE nisn = ? AND id != ?");
        $stmt_cek_nisn->bind_param("si", $nisn, $id);
        $stmt_cek_nisn->execute();
        $res_cek_nisn = $stmt_cek_nisn->get_result();
        if ($res_cek_nisn->num_rows > 0) {
            $existing_siswa = $res_cek_nisn->fetch_assoc();
            $nama_existing = $existing_siswa['nama'];
            die("<script>alert('Gagal: NISN $nisn sudah terdaftar di sistem atas nama $nama_existing!'); history.back();</script>");
        }
    }

    // Cek duplikasi NIS di tabel siswa (jika diisi)
    if (!empty($nis)) {
        $stmt_cek_nis = $koneksi->prepare("SELECT id, nama FROM siswa WHERE nis = ? AND id != ?");
        $stmt_cek_nis->bind_param("si", $nis, $id);
        $stmt_cek_nis->execute();
        $res_cek_nis = $stmt_cek_nis->get_result();
        if ($res_cek_nis->num_rows > 0) {
            $existing_siswa = $res_cek_nis->fetch_assoc();
            $nama_existing = $existing_siswa['nama'];
            die("<script>alert('Gagal: NIS $nis sudah terdaftar di sistem atas nama $nama_existing!'); history.back();</script>");
        }
    }
    
    // Ibu
    $nama_ibu = bersihkan_input($_POST['nama_ibu']);
    $tmp_tgl_lahir_ibu = bersihkan_input($_POST['tmp_tgl_lahir_ibu']);
    $ket_ibu = bersihkan_input($_POST['ket_ibu']);
    $pekerjaan_ibu = bersihkan_input($_POST['pekerjaan_ibu']);
    $pendidikan_ibu = bersihkan_input($_POST['pendidikan_ibu']);
    $penghasilan_ibu = bersihkan_input($_POST['penghasilan_ibu']);
    $alamat_ibu = bersihkan_input($_POST['alamat_ibu']);
    $no_hp_ibu = bersihkan_input($_POST['no_hp_ibu']);
    $email_ibu = bersihkan_input($_POST['email_ibu']);
    
    // Ayah
    $nama_ayah = bersihkan_input($_POST['nama_ayah']);
    $tmp_tgl_lahir_ayah = bersihkan_input($_POST['tmp_tgl_lahir_ayah']);
    $ket_ayah = bersihkan_input($_POST['ket_ayah']);
    $pekerjaan_ayah = bersihkan_input($_POST['pekerjaan_ayah']);
    $pendidikan_ayah = bersihkan_input($_POST['pendidikan_ayah']);
    $penghasilan_ayah = bersihkan_input($_POST['penghasilan_ayah']);
    $alamat_ayah = bersihkan_input($_POST['alamat_ayah']);
    $no_hp_ayah = bersihkan_input($_POST['no_hp_ayah']);
    $email_ayah = bersihkan_input($_POST['email_ayah']);
    
    // Wali
    $nama_wali = bersihkan_input($_POST['nama_wali']);
    $tmp_tgl_lahir_wali = bersihkan_input($_POST['tmp_tgl_lahir_wali']);
    $pekerjaan_wali = bersihkan_input($_POST['pekerjaan_wali']);
    $pendidikan_wali = bersihkan_input($_POST['pendidikan_wali']);
    $penghasilan_wali = bersihkan_input($_POST['penghasilan_wali']);
    $alamat_wali = bersihkan_input($_POST['alamat_wali']);
    $no_hp_wali = bersihkan_input($_POST['no_hp_wali']);
    $email_wali = bersihkan_input($_POST['email_wali']);
    
    // Fisik
    $tinggi_badan = (float)$_POST['tinggi_badan'];
    $berat_badan = (float)$_POST['berat_badan'];
    $lingkar_kepala = (float)$_POST['lingkar_kepala'];
    $no_kartu_bantuan = bersihkan_input($_POST['no_kartu_bantuan']);
    $is_beasiswa = isset($_POST['is_beasiswa']) ? bersihkan_input($_POST['is_beasiswa']) : 'Tidak';
    $jenis_beasiswa = $is_beasiswa == 'Ya' ? bersihkan_input($_POST['jenis_beasiswa']) : NULL;
    
    // Upload Files
    $upload_dir = 'uploads/siswa/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    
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
    
    $photo = upload_file('photo', $siswa['photo'] ?? '', $upload_dir);
    $doc_ijazah = upload_file('doc_ijazah', $siswa['doc_ijazah'] ?? '', $upload_dir);
    $doc_skl = upload_file('doc_skl', $siswa['doc_skl'] ?? '', $upload_dir);
    $doc_kk = upload_file('doc_kk', $siswa['doc_kk'] ?? '', $upload_dir);
    $doc_akte = upload_file('doc_akte', $siswa['doc_akte'] ?? '', $upload_dir);
    $doc_ktp_ayah = upload_file('doc_ktp_ayah', $siswa['doc_ktp_ayah'] ?? '', $upload_dir);
    $doc_ktp_ibu = upload_file('doc_ktp_ibu', $siswa['doc_ktp_ibu'] ?? '', $upload_dir);
    
    // Handle Multiple Kartu Bantuan
    $doc_bantuan_arr = [];
    if ($siswa && !empty($siswa['doc_bantuan'])) {
        $doc_bantuan_arr = json_decode($siswa['doc_bantuan'], true) ?: [];
    }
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

    // Auto Create User (Siswa dan Orang Tua)[cite: 1]
    $create_login = isset($_POST['create_login']) ? 1 : 0;
    $user_id = $siswa ? $siswa['user_id'] : NULL;

    if ($create_login && !$user_id) {
        $username = $nisn;
        
        // Cek Akun Siswa
        $cek_u = $koneksi->query("SELECT id FROM users WHERE username = '$username'");
        if ($cek_u->num_rows > 0) {
            $user_id = $cek_u->fetch_assoc()['id'];
            $cek_link = $koneksi->query("SELECT id FROM siswa WHERE user_id = $user_id");
            if ($cek_link->num_rows > 0 && (!$siswa || $siswa['user_id'] != $user_id)) {
                die("<script>alert('Gagal: NISN / Username ini sudah terhubung dengan data siswa lain!'); history.back();</script>");
            }
        } else {
            $password = password_hash('123456', PASSWORD_DEFAULT);
            $stmt_s = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, 'siswa', ?)");
            $stmt_s->bind_param("sss", $username, $password, $nama);
            $stmt_s->execute();
            $user_id = $stmt_s->insert_id;
        }
        
        // Cek Akun Orang Tua
        $username_ortu = 'ortu_' . $nisn;
        $cek_o = $koneksi->query("SELECT id FROM users WHERE username = '$username_ortu'");
        if ($cek_o->num_rows == 0) {
            $nama_ortu = "Orang Tua " . $nama;
            $password = password_hash('123456', PASSWORD_DEFAULT);
            $stmt_o = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, 'orang_tua', ?)");
            $stmt_o->bind_param("sss", $username_ortu, $password, $nama_ortu);
            $stmt_o->execute();
        }
    } elseif ($user_id) {
        $koneksi->query("UPDATE users SET nama_lengkap = '$nama' WHERE id = $user_id");
    }

    if ($id > 0) {
        // UPDATE
        $sql = "UPDATE siswa SET 
            nama=?, nisn=?, nis=?, kelas_id=?, nik=?, jenis_kelamin=?, tempat_lahir=?, tanggal_lahir=?, tahun_masuk=?, tanggal_diterima=?, asal_sekolah=?, agama=?, 
            jml_saudara_kandung=?, jml_saudara_tiri=?, anak_ke=?, alamat=?, alamat_domisili=?, no_hp=?, email=?,
            nama_ibu=?, tmp_tgl_lahir_ibu=?, ket_ibu=?, pekerjaan_ibu=?, pendidikan_ibu=?, penghasilan_ibu=?, alamat_ibu=?, no_hp_ibu=?, email_ibu=?,
            nama_ayah=?, tmp_tgl_lahir_ayah=?, ket_ayah=?, pekerjaan_ayah=?, pendidikan_ayah=?, penghasilan_ayah=?, alamat_ayah=?, no_hp_ayah=?, email_ayah=?,
            nama_wali=?, tmp_tgl_lahir_wali=?, pekerjaan_wali=?, pendidikan_wali=?, penghasilan_wali=?, alamat_wali=?, no_hp_wali=?, email_wali=?,
            tinggi_badan=?, berat_badan=?, lingkar_kepala=?, is_beasiswa=?, jenis_beasiswa=?, doc_ijazah=?, doc_skl=?, no_kartu_bantuan=?, doc_bantuan=?, photo=?, doc_kk=?, doc_akte=?, doc_ktp_ayah=?, doc_ktp_ibu=?
            WHERE id=?";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("sssissssssssiiissssssssssssssssssssssssssssssdddsssssssssssi", 
            $nama, $nisn, $nis, $kelas_id, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $tahun_masuk, $tanggal_diterima, $asal_sekolah, $agama, 
            $jml_saudara_kandung, $jml_saudara_tiri, $anak_ke, $alamat, $alamat_domisili, $no_hp, $email,
            $nama_ibu, $tmp_tgl_lahir_ibu, $ket_ibu, $pekerjaan_ibu, $pendidikan_ibu, $penghasilan_ibu, $alamat_ibu, $no_hp_ibu, $email_ibu,
            $nama_ayah, $tmp_tgl_lahir_ayah, $ket_ayah, $pekerjaan_ayah, $pendidikan_ayah, $penghasilan_ayah, $alamat_ayah, $no_hp_ayah, $email_ayah,
            $nama_wali, $tmp_tgl_lahir_wali, $pekerjaan_wali, $pendidikan_wali, $penghasilan_wali, $alamat_wali, $no_hp_wali, $email_wali,
            $tinggi_badan, $berat_badan, $lingkar_kepala, $is_beasiswa, $jenis_beasiswa, $doc_ijazah, $doc_skl, $no_kartu_bantuan, $doc_bantuan, $photo, $doc_kk, $doc_akte, $doc_ktp_ayah, $doc_ktp_ibu, $id
        );
        $stmt->execute();
        header("Location: siswa.php?msg=updated");
    } else {
        // INSERT
        $sql = "INSERT INTO siswa (
            user_id, nama, nisn, nis, kelas_id, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, tahun_masuk, tanggal_diterima, asal_sekolah, agama, 
            jml_saudara_kandung, jml_saudara_tiri, anak_ke, alamat, alamat_domisili, no_hp, email,
            nama_ibu, tmp_tgl_lahir_ibu, ket_ibu, pekerjaan_ibu, pendidikan_ibu, penghasilan_ibu, alamat_ibu, no_hp_ibu, email_ibu,
            nama_ayah, tmp_tgl_lahir_ayah, ket_ayah, pekerjaan_ayah, pendidikan_ayah, penghasilan_ayah, alamat_ayah, no_hp_ayah, email_ayah,
            nama_wali, tmp_tgl_lahir_wali, pekerjaan_wali, pendidikan_wali, penghasilan_wali, alamat_wali, no_hp_wali, email_wali,
            tinggi_badan, berat_badan, lingkar_kepala, is_beasiswa, jenis_beasiswa, doc_ijazah, doc_skl, no_kartu_bantuan, doc_bantuan, photo, doc_kk, doc_akte, doc_ktp_ayah, doc_ktp_ibu
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $koneksi->prepare($sql);
        $stmt->bind_param("isssissssssssiiissssssssssssssssssssssssssssssdddsssssssssss", 
            $user_id, $nama, $nisn, $nis, $kelas_id, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $tahun_masuk, $tanggal_diterima, $asal_sekolah, $agama, 
            $jml_saudara_kandung, $jml_saudara_tiri, $anak_ke, $alamat, $alamat_domisili, $no_hp, $email,
            $nama_ibu, $tmp_tgl_lahir_ibu, $ket_ibu, $pekerjaan_ibu, $pendidikan_ibu, $penghasilan_ibu, $alamat_ibu, $no_hp_ibu, $email_ibu,
            $nama_ayah, $tmp_tgl_lahir_ayah, $ket_ayah, $pekerjaan_ayah, $pendidikan_ayah, $penghasilan_ayah, $alamat_ayah, $no_hp_ayah, $email_ayah,
            $nama_wali, $tmp_tgl_lahir_wali, $pekerjaan_wali, $pendidikan_wali, $penghasilan_wali, $alamat_wali, $no_hp_wali, $email_wali,
            $tinggi_badan, $berat_badan, $lingkar_kepala, $is_beasiswa, $jenis_beasiswa, $doc_ijazah, $doc_skl, $no_kartu_bantuan, $doc_bantuan, $photo, $doc_kk, $doc_akte, $doc_ktp_ayah, $doc_ktp_ibu
        );
        $stmt->execute();
        header("Location: siswa.php?msg=added");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$kelases = [];
$k_res = $koneksi->query("
    SELECT k.id, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM kelas k 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id 
    ORDER BY k.tingkat, k.nama_kelas
");
while ($k = $k_res->fetch_assoc()) $kelases[] = $k;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $id > 0 ? 'Edit' : 'Tambah' ?> Biodata Siswa</h3>
    <a href="siswa.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-custom">
    <div class="card-body-custom">
        <form method="POST" enctype="multipart/form-data">
            <!-- TAB DATA PRIBADI -->
            <div>
                <h5 class="text-primary border-bottom pb-2 mb-4">Data Pribadi Siswa</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Nama Lengkap Siswa *</label>
                            <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($siswa['nama'] ?? '') ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">NISN *</label>
                            <input type="text" name="nisn" class="form-control" required value="<?= htmlspecialchars($siswa['nisn'] ?? '') ?>">
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">NIS (Opsional)</label>
                            <input type="text" name="nis" class="form-control" value="<?= htmlspecialchars($siswa['nis'] ?? '') ?>">
                        </div>
                        
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Kelas Saat Ini</label>
                            <select name="kelas_id" class="form-select">
                                <option value="">-- Pilih Kelas --</option>
                                <?php foreach($kelases as $k): ?>
                                    <?php $label = htmlspecialchars($k['nama_kelas']) . (!empty($k['nama_jurusan']) ? ' (' . htmlspecialchars($k['nama_jurusan']) . ')' : ''); ?>
                                    <option value="<?= $k['id'] ?>" <?= ($siswa['kelas_id'] ?? '') == $k['id'] ? 'selected' : '' ?>><?= $label ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">NIK Siswa</label>
                            <input type="text" name="nik" class="form-control" value="<?= htmlspecialchars($siswa['nik'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jenis Kelamin *</label>
                            <select name="jenis_kelamin" class="form-select" required>
                                <option value="">-- Pilih --</option>
                                <option value="Laki-laki" <?= ($siswa['jenis_kelamin'] ?? '') == 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                                <option value="Perempuan" <?= ($siswa['jenis_kelamin'] ?? '') == 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                            </select>
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tempat Lahir</label>
                            <input type="text" name="tempat_lahir" class="form-control" value="<?= htmlspecialchars($siswa['tempat_lahir'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tanggal Lahir</label>
                            <input type="date" name="tanggal_lahir" class="form-control" value="<?= htmlspecialchars($siswa['tanggal_lahir'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tahun Masuk / Ajaran Masuk</label>
                            <select name="tahun_masuk" class="form-select">
                                <option value="">-- Pilih Tahun Pelajaran --</option>
                                <?php
                                $tp_res = $koneksi->query("SELECT DISTINCT tahun_ajaran FROM tahun_pelajaran ORDER BY tahun_ajaran DESC");
                                while ($tp = $tp_res->fetch_assoc()) {
                                    $sel = ($siswa['tahun_masuk'] ?? '') == $tp['tahun_ajaran'] ? 'selected' : '';
                                    echo "<option value='" . htmlspecialchars($tp['tahun_ajaran']) . "' $sel>" . htmlspecialchars($tp['tahun_ajaran']) . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Tanggal Diterima</label>
                            <input type="date" name="tanggal_diterima" class="form-control" value="<?= htmlspecialchars($siswa['tanggal_diterima'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Agama</label>
                            <select name="agama" class="form-select">
                                <option value="">-- Pilih Agama --</option>
                                <?php
                                $agamas = ['Islam', 'Kristen', 'Katolik', 'Hindu', 'Buddha', 'Konghucu'];
                                foreach ($agamas as $a) {
                                    $sel = ($siswa['agama'] ?? '') == $a ? 'selected' : '';
                                    echo "<option value='$a' $sel>$a</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Sekolah Asal</label>
                            <input type="text" name="asal_sekolah" class="form-control" value="<?= htmlspecialchars($siswa['asal_sekolah'] ?? '') ?>">
                        </div>

                        <div class="col-md-4 mb-3">
                            <label class="form-label">Anak Ke-</label>
                            <input type="number" name="anak_ke" class="form-control" min="1" value="<?= htmlspecialchars($siswa['anak_ke'] ?? 1) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jml Sdr Kandung</label>
                            <input type="number" name="jml_saudara_kandung" class="form-control" min="0" value="<?= htmlspecialchars($siswa['jml_saudara_kandung'] ?? 0) ?>">
                        </div>
                        <div class="col-md-4 mb-3">
                            <label class="form-label">Jml Sdr Tiri</label>
                            <input type="number" name="jml_saudara_tiri" class="form-control" min="0" value="<?= htmlspecialchars($siswa['jml_saudara_tiri'] ?? 0) ?>">
                        </div>

                        <div class="col-md-12 mb-3">
                            <label class="form-label">Alamat Lengkap (Sesuai KK) (Opsional)</label>
                            <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($siswa['alamat'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Alamat Domisili</label>
                            <textarea name="alamat_domisili" class="form-control" rows="2" placeholder="Tulis alamat domisili jika berbeda dengan alamat KK..."><?= htmlspecialchars($siswa['alamat_domisili'] ?? '') ?></textarea>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">No HP Siswa</label>
                            <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($siswa['no_hp'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email Siswa</label>
                            <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($siswa['email'] ?? '') ?>">
                        </div>
                    </div>
                </div>

                <!-- TAB DATA ORANG TUA / WALI -->
                <hr class="mt-5 mb-4 border-2">
                <div id="ortu">
                    <h4 class="text-primary mb-3">Data Orang Tua / Wali</h4>
                    <!-- IBU KANDUNG -->
                    <h5 class="text-primary border-bottom pb-2 mt-2">Data Ibu Kandung (Opsional)</h5>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Nama Ibu Kandung</label>
                            <input type="text" name="nama_ibu" class="form-control" value="<?= htmlspecialchars($siswa['nama_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Tempat, Tanggal Lahir Ibu</label>
                            <input type="text" name="tmp_tgl_lahir_ibu" class="form-control" value="<?= htmlspecialchars($siswa['tmp_tgl_lahir_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label">Keterangan</label>
                            <select name="ket_ibu" class="form-select">
                                <option value="Masih Hidup" <?= ($siswa['ket_ibu']??'') == 'Masih Hidup' ? 'selected':'' ?>>Hidup</option>
                                <option value="Sudah Meninggal" <?= ($siswa['ket_ibu']??'') == 'Sudah Meninggal' ? 'selected':'' ?>>Meninggal</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Pendidikan Terakhir</label>
                            <input type="text" name="pendidikan_ibu" class="form-control" value="<?= htmlspecialchars($siswa['pendidikan_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Pekerjaan</label>
                            <input type="text" name="pekerjaan_ibu" class="form-control" value="<?= htmlspecialchars($siswa['pekerjaan_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Penghasilan (Opsional)</label>
                            <input type="text" name="penghasilan_ibu" class="form-control" value="<?= htmlspecialchars($siswa['penghasilan_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">No HP Ibu</label>
                            <input type="text" name="no_hp_ibu" class="form-control" value="<?= htmlspecialchars($siswa['no_hp_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Email Ibu</label>
                            <input type="email" name="email_ibu" class="form-control" value="<?= htmlspecialchars($siswa['email_ibu'] ?? '') ?>">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Alamat Ibu (Jika berbeda dengan siswa)</label>
                            <textarea name="alamat_ibu" class="form-control" rows="1"><?= htmlspecialchars($siswa['alamat_ibu'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- AYAH KANDUNG -->
                    <h5 class="text-primary border-bottom pb-2 mt-4">Data Ayah Kandung (Opsional)</h5>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Nama Ayah Kandung</label>
                            <input type="text" name="nama_ayah" class="form-control" value="<?= htmlspecialchars($siswa['nama_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Tempat, Tanggal Lahir Ayah</label>
                            <input type="text" name="tmp_tgl_lahir_ayah" class="form-control" value="<?= htmlspecialchars($siswa['tmp_tgl_lahir_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-2 mb-2">
                            <label class="form-label">Keterangan</label>
                            <select name="ket_ayah" class="form-select">
                                <option value="Masih Hidup" <?= ($siswa['ket_ayah']??'') == 'Masih Hidup' ? 'selected':'' ?>>Hidup</option>
                                <option value="Sudah Meninggal" <?= ($siswa['ket_ayah']??'') == 'Sudah Meninggal' ? 'selected':'' ?>>Meninggal</option>
                            </select>
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Pendidikan Terakhir</label>
                            <input type="text" name="pendidikan_ayah" class="form-control" value="<?= htmlspecialchars($siswa['pendidikan_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Pekerjaan</label>
                            <input type="text" name="pekerjaan_ayah" class="form-control" value="<?= htmlspecialchars($siswa['pekerjaan_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Penghasilan (Opsional)</label>
                            <input type="text" name="penghasilan_ayah" class="form-control" value="<?= htmlspecialchars($siswa['penghasilan_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">No HP Ayah</label>
                            <input type="text" name="no_hp_ayah" class="form-control" value="<?= htmlspecialchars($siswa['no_hp_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Email Ayah</label>
                            <input type="email" name="email_ayah" class="form-control" value="<?= htmlspecialchars($siswa['email_ayah'] ?? '') ?>">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Alamat Ayah (Jika berbeda dengan siswa)</label>
                            <textarea name="alamat_ayah" class="form-control" rows="1"><?= htmlspecialchars($siswa['alamat_ayah'] ?? '') ?></textarea>
                        </div>
                    </div>

                    <!-- WALI -->
                    <h5 class="text-primary border-bottom pb-2 mt-4">Data Wali (Opsional)</h5>
                    <div class="row">
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Nama Wali</label>
                            <input type="text" name="nama_wali" class="form-control" value="<?= htmlspecialchars($siswa['nama_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Tempat, Tanggal Lahir Wali</label>
                            <input type="text" name="tmp_tgl_lahir_wali" class="form-control" value="<?= htmlspecialchars($siswa['tmp_tgl_lahir_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Pendidikan Terakhir</label>
                            <input type="text" name="pendidikan_wali" class="form-control" value="<?= htmlspecialchars($siswa['pendidikan_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Pekerjaan</label>
                            <input type="text" name="pekerjaan_wali" class="form-control" value="<?= htmlspecialchars($siswa['pekerjaan_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Penghasilan (Opsional)</label>
                            <input type="text" name="penghasilan_wali" class="form-control" value="<?= htmlspecialchars($siswa['penghasilan_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">No HP Wali</label>
                            <input type="text" name="no_hp_wali" class="form-control" value="<?= htmlspecialchars($siswa['no_hp_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-6 mb-2">
                            <label class="form-label">Email Wali</label>
                            <input type="email" name="email_wali" class="form-control" value="<?= htmlspecialchars($siswa['email_wali'] ?? '') ?>">
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Alamat Wali</label>
                            <textarea name="alamat_wali" class="form-control" rows="1"><?= htmlspecialchars($siswa['alamat_wali'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- TAB FISIK & BERKAS -->
                <hr class="mt-5 mb-4 border-2">
                <div id="fisik">
                    <h4 class="text-primary mb-3">Fisik & Berkas</h4>
                    <h5 class="text-primary border-bottom pb-2 mt-2">Data Fisik (Opsional)</h5>
                    <div class="row mb-4">
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Tinggi Badan (cm)</label>
                            <input type="number" step="0.1" name="tinggi_badan" class="form-control" value="<?= htmlspecialchars($siswa['tinggi_badan'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Berat Badan (kg)</label>
                            <input type="number" step="0.1" name="berat_badan" class="form-control" value="<?= htmlspecialchars($siswa['berat_badan'] ?? '') ?>">
                        </div>
                        <div class="col-md-4 mb-2">
                            <label class="form-label">Lingkar Kepala (cm)</label>
                            <input type="number" step="0.1" name="lingkar_kepala" class="form-control" value="<?= htmlspecialchars($siswa['lingkar_kepala'] ?? '') ?>">
                        </div>
                    </div>

                    <h5 class="text-primary border-bottom pb-2 mt-4">Informasi Beasiswa (Opsional)</h5>
                    <div class="row mb-4">
                        <div class="col-md-6 mb-2">
                            <label class="form-label fw-bold">Apakah Siswa Penerima Beasiswa?</label>
                            <select name="is_beasiswa" id="is_beasiswa" class="form-select" onchange="toggleBeasiswaField()">
                                <option value="Tidak" <?= ($siswa['is_beasiswa'] ?? 'Tidak') == 'Tidak' ? 'selected' : '' ?>>Tidak</option>
                                <option value="Ya" <?= ($siswa['is_beasiswa'] ?? 'Tidak') == 'Ya' ? 'selected' : '' ?>>Ya</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-2" id="jenis_beasiswa_container" style="<?= ($siswa['is_beasiswa'] ?? 'Tidak') == 'Ya' ? '' : 'display: none;' ?>">
                            <label class="form-label fw-bold">Jenis/Nama Beasiswa</label>
                            <input type="text" name="jenis_beasiswa" class="form-control" value="<?= htmlspecialchars($siswa['jenis_beasiswa'] ?? '') ?>" placeholder="Contoh: KIP Kuliah, Prestasi Akademik, Pemda">
                        </div>
                    </div>

                    <h5 class="text-primary border-bottom pb-2">Upload Berkas / Dokumen (Opsional)</h5>
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">1. Pas Foto Siswa</label>
                            <input type="file" name="photo" class="form-control" accept="image/*">
                            <?php if(!empty($siswa['photo'])): ?>
                                <img src="uploads/siswa/<?= $siswa['photo'] ?>" height="60" class="mt-2 rounded" alt="Foto">
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">2. Dokumen Ijazah (Image/PDF)</label>
                            <input type="file" name="doc_ijazah" class="form-control" accept="image/*,.pdf">
                            <?php if(!empty($siswa['doc_ijazah'])): ?>
                                <a href="uploads/siswa/<?= $siswa['doc_ijazah'] ?>" target="_blank" class="d-block mt-2 small text-primary"><i class="fas fa-file-alt"></i> Lihat Ijazah Tersimpan</a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">3. Dokumen SKL (Image/PDF)</label>
                            <input type="file" name="doc_skl" class="form-control" accept="image/*,.pdf">
                            <?php if(!empty($siswa['doc_skl'])): ?>
                                <a href="uploads/siswa/<?= $siswa['doc_skl'] ?>" target="_blank" class="d-block mt-2 small text-primary"><i class="fas fa-file-alt"></i> Lihat SKL Tersimpan</a>
                            <?php endif; ?>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">4. Nomor Kartu Bantuan (KIP/PIP/KKS dll - Opsional)</label>
                            <input type="text" name="no_kartu_bantuan" class="form-control" value="<?= htmlspecialchars($siswa['no_kartu_bantuan'] ?? '') ?>" placeholder="Contoh: KIP-1234567">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">5. Upload Kartu Bantuan (KIP/PIP dll)</label>
                            <input type="file" name="doc_bantuan[]" class="form-control" accept="image/*,.pdf" multiple>
                            <small class="text-muted">Bisa pilih lebih dari 1 file</small>
                            <?php 
                            if(!empty($siswa['doc_bantuan'])) {
                                $bantuans = json_decode($siswa['doc_bantuan'], true);
                                if (is_array($bantuans)) {
                                    echo "<div class='mt-2'>";
                                    foreach($bantuans as $idx => $b) {
                                        echo "<a href='uploads/siswa/$b' target='_blank' class='d-block small text-primary mb-1'><i class='fas fa-file-alt'></i> File Bantuan ".($idx+1)."</a>";
                                    }
                                    echo "</div>";
                                }
                            }
                            ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">6. Kartu Keluarga (KK)</label>
                            <input type="file" name="doc_kk" class="form-control" accept="image/*,.pdf">
                            <?php if(!empty($siswa['doc_kk'])): ?>
                                <a href="uploads/siswa/<?= $siswa['doc_kk'] ?>" target="_blank" class="d-block mt-2 small text-primary"><i class="fas fa-file-alt"></i> Lihat KK Tersimpan</a>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">7. Akte Kelahiran</label>
                            <input type="file" name="doc_akte" class="form-control" accept="image/*,.pdf">
                            <?php if(!empty($siswa['doc_akte'])): ?>
                                <a href="uploads/siswa/<?= $siswa['doc_akte'] ?>" target="_blank" class="d-block mt-2 small text-primary"><i class="fas fa-file-alt"></i> Lihat Akte Tersimpan</a>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">8. KTP Ayah</label>
                            <input type="file" name="doc_ktp_ayah" class="form-control" accept="image/*,.pdf">
                            <?php if(!empty($siswa['doc_ktp_ayah'])): ?>
                                <a href="uploads/siswa/<?= $siswa['doc_ktp_ayah'] ?>" target="_blank" class="d-block mt-2 small text-primary"><i class="fas fa-file-alt"></i> Lihat KTP Ayah Tersimpan</a>
                            <?php endif; ?>
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold">9. KTP Ibu</label>
                            <input type="file" name="doc_ktp_ibu" class="form-control" accept="image/*,.pdf">
                            <?php if(!empty($siswa['doc_ktp_ibu'])): ?>
                                <a href="uploads/siswa/<?= $siswa['doc_ktp_ibu'] ?>" target="_blank" class="d-block mt-2 small text-primary"><i class="fas fa-file-alt"></i> Lihat KTP Ibu Tersimpan</a>
                            <?php endif; ?>
                        </div>
                        
                        <div class="col-12 mt-3">
                            <?php if(!$id || ($id && !$siswa['user_id'])): ?>
                                <div class="form-check form-switch p-3 bg-light rounded border">
                                    <input class="form-check-input" type="checkbox" id="create_login" name="create_login" value="1" checked style="margin-left:0; margin-right:10px;">
                                    <label class="form-check-label fw-bold" for="create_login">Buatkan Akun Login Siswa & Orang Tua (Otomatis)</label>
                                    <p class="text-muted mb-0 small mt-1">Username Siswa = NISN | Username Ortu = ortu_NISN. Password default = 123456</p>
                                </div>
                            <?php else: ?>
                                <div class="alert alert-info">Siswa ini sudah memiliki akun sistem yang terhubung.</div>
                            <?php endif; ?>
                        </div>
                    </div>
            </div>
            
            <hr class="mt-5 mb-4 border-2">
            <div class="text-end">
                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i> Simpan Biodata Siswa</button>
            </div>
        </form>
    </div>
</div>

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
</script>

<?php include 'layouts/footer.php'; ?>