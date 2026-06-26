<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek']);

// Auto alter tabel (jalankan diam-diam jika kolom belum ada)
try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN provinsi VARCHAR(100) AFTER alamat, ADD COLUMN kabupaten VARCHAR(100) AFTER provinsi, ADD COLUMN kecamatan VARCHAR(100) AFTER kabupaten, ADD COLUMN desa VARCHAR(100) AFTER kecamatan");
} catch(Exception $e) {}
try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN kepala_sekolah VARCHAR(150) NULL, ADD COLUMN nip_kepala_sekolah VARCHAR(50) NULL");
} catch(Exception $e) {}
try {
    $koneksi->query("ALTER TABLE instansi ADD COLUMN nama_operator VARCHAR(100) NULL AFTER nip_kepala_sekolah, ADD COLUMN hp_operator VARCHAR(20) NULL AFTER nama_operator");
} catch(Exception $e) {}

$msg = '';
$msg_type = '';

// Handle hapus logo/kop
if (isset($_GET['delete_logo'])) {
    $ins = $koneksi->query("SELECT logo FROM instansi WHERE id = 1")->fetch_assoc();
    if (!empty($ins['logo']) && file_exists('uploads/' . $ins['logo'])) unlink('uploads/' . $ins['logo']);
    $koneksi->query("UPDATE instansi SET logo = NULL WHERE id = 1");
    header("Location: instansi.php?msg=logo_deleted");
    exit;
}
if (isset($_GET['delete_kop'])) {
    $ins = $koneksi->query("SELECT kop_surat FROM instansi WHERE id = 1")->fetch_assoc();
    if (!empty($ins['kop_surat']) && file_exists('uploads/' . $ins['kop_surat'])) unlink('uploads/' . $ins['kop_surat']);
    $koneksi->query("UPDATE instansi SET kop_surat = NULL WHERE id = 1");
    header("Location: instansi.php?msg=kop_deleted");
    exit;
}

if(isset($_GET['msg'])) {
    $msg = "Gambar berhasil dihapus.";
    $msg_type = "success";
}

// Ambil data instansi saat ini
$instansi = $koneksi->query("SELECT * FROM instansi WHERE id = 1")->fetch_assoc();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $nama_instansi = bersihkan_input($_POST['nama_instansi']);
    $npsn = bersihkan_input($_POST['npsn']);
    $nis_nss_nds = bersihkan_input($_POST['nis_nss_nds']);
    $status_sekolah = bersihkan_input($_POST['status_sekolah']);
    $alamat = bersihkan_input($_POST['alamat']);
    $desa = bersihkan_input($_POST['desa']);
    $kode_pos = bersihkan_input($_POST['kode_pos']);
    $kecamatan = bersihkan_input($_POST['kecamatan']);
    $kabupaten = bersihkan_input($_POST['kabupaten']);
    $provinsi = bersihkan_input($_POST['provinsi']);
    $sk_pendirian = bersihkan_input($_POST['sk_pendirian']);
    $tanggal_sk_pendirian = $_POST['tanggal_sk_pendirian'] ?: NULL;
    $sk_ijin_operasional = bersihkan_input($_POST['sk_ijin_operasional']);
    $no_telpon = bersihkan_input($_POST['no_telpon']);
    $email = bersihkan_input($_POST['email']);
    $website = bersihkan_input($_POST['website']);
    $kepala_sekolah = bersihkan_input($_POST['kepala_sekolah']);
    $nip_kepala_sekolah = bersihkan_input($_POST['nip_kepala_sekolah']);
    $naungan = bersihkan_input($_POST['naungan']);
    $kurikulum_digunakan = bersihkan_input($_POST['kurikulum_digunakan']);
    $fase = bersihkan_input($_POST['fase']);
    $nama_operator = bersihkan_input($_POST['nama_operator']);
    $hp_operator = bersihkan_input($_POST['hp_operator']);
    
    $logo = $instansi['logo'];
    $kop_surat = $instansi['kop_surat'];
    
    $upload_dir = 'uploads/';
    if (!is_dir($upload_dir)) mkdir($upload_dir, 0777, true);
    
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] == 0) {
        $logo_name = time() . '_logo_' . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['logo']['name']);
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $upload_dir . $logo_name)) {
            if (!empty($logo) && file_exists($upload_dir . $logo)) unlink($upload_dir . $logo);
            $logo = $logo_name;
        }
    }
    
    if (isset($_FILES['kop_surat']) && $_FILES['kop_surat']['error'] == 0) {
        $kop_name = time() . '_kop_' . preg_replace("/[^a-zA-Z0-9.]/", "", $_FILES['kop_surat']['name']);
        if (move_uploaded_file($_FILES['kop_surat']['tmp_name'], $upload_dir . $kop_name)) {
            if (!empty($kop_surat) && file_exists($upload_dir . $kop_surat)) unlink($upload_dir . $kop_surat);
            $kop_surat = $kop_name;
        }
    }

    $stmt = $koneksi->prepare("UPDATE instansi SET 
        nama_instansi=?, npsn=?, nis_nss_nds=?, status_sekolah=?, alamat=?, desa=?, kode_pos=?, kecamatan=?, kabupaten=?, provinsi=?, sk_pendirian=?, 
        tanggal_sk_pendirian=?, sk_ijin_operasional=?, no_telpon=?, email=?, 
        website=?, kepala_sekolah=?, nip_kepala_sekolah=?, naungan=?, kurikulum_digunakan=?, fase=?, nama_operator=?, hp_operator=?, logo=?, kop_surat=? WHERE id=1");
        
    $stmt->bind_param("sssssssssssssssssssssssss", 
        $nama_instansi, $npsn, $nis_nss_nds, $status_sekolah, $alamat, $desa, $kode_pos, $kecamatan, $kabupaten, $provinsi, $sk_pendirian, 
        $tanggal_sk_pendirian, $sk_ijin_operasional, $no_telpon, $email, 
        $website, $kepala_sekolah, $nip_kepala_sekolah, $naungan, $kurikulum_digunakan, $fase, $nama_operator, $hp_operator, $logo, $kop_surat
    );

    if ($stmt->execute()) {
        $msg = "Profil Instansi berhasil diperbarui!";
        $msg_type = "success";
        $instansi = $koneksi->query("SELECT * FROM instansi WHERE id = 1")->fetch_assoc();
    } else {
        $msg = "Gagal memperbarui profil: " . $stmt->error;
        $msg_type = "danger";
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Pengaturan Instansi</h3>
</div>

<?php if($msg): ?>
<div class="alert alert-<?= $msg_type ?> alert-dismissible fade show">
    <?= $msg ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-header-custom">
        <i class="fas fa-edit me-2"></i> Form Biodata Sekolah
    </div>
    <div class="card-body-custom">
        <form method="POST" enctype="multipart/form-data">
            <div class="row">
                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Instansi *</label>
                    <input type="text" name="nama_instansi" class="form-control" required value="<?= htmlspecialchars($instansi['nama_instansi'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">NPSN</label>
                    <input type="text" name="npsn" class="form-control" value="<?= htmlspecialchars($instansi['npsn'] ?? '') ?>">
                </div>
                <div class="col-md-3 mb-3">
                    <label class="form-label">NIS / NSS / NDS</label>
                    <input type="text" name="nis_nss_nds" class="form-control" value="<?= htmlspecialchars($instansi['nis_nss_nds'] ?? '') ?>">
                </div>
                
                <div class="col-md-6 mb-3">
                    <label class="form-label">Status Sekolah</label>
                    <select name="status_sekolah" class="form-select">
                        <option value="Negeri" <?= ($instansi['status_sekolah']??'') == 'Negeri' ? 'selected' : '' ?>>Negeri</option>
                        <option value="Swasta" <?= ($instansi['status_sekolah']??'') == 'Swasta' ? 'selected' : '' ?>>Swasta</option>
                    </select>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">No Telpon</label>
                    <input type="text" name="no_telpon" class="form-control" value="<?= htmlspecialchars($instansi['no_telpon'] ?? '') ?>">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Jalan / Alamat</label>
                    <textarea name="alamat" class="form-control" rows="2"><?= htmlspecialchars($instansi['alamat'] ?? '') ?></textarea>
                </div>

                <div class="col-md-4 mb-3">
                    <label class="form-label">Desa / Kelurahan</label>
                    <input type="text" name="desa" class="form-control" value="<?= htmlspecialchars($instansi['desa'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Kecamatan</label>
                    <input type="text" name="kecamatan" class="form-control" value="<?= htmlspecialchars($instansi['kecamatan'] ?? '') ?>">
                </div>
                <div class="col-md-4 mb-3">
                    <label class="form-label">Kabupaten / Kota</label>
                    <input type="text" name="kabupaten" class="form-control" value="<?= htmlspecialchars($instansi['kabupaten'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Provinsi</label>
                    <input type="text" name="provinsi" class="form-control" value="<?= htmlspecialchars($instansi['provinsi'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Kode Pos</label>
                    <input type="text" name="kode_pos" class="form-control" value="<?= htmlspecialchars($instansi['kode_pos'] ?? '') ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">SK Pendirian (Opsional)</label>
                    <input type="text" name="sk_pendirian" class="form-control" value="<?= htmlspecialchars($instansi['sk_pendirian'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Tanggal SK Pendirian</label>
                    <input type="date" name="tanggal_sk_pendirian" class="form-control" value="<?= htmlspecialchars($instansi['tanggal_sk_pendirian'] ?? '') ?>">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">SK Ijin Operasional (Opsional)</label>
                    <input type="text" name="sk_ijin_operasional" class="form-control" value="<?= htmlspecialchars($instansi['sk_ijin_operasional'] ?? '') ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email" class="form-control" value="<?= htmlspecialchars($instansi['email'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Website</label>
                    <input type="text" name="website" class="form-control" value="<?= htmlspecialchars($instansi['website'] ?? '') ?>">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Kepala Sekolah</label>
                    <input type="text" name="kepala_sekolah" class="form-control" value="<?= htmlspecialchars($instansi['kepala_sekolah'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">NIP Kepala Sekolah</label>
                    <input type="text" name="nip_kepala_sekolah" class="form-control" value="<?= htmlspecialchars($instansi['nip_kepala_sekolah'] ?? '') ?>">
                </div>

                <div class="col-md-12 mb-3">
                    <label class="form-label">Naungan Instansi / Yayasan</label>
                    <input type="text" name="naungan" class="form-control" value="<?= htmlspecialchars($instansi['naungan'] ?? '') ?>" placeholder="Contoh: DINAS PENDIDIKAN DAN KEBUDAYAAN">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Kurikulum yang Digunakan</label>
                    <input type="text" name="kurikulum_digunakan" class="form-control" value="<?= htmlspecialchars($instansi['kurikulum_digunakan'] ?? '') ?>" placeholder="Contoh: Kurikulum Merdeka">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Fase</label>
                    <input type="text" name="fase" class="form-control" value="<?= htmlspecialchars($instansi['fase'] ?? '') ?>" placeholder="Contoh: Fase D">
                </div>

                <div class="col-md-6 mb-3">
                    <label class="form-label">Nama Operator Sekolah</label>
                    <input type="text" name="nama_operator" class="form-control" value="<?= htmlspecialchars($instansi['nama_operator'] ?? '') ?>">
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">No HP Operator Sekolah</label>
                    <input type="text" name="hp_operator" class="form-control" value="<?= htmlspecialchars($instansi['hp_operator'] ?? '') ?>">
                </div>

                <!-- File Uploads -->
                <div class="col-md-6 mb-3">
                    <label class="form-label">Logo Sekolah (Image)</label>
                    <input type="file" name="logo" class="form-control" accept="image/*">
                    <?php if(!empty($instansi['logo'])): ?>
                        <div class="mt-2 d-flex align-items-center">
                            <img src="uploads/<?= $instansi['logo'] ?>" height="50" alt="Logo" class="me-3">
                            <a href="instansi.php?delete_logo=1" class="btn btn-sm btn-danger" onclick="return confirm('Hapus Logo?')"><i class="fas fa-trash"></i> Hapus Logo</a>
                        </div>
                    <?php endif; ?>
                </div>
                <div class="col-md-6 mb-3">
                    <label class="form-label">Kop Sekolah (Image Full Width)</label>
                    <input type="file" name="kop_surat" class="form-control" accept="image/*">
                    <?php if(!empty($instansi['kop_surat'])): ?>
                        <div class="mt-2 d-flex align-items-center">
                            <img src="uploads/<?= $instansi['kop_surat'] ?>" height="50" alt="Kop" class="me-3">
                            <a href="instansi.php?delete_kop=1" class="btn btn-sm btn-danger" onclick="return confirm('Hapus Kop Surat?')"><i class="fas fa-trash"></i> Hapus Kop</a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <hr>
            <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i> Simpan Perubahan</button>
            <button type="reset" class="btn btn-secondary">Batal</button>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
