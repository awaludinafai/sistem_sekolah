<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$guru = null;

if ($id > 0) {
    $stmt = $koneksi->prepare("SELECT * FROM guru WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $guru = $stmt->get_result()->fetch_assoc();
    if (!$guru) {
        header("Location: guru.php");
        exit;
    }
}

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama = bersihkan_input($_POST['nama']);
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
    $tahun_masuk = bersihkan_input($_POST['tahun_masuk']) ?: NULL;
    $pendidikan_terakhir = bersihkan_input($_POST['pendidikan_terakhir']);
    $nama_universitas = bersihkan_input($_POST['nama_universitas']);
    $jenis_gtk = bersihkan_input($_POST['jenis_gtk']);
    $jabatan = bersihkan_input($_POST['jabatan']);
    
    // Informasi Keluarga
    $status_perkawinan = bersihkan_input($_POST['status_perkawinan']);
    $jumlah_anak = !empty($_POST['jumlah_anak']) ? (int)$_POST['jumlah_anak'] : 0;
    $nama_pasangan = bersihkan_input($_POST['nama_pasangan']);
    $no_hp_pasangan = bersihkan_input($_POST['no_hp_pasangan']);

    // Auto-create user login info
    $create_login = isset($_POST['create_login']) ? 1 : 0;
    
    // File Upload
    $upload_dir = 'uploads/guru/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    
    function upload_file_guru($file_key, $old_file, $dir) {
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
    
    $photo = upload_file_guru('photo', $guru['photo'] ?? '', $upload_dir);
    $doc_sk_pertama = upload_file_guru('doc_sk_pertama', $guru['doc_sk_pertama'] ?? '', $upload_dir);
    $doc_buku_rekening = upload_file_guru('doc_buku_rekening', $guru['doc_buku_rekening'] ?? '', $upload_dir);
    $doc_npwp = upload_file_guru('doc_npwp', $guru['doc_npwp'] ?? '', $upload_dir);
    
    $user_id = $guru ? $guru['user_id'] : NULL;
    
    if ($create_login && !$user_id) {
        // Buat user baru untuk guru ini. Username = NIK/Email, Password = TglLahir/Default
        $username = $nik ?: strtolower(str_replace(' ', '', $nama));
        $password = password_hash('123456', PASSWORD_DEFAULT); // Default password
        $role = 'guru';
        
        $stmt_user = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
        $stmt_user->bind_param("ssss", $username, $password, $role, $nama);
        if ($stmt_user->execute()) {
            $user_id = $stmt_user->insert_id;
        }
    } elseif ($user_id) {
        // Update nama di tabel users
        $koneksi->query("UPDATE users SET nama_lengkap = '$nama' WHERE id = $user_id");
    }

    if ($id > 0) {
        $stmt = $koneksi->prepare("UPDATE guru SET 
            nama=?, jenis_kelamin=?, nik=?, tempat_lahir=?, tanggal_lahir=?, 
            nama_ibu_kandung=?, agama=?, status_pegawai=?, alamat=?, email=?, 
            no_hp=?, nip=?, nuptk=?, nrg=?, npwp=?, no_sk_pengangkatan=?, 
            tahun_masuk=?, pendidikan_terakhir=?, nama_universitas=?, jenis_gtk=?, jabatan=?, photo=?,
            status_perkawinan=?, jumlah_anak=?, nama_pasangan=?, no_hp_pasangan=?,
            doc_sk_pertama=?, doc_buku_rekening=?, doc_npwp=?
            WHERE id=?");
        $stmt->bind_param("ssssssssssssssssssssssissssssi", 
            $nama, $jenis_kelamin, $nik, $tempat_lahir, $tanggal_lahir, 
            $nama_ibu_kandung, $agama, $status_pegawai, $alamat, $email, 
            $no_hp, $nip, $nuptk, $nrg, $npwp, $no_sk_pengangkatan, 
            $tahun_masuk, $pendidikan_terakhir, $nama_universitas, $jenis_gtk, $jabatan, $photo,
            $status_perkawinan, $jumlah_anak, $nama_pasangan, $no_hp_pasangan,
            $doc_sk_pertama, $doc_buku_rekening, $doc_npwp, $id
        );
        $stmt->execute();
        header("Location: guru.php?msg=updated");
    } else {
        $stmt = $koneksi->prepare("INSERT INTO guru (
            user_id, nama, jenis_kelamin, nik, tempat_lahir, tanggal_lahir, 
            nama_ibu_kandung, agama, status_pegawai, alamat, email, no_hp, 
            nip, nuptk, nrg, npwp, no_sk_pengangkatan, tahun_masuk, 
            pendidikan_terakhir, nama_universitas, jenis_gtk, jabatan, photo,
            status_perkawinan, jumlah_anak, nama_pasangan, no_hp_pasangan,
            doc_sk_pertama, doc_buku_rekening, doc_npwp) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("isssssssssssssssssssssssisssss", 
            $user_id, $nama, $jenis_kelamin, $nik, $tempat_lahir, $tanggal_lahir, 
            $nama_ibu_kandung, $agama, $status_pegawai, $alamat, $email, $no_hp, 
            $nip, $nuptk, $nrg, $npwp, $no_sk_pengangkatan, $tahun_masuk, 
            $pendidikan_terakhir, $nama_universitas, $jenis_gtk, $jabatan, $photo,
            $status_perkawinan, $jumlah_anak, $nama_pasangan, $no_hp_pasangan,
            $doc_sk_pertama, $doc_buku_rekening, $doc_npwp
        );
        $stmt->execute();
        header("Location: guru.php?msg=added");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold"><?= $id > 0 ? 'Edit' : 'Tambah' ?> Data Guru & Tendik</h3>
    <a href="guru.php" class="btn btn-secondary">
        <i class="fas fa-arrow-left me-1"></i> Kembali
    </a>
</div>

<div class="card card-custom">
    <div class="card-body-custom">
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <!-- Info Utama -->
                <div class="col-12 mb-3">
                    <h5 class="text-primary border-bottom pb-2">Informasi Pribadi</h5>
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Lengkap (Sesuai Ijazah) *</label>
                    <input type="text" name="nama" class="form-control" required value="<?= htmlspecialchars($guru['nama'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">NIK *</label>
                    <input type="text" name="nik" class="form-control" required value="<?= htmlspecialchars($guru['nik'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Jenis Kelamin *</label>
                    <select name="jenis_kelamin" class="form-select" required>
                        <option value="">-- Pilih --</option>
                        <option value="Laki-laki" <?= ($guru['jenis_kelamin'] ?? '') == 'Laki-laki' ? 'selected' : '' ?>>Laki-laki</option>
                        <option value="Perempuan" <?= ($guru['jenis_kelamin'] ?? '') == 'Perempuan' ? 'selected' : '' ?>>Perempuan</option>
                    </select>
                </div>
                
                <div class="col-md-3 mb-3">
                    <label class="form-label">Tempat Lahir</label>
                    <input type="text" name="tempat_lahir" class="form-control" value="<?= htmlspecialchars($guru['tempat_lahir'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Tanggal Lahir</label>
                    <input type="date" name="tanggal_lahir" class="form-control" value="<?= htmlspecialchars($guru['tanggal_lahir'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nama Ibu Kandung</label>
                    <input type="text" name="nama_ibu_kandung" class="form-control" value="<?= htmlspecialchars($guru['nama_ibu_kandung'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Agama</label>
                    <select name="agama" class="form-select">
                        <option value="Islam" <?= ($guru['agama'] ?? '') == 'Islam' ? 'selected' : '' ?>>Islam</option>
                        <option value="Kristen" <?= ($guru['agama'] ?? '') == 'Kristen' ? 'selected' : '' ?>>Kristen</option>
                        <option value="Katolik" <?= ($guru['agama'] ?? '') == 'Katolik' ? 'selected' : '' ?>>Katolik</option>
                        <option value="Hindu" <?= ($guru['agama'] ?? '') == 'Hindu' ? 'selected' : '' ?>>Hindu</option>
                        <option value="Buddha" <?= ($guru['agama'] ?? '') == 'Buddha' ? 'selected' : '' ?>>Buddha</option>
                        <option value="Konghucu" <?= ($guru['agama'] ?? '') == 'Konghucu' ? 'selected' : '' ?>>Konghucu</option>
                    </select>
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Alamat Lengkap</label>
                    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($guru['alamat'] ?? '') ?></textarea>
                </div>

                <!-- Informasi Keluarga (Opsional) -->
                <div class="col-12 mt-3 mb-3">
                    <h5 class="text-primary border-bottom pb-2">Informasi Keluarga (Opsional)</h5>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Status Perkawinan</label>
                    <select name="status_perkawinan" class="form-select">
                        <option value="">-- Pilih --</option>
                        <option value="Belum Kawin" <?= ($guru['status_perkawinan'] ?? '') == 'Belum Kawin' ? 'selected' : '' ?>>Belum Kawin</option>
                        <option value="Kawin" <?= ($guru['status_perkawinan'] ?? '') == 'Kawin' ? 'selected' : '' ?>>Kawin</option>
                        <option value="Cerai Hidup" <?= ($guru['status_perkawinan'] ?? '') == 'Cerai Hidup' ? 'selected' : '' ?>>Cerai Hidup</option>
                        <option value="Cerai Mati" <?= ($guru['status_perkawinan'] ?? '') == 'Cerai Mati' ? 'selected' : '' ?>>Cerai Mati</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Jumlah Anak</label>
                    <input type="number" name="jumlah_anak" class="form-control" min="0" max="20" value="<?= htmlspecialchars($guru['jumlah_anak'] ?? '0') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nama Suami/Istri</label>
                    <input type="text" name="nama_pasangan" class="form-control" value="<?= htmlspecialchars($guru['nama_pasangan'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">No. HP Suami/Istri</label>
                    <input type="text" name="no_hp_pasangan" class="form-control" value="<?= htmlspecialchars($guru['no_hp_pasangan'] ?? '') ?>">
                </div>

                <!-- Kontak -->
                <div class="col-12 mt-3 mb-3">
                    <h5 class="text-primary border-bottom pb-2">Kontak</h5>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">No. HP / WhatsApp</label>
                    <input type="text" name="no_hp" class="form-control" value="<?= htmlspecialchars($guru['no_hp'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($guru['email'] ?? '') ?>">
                </div>

                <!-- Kepegawaian -->
                <div class="col-12 mt-3 mb-3">
                    <h5 class="text-primary border-bottom pb-2">Data Kepegawaian</h5>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Jenis GTK</label>
                    <select name="jenis_gtk" class="form-select">
                        <option value="Guru" <?= ($guru['jenis_gtk'] ?? '') == 'Guru' ? 'selected' : '' ?>>Guru</option>
                        <option value="Tendik" <?= ($guru['jenis_gtk'] ?? '') == 'Tendik' ? 'selected' : '' ?>>Tenaga Kependidikan</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Status Pegawai</label>
                    <select name="status_pegawai" class="form-select">
                        <option value="PNS" <?= ($guru['status_pegawai'] ?? '') == 'PNS' ? 'selected' : '' ?>>PNS</option>
                        <option value="PPPK" <?= ($guru['status_pegawai'] ?? '') == 'PPPK' ? 'selected' : '' ?>>PPPK</option>
                        <option value="Honorer" <?= ($guru['status_pegawai'] ?? '') == 'Honorer' ? 'selected' : '' ?>>Honorer</option>
                        <option value="GTY/PTY" <?= ($guru['status_pegawai'] ?? '') == 'GTY/PTY' ? 'selected' : '' ?>>GTY/PTY</option>
                        <option value="GTT/PTT" <?= ($guru['status_pegawai'] ?? '') == 'GTT/PTT' ? 'selected' : '' ?>>GTT/PTT</option>
                        <option value="Guru Bantu Sekolah" <?= ($guru['status_pegawai'] ?? '') == 'Guru Bantu Sekolah' ? 'selected' : '' ?>>Guru Bantu Sekolah</option>
                        <option value="Tenaga Bantu Sekolah" <?= ($guru['status_pegawai'] ?? '') == 'Tenaga Bantu Sekolah' ? 'selected' : '' ?>>Tenaga Bantu Sekolah</option>
                    </select>
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Jabatan</label>
                    <input type="text" name="jabatan" class="form-control" value="<?= htmlspecialchars($guru['jabatan'] ?? '') ?>" placeholder="Cth: Guru Mapel, Staff TU">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Pendidikan Terakhir</label>
                    <input type="text" name="pendidikan_terakhir" class="form-control" value="<?= htmlspecialchars($guru['pendidikan_terakhir'] ?? '') ?>" placeholder="Cth: S1 Pendidikan Matematika">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">Nama Universitas</label>
                    <input type="text" name="nama_universitas" class="form-control" value="<?= htmlspecialchars($guru['nama_universitas'] ?? '') ?>" placeholder="Cth: Universitas Indonesia">
                </div>

                <div class="col-md-3 mb-3">
                    <label class="form-label">NIP (Opsional)</label>
                    <input type="text" name="nip" class="form-control" value="<?= htmlspecialchars($guru['nip'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">NUPTK (Opsional)</label>
                    <input type="text" name="nuptk" class="form-control" value="<?= htmlspecialchars($guru['nuptk'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">NRG (Opsional)</label>
                    <input type="text" name="nrg" class="form-control" value="<?= htmlspecialchars($guru['nrg'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">NPWP (Opsional)</label>
                    <input type="text" name="npwp" class="form-control" value="<?= htmlspecialchars($guru['npwp'] ?? '') ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">No SK Pengangkatan (Opsional)</label>
                    <input type="text" name="no_sk_pengangkatan" class="form-control" value="<?= htmlspecialchars($guru['no_sk_pengangkatan'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tahun Masuk</label>
                    <input type="number" name="tahun_masuk" class="form-control" min="1980" max="2099" value="<?= htmlspecialchars($guru['tahun_masuk'] ?? date('Y')) ?>">
                </div>

                <!-- Foto & Akun -->
                <div class="col-12 mt-3 mb-3">
                    <h5 class="text-primary border-bottom pb-2">Foto & Akun Sistem</h5>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Upload Foto Profile</label>
                    <input type="file" name="photo" class="form-control" accept="image/*">
                    <?php if(!empty($guru['photo'])): ?>
                        <div class="mt-2">
                            <img src="uploads/guru/<?= $guru['photo'] ?>" height="100" class="rounded shadow-sm" alt="Foto">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <?php if(!$id || ($id && !$guru['user_id'])): ?>
                        <label class="form-label d-block">&nbsp;</label>
                        <div class="form-check form-switch mt-2">
                            <input class="form-check-input" type="checkbox" id="create_login" name="create_login" value="1" checked>
                            <label class="form-check-label fw-bold" for="create_login">Buatkan Akun Login Otomatis</label>
                        </div>
                        <small class="text-muted d-block mt-1">Username: (NIK), Password Default: 123456</small>
                    <?php else: ?>
                        <div class="alert alert-info mt-4">
                            Guru ini sudah memiliki akun login sistem.
                        </div>
                    <?php endif; ?>
                <!-- Dokumen Lampiran (Opsional) -->
                <div class="col-12 mt-3 mb-3">
                    <h5 class="text-primary border-bottom pb-2">Dokumen Lampiran (Opsional)</h5>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">SK Pengangkatan Pertama</label>
                    <input type="file" name="doc_sk_pertama" class="form-control" accept=".pdf,image/*,.doc,.docx">
                    <?php if(!empty($guru['doc_sk_pertama'])): ?>
                        <div class="mt-2">
                            <a href="uploads/guru/<?= htmlspecialchars($guru['doc_sk_pertama']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fas fa-eye me-1"></i> Lihat SK Pertama</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Buku Rekening</label>
                    <input type="file" name="doc_buku_rekening" class="form-control" accept=".pdf,image/*,.doc,.docx">
                    <?php if(!empty($guru['doc_buku_rekening'])): ?>
                        <div class="mt-2">
                            <a href="uploads/guru/<?= htmlspecialchars($guru['doc_buku_rekening']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fas fa-eye me-1"></i> Lihat Buku Rekening</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Scan/Foto NPWP</label>
                    <input type="file" name="doc_npwp" class="form-control" accept=".pdf,image/*,.doc,.docx">
                    <?php if(!empty($guru['doc_npwp'])): ?>
                        <div class="mt-2">
                            <a href="uploads/guru/<?= htmlspecialchars($guru['doc_npwp']) ?>" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill"><i class="fas fa-eye me-1"></i> Lihat NPWP</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <hr>
            <div class="text-end">
                <button type="submit" class="btn btn-primary px-4"><i class="fas fa-save me-1"></i> Simpan Data</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
