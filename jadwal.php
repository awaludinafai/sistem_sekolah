<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum']);

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['add_manual'])) {
    $hari = bersihkan_input($_POST['hari']);
    $hari = ucfirst(strtolower($hari)); // Fix case issue for Sabtu
    $jam_mulai = bersihkan_input($_POST['jam_mulai']);
    $jam_selesai = bersihkan_input($_POST['jam_selesai']);
    $mapel_id = (int)$_POST['mapel_id'];
    $kelas_id = (int)$_POST['kelas_id'];
    
    // Ambil guru_id dari mapel
    $m_stmt = $koneksi->query("SELECT guru_id FROM mapel WHERE id = $mapel_id");
    $guru_id = $m_stmt->fetch_assoc()['guru_id'] ?? NULL;

    // Cek bentrok guru (apakah guru sudah mengajar di jam tersebut di kelas lain)
    if ($guru_id) {
        $cek = $koneksi->query("SELECT id, kelas_id FROM jadwal WHERE guru_id = $guru_id AND hari = '$hari' 
                                AND ((jam_mulai < '$jam_selesai' AND jam_selesai > '$jam_mulai'))");
        if ($cek->num_rows > 0) {
            $err_kelas = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = " . $cek->fetch_assoc()['kelas_id'])->fetch_assoc()['nama_kelas'];
            header("Location: jadwal.php?msg=bentrok&detail=" . urlencode("Guru sudah ada jadwal di kelas $err_kelas pada waktu tersebut."));
            exit;
        }
    }

    $stmt = $koneksi->prepare("INSERT INTO jadwal (hari, jam_mulai, jam_selesai, mapel_id, kelas_id, guru_id, tahun_ajaran, semester) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("sssiiisi", $hari, $jam_mulai, $jam_selesai, $mapel_id, $kelas_id, $guru_id, $tahun_ajaran_aktif, $semester_aktif);
    $stmt->execute();
    header("Location: jadwal.php?msg=added");
    exit;
}

if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $koneksi->query("DELETE FROM jadwal WHERE id = $id");
    header("Location: jadwal.php?msg=deleted");
    exit;
}

if (isset($_GET['reset'])) {
    $koneksi->query("TRUNCATE TABLE jadwal");
    header("Location: jadwal.php?msg=reset");
    exit;
}

// Handle Bulk Delete
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['bulk_delete'])) {
    if (!empty($_POST['ids'])) {
        $ids_array = array_map('intval', explode(',', $_POST['ids']));
        $ids_list = implode(',', $ids_array);
        $koneksi->query("DELETE FROM jadwal WHERE id IN ($ids_list)");
        header("Location: jadwal.php?msg=deleted");
    } else {
        header("Location: jadwal.php");
    }
    exit;
}

include 'layouts/header.php';
include 'layouts/sidebar.php';

// Filter Kelas
$filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
$filter_ta = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
$filter_smt = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;

$where_arr = ["j.tahun_ajaran = '$filter_ta'", "j.semester = $filter_smt"];
if ($filter_kelas > 0) $where_arr[] = "j.kelas_id = $filter_kelas";

$where = "WHERE " . implode(" AND ", $where_arr);

$query = "
    SELECT j.*, m.nama_mapel, k.nama_kelas, g.nama as guru 
    FROM jadwal j 
    JOIN mapel m ON j.mapel_id = m.id 
    JOIN kelas k ON j.kelas_id = k.id 
    LEFT JOIN guru g ON j.guru_id = g.id 
    $where
    ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.jam_mulai ASC
";
$result = $koneksi->query($query);

$kelases = [];
$k_res = $koneksi->query("SELECT id, nama_kelas FROM kelas ORDER BY tingkat, nama_kelas");
while ($k = $k_res->fetch_assoc()) $kelases[] = $k;

$mapels = [];
$m_res = $koneksi->query("SELECT id, nama_mapel FROM mapel ORDER BY nama_mapel");
while ($m = $m_res->fetch_assoc()) $mapels[] = $m;
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <h3 class="mb-0 text-secondary fw-bold">Jadwal Pelajaran</h3>
    <div>
        <form method="POST" id="form-bulk-delete" class="d-inline-block me-2" style="display: none;">
            <input type="hidden" name="ids" id="selected-ids">
            <button type="submit" name="bulk_delete" id="btn-bulk-delete" class="btn btn-danger fw-bold" onclick="return confirm('Hapus semua data jadwal yang dicentang?')">
                <i class="fas fa-trash me-1"></i> Hapus Terpilih (<span id="selected-count">0</span>)
            </button>
        </form>
        <a href="export_excel.php?type=jadwal" class="btn btn-success text-white fw-bold me-2">
            <i class="fas fa-file-excel me-1"></i> Export Excel
        </a>
        <a href="cetak_semua.php?type=jadwal" target="_blank" class="btn btn-warning text-dark fw-bold me-2">
            <i class="fas fa-print me-1"></i> Cetak Semua
        </a>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addModal">
            <i class="fas fa-plus me-1"></i> Tambah Manual
        </button>
        <button type="button" class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#autoModal">
            <i class="fas fa-magic me-1"></i> Auto-Generate
        </button>
        <a href="jadwal.php?reset=1" class="btn btn-danger" onclick="return confirm('Yakin ingin mereset/menghapus SEMUA jadwal?');">
            <i class="fas fa-trash me-1"></i> Reset
        </a>
    </div>
</div>

<?php if(isset($_GET['msg'])): ?>
    <div class="alert <?= $_GET['msg'] == 'bentrok' ? 'alert-danger' : 'alert-success' ?> alert-dismissible fade show">
        <?php 
            if($_GET['msg'] == 'added') echo "Jadwal berhasil ditambahkan.";
            elseif($_GET['msg'] == 'deleted') echo "Jadwal berhasil dihapus.";
            elseif($_GET['msg'] == 'reset') echo "Seluruh jadwal berhasil direset/dikosongkan.";
            elseif($_GET['msg'] == 'auto_success') echo "Jadwal berhasil di-generate otomatis tanpa bentrok.";
            elseif($_GET['msg'] == 'bentrok') echo "Gagal menambah jadwal: " . htmlspecialchars($_GET['detail'] ?? 'Bentrok');
        ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
    </div>
<?php endif; ?>

<div class="card card-custom mb-4">
    <div class="card-body-custom py-3">
        <form method="GET" class="row g-2 align-items-center">
            <div class="col-auto">
                <label class="col-form-label fw-bold text-muted">Filter Kelas:</label>
            </div>
            <div class="col-auto">
                <select name="kelas_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="0">-- Semua Kelas --</option>
                    <?php foreach($kelases as $k): ?>
                        <option value="<?= $k['id'] ?>" <?= $filter_kelas == $k['id'] ? 'selected' : '' ?>><?= htmlspecialchars($k['nama_kelas']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-auto ms-3">
                <label class="col-form-label fw-bold text-muted">Semester:</label>
            </div>
            <div class="col-auto">
                <select name="semester" class="form-select form-select-sm" onchange="this.form.submit()">
                    <option value="1" <?= $filter_smt == 1 ? 'selected' : '' ?>>1 (Ganjil)</option>
                    <option value="2" <?= $filter_smt == 2 ? 'selected' : '' ?>>2 (Genap)</option>
                </select>
            </div>
            <div class="col-auto ms-3">
                <label class="col-form-label fw-bold text-muted">Tahun Ajaran:</label>
            </div>
            <div class="col-auto">
                <input type="text" name="tahun_ajaran" class="form-control form-control-sm" value="<?= htmlspecialchars($filter_ta) ?>" style="width: 120px;" onchange="this.form.submit()">
            </div>
        </form>
    </div>
</div>

<div class="card card-custom">
    <div class="card-body-custom">
        <div class="table-responsive">
            <table class="table table-hover table-bordered align-middle">
                <thead class="table-light">
                    <tr>
                        <th width="3%" class="text-center no-sort"><input type="checkbox" id="check-all" class="form-check-input"></th>
                        <th width="5%">No</th>
                        <th>Hari</th>
                        <th>Waktu</th>
                        <th>Kelas</th>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengajar</th>
                        <th width="10%">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if($result->num_rows > 0): $no = 1; while($row = $result->fetch_assoc()): ?>
                    <tr>
                        <td class="text-center"><input type="checkbox" class="row-checkbox form-check-input" value="<?= $row['id']; ?>"></td>
                        <td><?= $no++; ?></td>
                        <td class="fw-bold"><?= $row['hari']; ?></td>
                        <td><span class="badge bg-secondary"><?= substr($row['jam_mulai'],0,5) ?> - <?= substr($row['jam_selesai'],0,5) ?></span></td>
                        <td class="text-primary fw-bold"><?= htmlspecialchars($row['nama_kelas']); ?></td>
                        <td><?= htmlspecialchars($row['nama_mapel']); ?></td>
                        <td><?= htmlspecialchars($row['guru'] ?? '-'); ?></td>
                        <td>
                            <a href="jadwal.php?delete=<?= $row['id'] ?>&kelas_id=<?= $filter_kelas ?>&semester=<?= $filter_smt ?>&tahun_ajaran=<?= urlencode($filter_ta) ?>" class="btn btn-sm btn-danger" onclick="return confirm('Hapus jadwal ini?')"><i class="fas fa-trash"></i></a>
                        </td>
                    </tr>
                    <?php endwhile; else: ?>
                    <tr><td colspan="8" class="text-center text-muted py-4">Belum ada jadwal. Silakan tambah manual atau auto-generate.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Manual Modal -->
<div class="modal fade" id="addModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" method="POST">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">Tambah Jadwal Manual</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Hari *</label>
                    <select name="hari" class="form-select" required>
                        <option value="Senin">Senin</option>
                        <option value="Selasa">Selasa</option>
                        <option value="Rabu">Rabu</option>
                        <option value="Kamis">Kamis</option>
                        <option value="Jumat">Jumat</option>
                        <option value="Sabtu">Sabtu</option>
                        <option value="Minggu">Minggu</option>
                    </select>
                </div>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Jam Mulai *</label>
                        <input type="time" name="jam_mulai" class="form-control" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Jam Selesai *</label>
                        <input type="time" name="jam_selesai" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label">Kelas *</label>
                    <select name="kelas_id" class="form-select" required>
                        <option value="">-- Pilih Kelas --</option>
                        <?php foreach($kelases as $k): ?>
                            <option value="<?= $k['id'] ?>"><?= htmlspecialchars($k['nama_kelas']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Mata Pelajaran *</label>
                    <select name="mapel_id" class="form-select" required>
                        <option value="">-- Pilih Mapel --</option>
                        <?php foreach($mapels as $m): ?>
                            <option value="<?= $m['id'] ?>"><?= htmlspecialchars($m['nama_mapel']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="alert alert-warning small py-2 mb-0">
                    <i class="fas fa-exclamation-triangle"></i> Sistem akan memblokir jika guru mapel tersebut sudah memiliki jadwal di jam dan hari yang sama pada kelas lain (Mencegah Bentrok).
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="add_manual" class="btn btn-primary">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Auto Generate Modal -->
<div class="modal fade" id="autoModal" tabindex="-1">
    <div class="modal-dialog">
        <form class="modal-content" action="jadwal_auto.php" method="POST">
            <div class="modal-header bg-warning">
                <h5 class="modal-title text-dark"><i class="fas fa-magic me-2"></i> Auto-Generate & Pengaturan JP</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger small py-2 mb-3">
                    <i class="fas fa-exclamation-circle me-1"></i> <strong>Perhatian:</strong> Proses ini akan MENGHAPUS seluruh jadwal yang sudah ada dan membuat ulang jadwal baru secara otomatis!
                </div>
                
                <h6 class="fw-bold text-primary border-bottom pb-2">Pengaturan Waktu (JP)</h6>
                <div class="row">
                    <div class="col-6 mb-3">
                        <label class="form-label">Jam Mulai Sekolah</label>
                        <input type="time" name="jam_mulai_hari" class="form-control" value="07:00" required>
                    </div>
                    <div class="col-6 mb-3">
                        <label class="form-label">Durasi 1 JP (Menit)</label>
                        <input type="number" name="durasi_jp" class="form-control" value="40" required min="10">
                    </div>
                    <div class="col-12 mb-3">
                        <label class="form-label">Maksimal JP Per Hari (Per Kelas)</label>
                        <input type="number" name="jumlah_jp" class="form-control" value="8" required min="1" max="15">
                    </div>
                </div>

                <h6 class="fw-bold text-primary border-bottom pb-2 mt-2">Pengaturan Istirahat</h6>
                <div class="row">
                    <div class="col-6 mb-2">
                        <label class="form-label text-muted small">Istirahat 1 Setelah JP ke-</label>
                        <input type="number" name="jeda_setelah_jp_1" class="form-control" value="4" min="0">
                        <small class="text-muted" style="font-size: 10px;">Isi 0 jika tidak ada</small>
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label text-muted small">Durasi Istirahat 1 (Menit)</label>
                        <input type="number" name="durasi_jeda_1" class="form-control" value="15" min="0">
                    </div>

                    <div class="col-6 mb-2">
                        <label class="form-label text-muted small">Istirahat 2 Setelah JP ke-</label>
                        <input type="number" name="jeda_setelah_jp_2" class="form-control" value="6" min="0">
                        <small class="text-muted" style="font-size: 10px;">Isi 0 jika tidak ada</small>
                    </div>
                    <div class="col-6 mb-2">
                        <label class="form-label text-muted small">Durasi Istirahat 2 (Menit)</label>
                        <input type="number" name="durasi_jeda_2" class="form-control" value="15" min="0">
                    </div>
                </div>

                <h6 class="fw-bold text-primary border-bottom pb-2 mt-3">Pilih Hari Pembelajaran</h6>
                <div class="mb-3 d-flex flex-wrap gap-2">
                    <?php 
                    $days = ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'];
                    foreach($days as $d): ?>
                        <div class="form-check form-check-inline">
                            <input class="form-check-input" type="checkbox" name="hari_aktif[]" value="<?= $d ?>" id="hari_<?= $d ?>" <?= in_array($d, ['Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat']) ? 'checked' : '' ?>>
                            <label class="form-check-label" for="hari_<?= $d ?>"><?= $d ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>

            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button type="submit" name="generate" class="btn btn-warning fw-bold text-dark"><i class="fas fa-cogs me-1"></i> Mulai Generate</button>
            </div>
        </form>
    </div>
</div>

<?php include 'layouts/footer.php'; ?>
