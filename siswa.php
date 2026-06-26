<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    
    // Ambil info file untuk dihapus
    $stmt = $koneksi->prepare("SELECT photo, doc_ijazah, doc_skl, doc_bantuan, user_id FROM siswa WHERE id = ?");
    $stmt->bind_param("i", $id);
    $stmt->execute();
    $siswa = $stmt->get_result()->fetch_assoc();
    
    if ($siswa) {
        $files = [$siswa['photo'], $siswa['doc_ijazah'], $siswa['doc_skl']];
        if (!empty($siswa['doc_bantuan'])) {
            $bantuans = json_decode($siswa['doc_bantuan'], true);
            if(is_array($bantuans)) {
                $files = array_merge($files, $bantuans);
            }
        }

        foreach ($files as $f) {
            if (!empty($f) && file_exists('uploads/siswa/' . $f)) {
                unlink('uploads/siswa/' . $f);
            }
        }
        
        $koneksi->query("DELETE FROM siswa WHERE id = $id");
        if ($siswa['user_id']) {
            $koneksi->query("DELETE FROM users WHERE id = " . $siswa['user_id']);
        }
        
        header("Location: siswa.php?msg=deleted");
        exit;
    }
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        
        // Ambil info file untuk dihapus dan user_id untuk semua siswa terpilih
        $res = $koneksi->query("SELECT photo, doc_ijazah, doc_skl, doc_bantuan, user_id FROM siswa WHERE id IN ($ids_list)");
        if ($res) {
            $user_ids = [];
            while ($siswa = $res->fetch_assoc()) {
                $files = [$siswa['photo'], $siswa['doc_ijazah'], $siswa['doc_skl']];
                if (!empty($siswa['doc_bantuan'])) {
                    $bantuans = json_decode($siswa['doc_bantuan'], true);
                    if(is_array($bantuans)) {
                        $files = array_merge($files, $bantuans);
                    }
                }
                foreach ($files as $f) {
                    if (!empty($f) && file_exists('uploads/siswa/' . $f)) {
                        @unlink('uploads/siswa/' . $f);
                    }
                }
                if ($siswa['user_id']) {
                    $user_ids[] = $siswa['user_id'];
                }
            }
            // Hapus data siswa
            $koneksi->query("DELETE FROM siswa WHERE id IN ($ids_list)");
            
            // Hapus user login-nya
            if (!empty($user_ids)) {
                $user_ids_list = implode(',', $user_ids);
                $koneksi->query("DELETE FROM users WHERE id IN ($user_ids_list)");
            }
            
            header("Location: siswa.php?msg=deleted");
        } else {
            header("Location: siswa.php");
        }
    } else {
        header("Location: siswa.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter Kelas
$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$where = "WHERE s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')";
if ($filter_kelas > 0) {
    $where .= " AND s.kelas_id = $filter_kelas";
}

$query = "
    SELECT s.*, k.nama_kelas, k.tingkat, j.nama_jurusan 
    FROM siswa s 
    LEFT JOIN kelas k ON s.kelas_id = k.id 
    LEFT JOIN jurusan j ON k.jurusan_id = j.id
    $where
    ORDER BY k.tingkat ASC, k.nama_kelas ASC, s.nama ASC
";
$result = $koneksi->query($query);

$kelas_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Daftar Siswa Aktif</h3>
    <div>
        <form method="GET" action="siswa_cetak_massal.php" target="_blank" id="form-bulk-print" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-print-ids">
            <button type="submit" class="btn btn-warning text-dark fw-bold">
                <i class="fas fa-print me-1"></i> Cetak Terpilih (<span id="selected-print-count">0</span>)
            </button>
        </form>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data siswa yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="import_csv.php?type=siswa" class="btn btn-outline-primary fw-bold me-2">
            <i class="fas fa-file-import me-1"></i> Import Excel
        </a>
        <a href="export_excel.php?type=siswa&status=aktif&kelas_id=<?= $filter_kelas ?>" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="siswa_cetak_massal.php<?= $filter_kelas > 0 ? '?kelas_id='.$filter_kelas : '' ?>" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print-card me-1"></i> Cetak Massal Biodata
        </a>
        <a href="siswa_cetak_semua.php<?= $filter_kelas > 0 ? '?kelas_id='.$filter_kelas : '' ?>" target="_blank" class="btn btn-outline-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Rekap Tabel
        </a>
        <a href="siswa_form.php" class="btn btn-primary">
            <i class="fas fa-plus-circle me-1"></i> Tambah Siswa
        </a>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert alert-success alert-dismissible fade show">
        Data siswa berhasil <?= $_GET['msg'] == 'added' ? 'ditambahkan' : ($_GET['msg'] == 'updated' ? 'diperbarui' : 'dihapus') ?>.
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="d-flex align-items-center">
            <label class="me-2 fw-bold text-muted">Filter Kelas:</label>
            <select name="kelas_id" class="form-select w-auto me-2" onchange="this.form.submit()">
                <option value="0">-- Semua Kelas --</option>
                <?php while($k = $kelas_res->fetch_assoc()): ?>
                    <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                <?php endwhile; ?>
            </select>
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle text-nowrap">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%">No</th>
                        <th width="8%">Foto</th>
                        <th width="15%" class="text-center">Aksi</th>
                        <th>NISN</th>
                        <th>Nama Lengkap</th>
                        <th>Kelas</th>
                        <th>Tgl Diterima</th>
                        <th>L/P</th>
                        <th>No HP</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>"></td>
                        <td><?= $no++; ?></td>
                        <td>
                            <?php if($row['photo']): ?>
                                <img src="uploads/siswa/<?= htmlspecialchars($row['photo']); ?>" alt="Foto" width="50" height="50" class="rounded-circle object-fit-cover shadow-sm">
                            <?php else: ?>
                                <div class="bg-secondary text-white rounded-circle d-flex align-items-center justify-content-center shadow-sm" style="width: 50px; height: 50px;">
                                    <i class="fas fa-user"></i>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td class="text-center">
                            <a href="siswa_profil.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-success text-white" title="Lihat Profil"><i class="fas fa-eye"></i> Profil</a>
                            <a href="siswa_form.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-info text-white" title="Edit Biodata"><i class="fas fa-edit"></i></a>
                            <a href="siswa_cetak.php?id=<?= $row['id']; ?>" class="btn btn-sm btn-warning text-white" title="Cetak Biodata Rapor" target="_blank"><i class="fas fa-print"></i></a>
                            <a href="siswa.php?delete=<?= $row['id']; ?>" class="btn btn-sm btn-danger" title="Hapus" onclick="return confirm('Yakin ingin menghapus data siswa ini?');"><i class="fas fa-trash"></i></a>
                        </td>
                        <td>
                            <?= htmlspecialchars($row['nisn'] ?: '-'); ?>
                            <?= !empty($row['nis']) ? '<br><small class="text-muted">NIS: '.htmlspecialchars($row['nis']).'</small>' : '' ?>
                        </td>
                        <td class="fw-bold"><?= htmlspecialchars($row['nama']); ?></td>
                        <td>
                            <span class="badge bg-primary rounded-pill px-3 py-2">
                                <?= htmlspecialchars($row['nama_kelas'] ?? 'Belum Diatur'); ?>
                                <?= !empty($row['nama_jurusan']) ? '<br><small>('.htmlspecialchars($row['nama_jurusan']).')</small>' : '' ?>
                            </span>
                        </td>
                        <td><?= !empty($row['tanggal_diterima']) ? date('d-m-Y', strtotime($row['tanggal_diterima'])) : '-' ?></td>
                        <td><?= htmlspecialchars($row['jenis_kelamin'] ?? '-'); ?></td>
                        <td><?= htmlspecialchars($row['no_hp'] ?? '-'); ?></td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="10" class="text-center text-muted py-4">Belum ada data siswa ditemukan</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script>
    window.addEventListener('DOMContentLoaded', (event) => {
        // Karena jQuery dan DataTables baru dimuat di footer.php, kita tunggu load selesai atau gunakan jQuery saat ready
        // Tapi cara paling aman adalah menaruh listener di $(document).ready yang dipanggil setelah footer.php dimuat.
        // Namun karena script ini ditaruh sebelum footer.php, kita bisa lakukan hook atau pasang script tag biasa.
        // Agar rapi, kita definisikan script ini dan letakkan di bawah include footer.php? No, footer.php merender </body> dan </html>.
        // Jadi menaruh script di sini sudah tepat. Kita gunakan setTimeout/interval untuk memastikan jQuery siap.
        var checkReady = setInterval(function() {
            if (typeof jQuery !== 'undefined' && typeof $.fn.dataTable !== 'undefined') {
                clearInterval(checkReady);
                setupBulkPrint();
            }
        }, 50);

        function setupBulkPrint() {
            var table = $('.table').DataTable();

            function updatePrintBtn() {
                var ids = [];
                table.$('input.row-checkbox:checked').each(function() {
                    ids.push($(this).val());
                });
                $('#selected-print-ids').val(ids.join(','));
                $('#selected-print-count').text(ids.length);
                if (ids.length > 0) {
                    $('#form-bulk-print').show();
                } else {
                    $('#form-bulk-print').hide();
                }
            }

            // Bind events
            $('.table').on('change', 'input.row-checkbox', updatePrintBtn);
            $('#check-all').on('click', updatePrintBtn);

            // Initial state
            updatePrintBtn();
        }
    });
</script>

<?php include 'layouts/footer.php'; ?>
