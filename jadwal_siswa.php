<?php
require_once 'koneksi.php';
cek_akses(['siswa', 'orang_tua']);

// Ambil data siswa yang sedang login
$user_id = $_SESSION['user_id'];

if ($_SESSION['role'] == 'orang_tua') {
    // Jika orang tua, username biasanya ortu_{nisn}. Kita perlu cari siswa yang nisn nya cocok
    $username_ortu = $koneksi->query("SELECT username FROM users WHERE id = $user_id")->fetch_assoc()['username'];
    $nisn = str_replace('ortu_', '', $username_ortu);
    $stmt = $koneksi->prepare("SELECT * FROM siswa WHERE nisn = ?");
    $stmt->bind_param("s", $nisn);
} else {
    // Jika siswa, gabung via user_id
    $stmt = $koneksi->prepare("SELECT * FROM siswa WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
}

$stmt->execute();
$siswa = $stmt->get_result()->fetch_assoc();

if (!$siswa || empty($siswa['kelas_id'])) {
    die("<script>alert('Data siswa atau kelas belum diatur!'); window.location='index.php';</script>");
}

$kelas_id = $siswa['kelas_id'];

// Ambil info kelas
$kelas_info = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $kelas_id")->fetch_assoc();

// Ambil jadwal siswa tersebut
$query = "
    SELECT j.*, m.nama_mapel, g.nama as guru 
    FROM jadwal j 
    JOIN mapel m ON j.mapel_id = m.id 
    LEFT JOIN guru g ON j.guru_id = g.id 
    WHERE j.kelas_id = $kelas_id AND j.tahun_ajaran = '$tahun_ajaran_aktif' AND j.semester = $semester_aktif
    ORDER BY FIELD(j.hari, 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu', 'Minggu'), j.jam_mulai ASC
";
$result = $koneksi->query($query);

// Kelompokkan jadwal per hari
$jadwal_per_hari = [
    'Senin' => [], 'Selasa' => [], 'Rabu' => [], 'Kamis' => [], 'Jumat' => [], 'Sabtu' => []
];

if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $jadwal_per_hari[$row['hari']][] = $row;
    }
}

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="d-flex justify-content-between align-items-center mb-4">
    <div>
        <h3 class="mb-0 text-secondary fw-bold">Jadwal Pelajaran Saya</h3>
        <p class="mb-0 text-muted">Kelas: <strong><?= htmlspecialchars($kelas_info['nama_kelas']) ?></strong></p>
    </div>
    <button onclick="window.print()" class="btn btn-secondary d-print-none">
        <i class="fas fa-print me-1"></i> Cetak Jadwal
    </button>
</div>

<div id="print-area">
    <!-- Header Cetak Jadwal (Hanya tampil saat print) -->
    <div class="d-none d-print-block text-center mb-4">
        <h3 class="fw-bold mb-1">JADWAL PELAJARAN</h3>
        <p class="mb-0 text-muted">Kelas: <strong><?= htmlspecialchars($kelas_info['nama_kelas']) ?></strong></p>
        <hr style="border: 2px solid #000; opacity: 1; margin: 15px 0 20px 0;">
    </div>

    <div class="row g-4">
        <?php foreach($jadwal_per_hari as $hari => $jadwals): ?>
            <div class="col-md-6 col-lg-4">
                <div class="card card-custom h-100 shadow-sm border-0">
                    <div class="card-header bg-primary text-white py-3 border-0">
                        <h5 class="mb-0 fw-bold"><i class="fas fa-calendar-day me-2"></i> <?= $hari ?></h5>
                    </div>
                    <div class="card-body p-0">
                        <?php if(count($jadwals) > 0): ?>
                            <ul class="list-group list-group-flush">
                                <?php foreach($jadwals as $j): ?>
                                    <li class="list-group-item p-3">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="badge bg-light text-dark border"><i class="far fa-clock me-1"></i> <?= substr($j['jam_mulai'],0,5) ?> - <?= substr($j['jam_selesai'],0,5) ?></span>
                                        </div>
                                        <h6 class="fw-bold mb-1 text-primary"><?= htmlspecialchars($j['nama_mapel']) ?></h6>
                                        <small class="text-muted"><i class="fas fa-chalkboard-teacher me-1"></i> <?= htmlspecialchars($j['guru'] ?? 'Belum ada guru') ?></small>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php else: ?>
                            <div class="p-4 text-center text-muted">
                                <p class="mb-0"><em>Tidak ada jadwal</em></p>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</div>

<style>
    @media print {
        body {
            background: white !important;
            color: black !important;
        }
        .sidebar, .top-navbar, .btn, .d-print-none {
            display: none !important;
        }
        .main-content {
            margin-left: 0 !important;
            padding: 0 !important;
        }
        .content-area {
            padding: 0 !important;
        }
        body * {
            visibility: hidden;
        }
        #print-area, #print-area * {
            visibility: visible;
        }
        #print-area {
            position: absolute;
            left: 0;
            top: 0;
            width: 100%;
        }
        .card {
            break-inside: avoid;
            margin-bottom: 20px;
            border: 1px solid #ccc !important;
        }
    }
</style>

<?php include 'layouts/footer.php'; ?>
