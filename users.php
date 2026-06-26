<?php
require_once 'koneksi.php';
cek_akses(['admin']);

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    if (isset($_POST['add'])) {
        $username = bersihkan_input($_POST['username']);
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = bersihkan_input($_POST['role']);
        $nama_lengkap = bersihkan_input($_POST['nama_lengkap']);
        
        $cek = $koneksi->query("SELECT id FROM users WHERE username='$username'");
        if ($cek->num_rows == 0) {
            $stmt = $koneksi->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
            $stmt->bind_param("ssss", $username, $password, $role, $nama_lengkap);
            $stmt->execute();
            
            $tab_redirect = 'staf';
            if ($role == 'siswa') {
                $tab_redirect = 'siswa';
            } elseif ($role == 'orang_tua') {
                $tab_redirect = 'orang_tua';
            }
            header("Location: users.php?tab=$tab_redirect&msg=added");
        } else {
            $tab_redirect = 'staf';
            if ($role == 'siswa') {
                $tab_redirect = 'siswa';
            } elseif ($role == 'orang_tua') {
                $tab_redirect = 'orang_tua';
            }
            header("Location: users.php?tab=$tab_redirect&msg=error_duplicate");
        }
        exit;
    } elseif (isset($_POST['edit'])) {
        $id = (int)$_POST['id'];
        $username = bersihkan_input($_POST['username']);
        $role = bersihkan_input($_POST['role']);
        $nama_lengkap = bersihkan_input($_POST['nama_lengkap']);
        
        if (!empty($_POST['password'])) {
            $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
            $stmt = $koneksi->prepare("UPDATE users SET username=?, password=?, role=?, nama_lengkap=? WHERE id=?");
            $stmt->bind_param("ssssi", $username, $password, $role, $nama_lengkap, $id);
        } else {
            $stmt = $koneksi->prepare("UPDATE users SET username=?, role=?, nama_lengkap=? WHERE id=?");
            $stmt->bind_param("sssi", $username, $role, $nama_lengkap, $id);
        }
        $stmt->execute();
        
        $tab_redirect = 'staf';
        if ($role == 'siswa') {
            $tab_redirect = 'siswa';
        } elseif ($role == 'orang_tua') {
            $tab_redirect = 'orang_tua';
        }
        header("Location: users.php?tab=$tab_redirect&msg=updated");
        exit;
    }
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    // Jangan hapus diri sendiri
    if ($id != $_SESSION['user_id']) {
        $role_res = $koneksi->query("SELECT role FROM users WHERE id = $id");
        $tab_redirect = 'staf';
        if ($role_res->num_rows > 0) {
            $u_role = $role_res->fetch_assoc()['role'];
            if ($u_role == 'siswa') {
                $tab_redirect = 'siswa';
            } elseif ($u_role == 'orang_tua') {
                $tab_redirect = 'orang_tua';
            }
        }
        $koneksi->query("DELETE FROM users WHERE id = $id");
        header("Location: users.php?tab=$tab_redirect&msg=deleted");
    } else {
        $tab_redirect = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';
        header("Location: users.php?tab=$tab_redirect&msg=error_self");
    }
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $current_user_id = $_SESSION['user_id'];
        
        // Filter out current user to prevent self-deletion
        $ids_array = array_filter($ids_array, function($id) use ($current_user_id) {
            return $id != $current_user_id;
        });
        
        if (!empty($ids_array)) {
            $ids_list = implode(',', $ids_array);
            $tab_redirect = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';
            $koneksi->query("DELETE FROM users WHERE id IN ($ids_list)");
            header("Location: users.php?tab=$tab_redirect&msg=deleted");
        } else {
            $tab_redirect = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';
            header("Location: users.php?tab=$tab_redirect&msg=error_self");
        }
    } else {
        $tab_redirect = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';
        header("Location: users.php?tab=$tab_redirect");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

$tab = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';

if ($tab == 'siswa') {
    $where_role = "role = 'siswa'";
} elseif ($tab == 'orang_tua') {
    $where_role = "role = 'orang_tua'";
} else {
    // Default 'staf': Guru, Tendik, Admin, Waka, Kurikulum, Kepsek, Bendahara
    $where_role = "role IN ('admin', 'kepsek', 'kurikulum', 'bendahara', 'guru', 'tendik', 'waka')";
}

$query = "SELECT * FROM users WHERE $where_role ORDER BY role ASC, nama_lengkap ASC";
$result = $koneksi->query($query);
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Manajemen Pengguna</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data pengguna yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=users&tab=<?= $tab ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=users&tab=<?= $tab ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-user-plus me-1"></i> Tambah Pengguna
        </button>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-<?= strpos($_GET['msg'], 'error') !== false ? 'danger' : 'success' ?> alert-dismissible fade show">
        <?php 
            if($_GET['msg'] == 'added') echo "Pengguna berhasil ditambahkan.";
            elseif($_GET['msg'] == 'updated') echo "Data pengguna berhasil diperbarui.";
            elseif($_GET['msg'] == 'deleted') echo "Pengguna berhasil dihapus.";
            elseif($_GET['msg'] == 'error_duplicate') echo "Username sudah digunakan!";
            elseif($_GET['msg'] == 'error_self') echo "Anda tidak dapat menghapus akun Anda sendiri yang sedang aktif!";
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom">
    <div class="card-header-custom pb-0" style="border-bottom: 1px solid #dee2e6;">
        <ul class="nav nav-tabs border-bottom-0" id="userTabs" style="margin-bottom: -1px;">
            <li class="nav-item">
                <a class="nav-link <?= $tab == 'staf' ? 'active fw-bold text-primary border-bottom-0' : 'text-secondary' ?>" href="users.php?tab=staf" style="border-radius: 6px 6px 0 0;">
                    <i class="fas fa-chalkboard-teacher me-1"></i> Guru & Tenaga Kependidikan
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab == 'siswa' ? 'active fw-bold text-primary border-bottom-0' : 'text-secondary' ?>" href="users.php?tab=siswa" style="border-radius: 6px 6px 0 0;">
                    <i class="fas fa-user-graduate me-1"></i> Siswa
                </a>
            </li>
            <li class="nav-item">
                <a class="nav-link <?= $tab == 'orang_tua' ? 'active fw-bold text-primary border-bottom-0' : 'text-secondary' ?>" href="users.php?tab=orang_tua" style="border-radius: 6px 6px 0 0;">
                    <i class="fas fa-users me-1"></i> Orang Tua
                </a>
            </li>
        </ul>
    </div>
    <div class="card-body-custom p-0">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%" class="text-center">No</th>
                        <th>Nama Lengkap</th>
                        <th>Username</th>
                        <th>Role / Hak Akses</th>
                        <th width="15%" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php $modals = ''; if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center">
                            <?php if ($row['id'] != $_SESSION['user_id']): ?>
                                <input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>">
                            <?php else: ?>
                                <input type="checkbox" class="form-check-input" disabled title="Tidak dapat memilih diri sendiri">
                            <?php endif; ?>
                        </td>
                        <td class="text-center"><?= $no++; ?></td>
                        <td class="fw-bold"><?= htmlspecialchars($row['nama_lengkap']); ?></td>
                        <td><?= htmlspecialchars($row['username']); ?></td>
                        <td>
                            <?php 
                                $r = $row['role'];
                                $badge = 'bg-secondary';
                                if($r == 'admin') $badge = 'bg-danger';
                                elseif($r == 'kepsek') $badge = 'bg-success';
                                elseif($r == 'tendik') $badge = 'bg-success';
                                elseif($r == 'kurikulum') $badge = 'bg-warning text-dark';
                                elseif($r == 'waka') $badge = 'bg-warning text-dark';
                                elseif($r == 'bendahara') $badge = 'bg-info text-dark';
                                elseif($r == 'guru') $badge = 'bg-primary';
                                elseif($r == 'siswa') $badge = 'bg-info text-dark';
                                elseif($r == 'orang_tua') $badge = 'bg-dark text-white';
                            ?>
                            <span class="badge <?= $badge ?> text-uppercase"><?= $r ?></span>
                        </td>
                        <td class="text-center">
                            <button class="btn btn-sm btn-info text-white" data-bs-toggle="modal" data-bs-target="#editModal<?= $row['id'] ?>" title="Edit"><i class="fas fa-edit"></i></button>
                            <a href="users.php?delete=<?= $row['id'] ?>&tab=<?= $tab ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus pengguna ini?')" title="Hapus" <?= $row['id'] == $_SESSION['user_id'] ? 'disabled style="pointer-events:none; opacity:0.5;"' : '' ?>><i class="fas fa-trash"></i></a>
                            
                            <!-- Edit Modal -->
                            <?php ob_start(); ?>
                            <div class="modal fade" id="editModal<?= $row['id'] ?>" tabindex="-1">
                                <div class="modal-dialog">
                                    <form class="modal-content" method="POST">
                                        <div class="modal-header">
                                            <h5 class="modal-title">Edit Pengguna</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body text-start">
                                            <input type="hidden" name="id" value="<?= $row['id'] ?>">
                                            <div class="mb-3">
                                                <label class="form-label">Nama Lengkap *</label>
                                                <input type="text" name="nama_lengkap" class="form-control" required value="<?= htmlspecialchars($row['nama_lengkap']) ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Username *</label>
                                                <input type="text" name="username" class="form-control" required value="<?= htmlspecialchars($row['username']) ?>">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Password Baru</label>
                                                <input type="password" name="password" class="form-control" placeholder="Kosongkan jika tidak ingin mengubah password">
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Role Akses *</label>
                                                <select name="role" class="form-select" required>
                                                    <option value="admin" <?= $row['role'] == 'admin' ? 'selected' : '' ?>>Admin</option>
                                                    <option value="kepsek" <?= $row['role'] == 'kepsek' ? 'selected' : '' ?>>Kepala Sekolah</option>
                                                    <option value="kurikulum" <?= $row['role'] == 'kurikulum' ? 'selected' : '' ?>>Kurikulum</option>
                                                    <option value="bendahara" <?= $row['role'] == 'bendahara' ? 'selected' : '' ?>>Bendahara</option>
                                                    <option value="guru" <?= $row['role'] == 'guru' ? 'selected' : '' ?>>Guru</option>
                                                    <option value="siswa" <?= $row['role'] == 'siswa' ? 'selected' : '' ?>>Siswa</option>
                                                    <option value="orang_tua" <?= $row['role'] == 'orang_tua' ? 'selected' : '' ?>>Orang Tua</option>
                                                    <option value="tendik" <?= $row['role'] == 'tendik' ? 'selected' : '' ?>>Tendik</option>
                                                    <option value="waka" <?= $row['role'] == 'waka' ? 'selected' : '' ?>>Waka</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                                            <button type="submit" name="edit" class="btn btn-primary">Simpan Perubahan</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                            <?php $modals .= ob_get_clean(); ?>
                        </td>
                    </tr>


                    <?php endwhile; else: ?>
                    <tr><td colspan="6" class="text-center text-muted py-5">Belum ada data pengguna.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?= $modals; ?>

<!-- Add Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Pengguna Baru</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body text-start">
                <div class="mb-3">
                    <label class="form-label">Nama Lengkap *</label>
                    <input type="text" name="nama_lengkap" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Username *</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Password *</label>
                    <input type="password" name="password" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Role Akses *</label>
                    <select name="role" class="form-select" required>
                        <option value="admin" <?= $tab == 'staf' ? 'selected' : '' ?>>Administrator</option>
                        <option value="kepsek">Kepala Sekolah</option>
                        <option value="kurikulum">Kurikulum</option>
                        <option value="bendahara">Bendahara</option>
                        <option value="guru">Guru</option>
                        <option value="siswa" <?= $tab == 'siswa' ? 'selected' : '' ?>>Siswa</option>
                        <option value="orang_tua" <?= $tab == 'orang_tua' ? 'selected' : '' ?>>Orang Tua</option>
                        <option value="tendik">Tendik</option>
                        <option value="waka">Waka</option>
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
