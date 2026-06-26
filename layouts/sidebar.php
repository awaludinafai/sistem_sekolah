<!-- Sidebar -->
<div class="sidebar" id="sidebar">
    <div class="logo">
        <a href="index.php" class="d-block w-100">
            <img src="assets/img/logo_sidebar-removebg-preview.png" alt="SMS (School Management System)" class="sidebar-logo">
        </a>
    </div>
    <ul>
        <?php 
        $currentPage = basename($_SERVER['PHP_SELF']); 
        $is_wali_kelas = false;
        $wali_kelas_class_id = 0;
        if (isset($_SESSION['role']) && $_SESSION['role'] == 'guru') {
            $user_id = $_SESSION['user_id'];
            $guru_q = $koneksi->query("SELECT id FROM guru WHERE user_id = $user_id");
            if ($guru_q && $guru_q->num_rows > 0) {
                $guru_id = $guru_q->fetch_assoc()['id'];
                $kelas_q = $koneksi->query("SELECT id FROM kelas WHERE wali_kelas_id = $guru_id LIMIT 1");
                if ($kelas_q && $kelas_q->num_rows > 0) {
                    $is_wali_kelas = true;
                    $wali_kelas_class_id = $kelas_q->fetch_assoc()['id'];
                }
            }
        }
        ?>
        <li>
            <a href="index.php" class="<?= $currentPage == 'index.php' ? 'active' : '' ?>">
                <i class="fas fa-home"></i> <span class="menu-text">Dashboard</span>
            </a>
        </li>
        <?php if(has_role_akses(['admin', 'kepsek'])): ?>
        <li>
            <a href="instansi.php" class="<?= basename($_SERVER['PHP_SELF']) == 'instansi.php' ? 'active' : '' ?>">
                <i class="fas fa-school"></i> <span class="menu-text">Profil Sekolah</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if(has_role_akses(['admin', 'kepsek', 'kurikulum'])): ?>
        <?php $currentPage = basename($_SERVER['PHP_SELF']); ?>
        <?php $isManajemenActive = in_array($currentPage, ['kelas.php', 'jurusan.php', 'pengaturan.php', 'jadwal.php', 'mapel.php']); ?>
        <li>
            <a href="#manajemenMenu" class="d-flex justify-content-between align-items-center <?= $isManajemenActive ? 'active' : '' ?>" data-bs-toggle="collapse" role="button" aria-expanded="<?= $isManajemenActive ? 'true' : 'false' ?>" aria-controls="manajemenMenu">
                <span><i class="fas fa-briefcase"></i> <span class="menu-text">Manajemen</span></span>
                <i class="fas fa-chevron-down"></i>
            </a>
            <ul class="submenu collapse <?= $isManajemenActive ? 'show' : '' ?>" id="manajemenMenu">
                <li>
                    <a href="kelas.php" class="<?= $currentPage == 'kelas.php' ? 'active' : '' ?>">
                        <i class="fas fa-door-open"></i> <span class="menu-text">Ruangan Kelas</span>
                    </a>
                </li>
                <?php if(has_role_akses(['admin', 'kepsek'])): ?>
                <li>
                    <a href="jurusan.php" class="<?= $currentPage == 'jurusan.php' ? 'active' : '' ?>">
                        <i class="fas fa-layer-group"></i> <span class="menu-text">Program Keahlian</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if(has_role_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik'])): ?>
                <li>
                    <a href="pengaturan.php" class="<?= $currentPage == 'pengaturan.php' ? 'active' : '' ?>">
                        <i class="fas fa-cogs"></i> <span class="menu-text">Tahun Pelajaran</span>
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a href="mapel.php" class="<?= $currentPage == 'mapel.php' ? 'active' : '' ?>">
                        <i class="fas fa-book"></i> <span class="menu-text">Mata Pelajaran</span>
                    </a>
                </li>
                <?php if(has_role_akses(['admin', 'kurikulum'])): ?>
                <li>
                    <a href="jadwal.php" class="<?= $currentPage == 'jadwal.php' ? 'active' : '' ?>">
                        <i class="fas fa-calendar-alt"></i> <span class="menu-text">Jadwal Pelajaran</span>
                    </a>
                </li>
                <?php endif; ?>
            </ul>
        </li>
        <?php $isDataUtamaActive = in_array($currentPage, ['guru.php', 'siswa.php', 'kelulusan.php', 'kenaikan_kelas.php', 'ekskul.php', 'siswa_beasiswa.php', 'siswa_yatim_piatu.php', 'siswa_lulus.php', 'siswa_mutasi.php']); ?>
        <li>
            <a href="#dataUtamaMenu" class="d-flex justify-content-between align-items-center <?= $isDataUtamaActive ? 'active' : '' ?>" data-bs-toggle="collapse" role="button" aria-expanded="<?= $isDataUtamaActive ? 'true' : 'false' ?>" aria-controls="dataUtamaMenu">
                <span><i class="fas fa-database"></i> <span class="menu-text">Data Utama</span></span>
                <i class="fas fa-chevron-down"></i>
            </a>
            <ul class="submenu collapse <?= $isDataUtamaActive ? 'show' : '' ?>" id="dataUtamaMenu">
                <li>
                    <a href="guru.php" class="<?= $currentPage == 'guru.php' ? 'active' : '' ?>">
                        <i class="fas fa-chalkboard-teacher"></i> <span class="menu-text">Data Guru & Tendik</span>
                    </a>
                </li>
                <li>
                    <a href="siswa.php" class="<?= $currentPage == 'siswa.php' ? 'active' : '' ?>">
                        <i class="fas fa-user-graduate"></i> <span class="menu-text">Siswa Aktif</span>
                    </a>
                </li>
                <li>
                    <a href="kenaikan_kelas.php" class="<?= $currentPage == 'kenaikan_kelas.php' ? 'active' : '' ?>">
                        <i class="fas fa-exchange-alt"></i> <span class="menu-text">Kenaikan Kelas</span>
                    </a>
                </li>
                <li>
                    <a href="kelulusan.php" class="<?= $currentPage == 'kelulusan.php' ? 'active' : '' ?>">
                        <i class="fas fa-graduation-cap"></i> <span class="menu-text">Kelulusan/Mutasi</span>
                    </a>
                </li>
                <li>
                    <a href="siswa_lulus.php" class="<?= $currentPage == 'siswa_lulus.php' ? 'active' : '' ?>">
                        <i class="fas fa-user-check"></i> <span class="menu-text">Siswa Sudah Lulus</span>
                    </a>
                </li>
                <li>
                    <a href="siswa_mutasi.php" class="<?= $currentPage == 'siswa_mutasi.php' ? 'active' : '' ?>">
                        <i class="fas fa-user-times"></i> <span class="menu-text">Siswa Keluar/Mutasi</span>
                    </a>
                </li>
                <li>
                    <a href="siswa_beasiswa.php" class="<?= $currentPage == 'siswa_beasiswa.php' ? 'active' : '' ?>">
                        <i class="fas fa-award"></i> <span class="menu-text">Penerima Beasiswa</span>
                    </a>
                </li>
                <li>
                    <a href="siswa_yatim_piatu.php" class="<?= $currentPage == 'siswa_yatim_piatu.php' ? 'active' : '' ?>">
                        <i class="fas fa-child"></i> <span class="menu-text">Siswa Yatim & Piatu</span>
                    </a>
                </li>
                <li>
                    <a href="ekskul.php" class="<?= $currentPage == 'ekskul.php' ? 'active' : '' ?>">
                        <i class="fas fa-futbol"></i> <span class="menu-text">Ekstrakurikuler</span>
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>

        <?php if(has_role_akses(['admin', 'guru', 'kurikulum', 'kepsek', 'waka', 'tendik'])): ?>
        <?php $isAkademikActive = in_array($currentPage, ['materi_pembelajaran.php', 'nilai.php', 'tugas.php', 'nilai_rekap_keseluruhan.php', 'absensi_mapel.php', 'absensi_mapel_input.php', 'rpp.php']); ?>
        <li>
            <a href="#akademikMenu" class="d-flex justify-content-between align-items-center <?= $isAkademikActive ? 'active' : '' ?>" data-bs-toggle="collapse" role="button" aria-expanded="<?= $isAkademikActive ? 'true' : 'false' ?>" aria-controls="akademikMenu">
                <span><i class="fas fa-graduation-cap"></i> <span class="menu-text">Akademik</span></span>
                <i class="fas fa-chevron-down"></i>
            </a>
            <ul class="submenu collapse <?= $isAkademikActive ? 'show' : '' ?>" id="akademikMenu">
                <?php if(has_role_akses(['admin', 'guru', 'kurikulum'])): ?>
                <li>
                    <a href="materi_pembelajaran.php" class="<?= $currentPage == 'materi_pembelajaran.php' ? 'active' : '' ?>">
                        <i class="fas fa-file-pdf"></i> <span class="menu-text">Materi & Tugas</span>
                    </a>
                </li>
                <li>
                    <a href="tugas.php" class="<?= $currentPage == 'tugas.php' ? 'active' : '' ?>">
                        <i class="fas fa-tasks"></i> <span class="menu-text">Pengumpulan Tugas</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if(has_role_akses(['admin', 'guru', 'kurikulum', 'kepsek'])): ?>
                <li>
                    <a href="rpp.php" class="<?= $currentPage == 'rpp.php' ? 'active' : '' ?>">
                        <i class="fas fa-file-invoice"></i> <span class="menu-text">RPP / Modul Ajar</span>
                    </a>
                </li>
                <?php endif; ?>
                <?php if(has_role_akses(['admin', 'guru', 'kurikulum'])): ?>
                <li>
                    <a href="absensi_mapel.php" class="<?= in_array($currentPage, ['absensi_mapel.php', 'absensi_mapel_input.php']) ? 'active' : '' ?>">
                        <i class="fas fa-book-reader"></i> <span class="menu-text">Absensi Mapel</span>
                    </a>
                </li>
                <?php endif; ?>
                <li>
                    <a href="nilai.php" class="<?= $currentPage == 'nilai.php' ? 'active' : '' ?>">
                        <i class="fas fa-star"></i> <span class="menu-text">Penilaian (Rapor)</span>
                    </a>
                </li>
                 <?php if(has_role_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik'])): ?>
                 <li>
                     <a href="nilai_rekap_keseluruhan.php" class="<?= $currentPage == 'nilai_rekap_keseluruhan.php' ? 'active' : '' ?>">
                         <i class="fas fa-chart-line"></i> <span class="menu-text">Rekap Penilaian Keseluruhan</span>
                     </a>
                 </li>
                 <?php endif; ?>
            </ul>
        </li>
        <?php endif; ?>

        <?php 
        $show_wali_kelas_menu = has_role_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']) || ($_SESSION['role'] == 'guru' && $is_wali_kelas);
        $isWaliKelasActive = in_array($currentPage, ['absensi.php', 'absensi_rekap.php', 'catatan_wali.php']);
        ?>
        <?php if($show_wali_kelas_menu): ?>
        <li>
            <a href="#waliKelasMenu" class="d-flex justify-content-between align-items-center <?= $isWaliKelasActive ? 'active' : '' ?>" data-bs-toggle="collapse" role="button" aria-expanded="<?= $isWaliKelasActive ? 'true' : 'false' ?>" aria-controls="waliKelasMenu">
                <span><i class="fas fa-user-shield"></i> <span class="menu-text">Wali Kelas</span></span>
                <i class="fas fa-chevron-down"></i>
            </a>
            <ul class="submenu collapse <?= $isWaliKelasActive ? 'show' : '' ?>" id="waliKelasMenu">
                <li>
                    <a href="absensi.php" class="<?= $currentPage == 'absensi.php' ? 'active' : '' ?>">
                        <i class="fas fa-clipboard-list"></i> <span class="menu-text">Absensi Harian</span>
                    </a>
                </li>
                <li>
                    <a href="absensi_rekap.php" class="<?= $currentPage == 'absensi_rekap.php' ? 'active' : '' ?>">
                        <i class="fas fa-chart-bar"></i> <span class="menu-text">Rekap Absensi</span>
                    </a>
                </li>
                <li>
                    <a href="catatan_wali.php" class="<?= $currentPage == 'catatan_wali.php' ? 'active' : '' ?>">
                        <i class="fas fa-comment-dots"></i> <span class="menu-text">Catatan Wali Kelas</span>
                    </a>
                </li>
            </ul>
        </li>
        <?php endif; ?>
        <?php if($_SESSION['role'] == 'guru'): ?>
        <li>
            <a href="profil.php" class="<?= basename($_SERVER['PHP_SELF']) == 'guru_profil.php' ? 'active' : '' ?>">
                <i class="fas fa-user-circle"></i> <span class="menu-text">Profil Saya</span>
            </a>
        </li>
        <li>
            <a href="ekskul_binaan.php" class="<?= basename($_SERVER['PHP_SELF']) == 'ekskul_binaan.php' ? 'active' : '' ?>">
                <i class="fas fa-futbol"></i> <span class="menu-text">Ekskul Binaan</span>
            </a>
        </li>
        <li>
            <a href="mapel.php" class="<?= basename($_SERVER['PHP_SELF']) == 'mapel.php' ? 'active' : '' ?>">
                <i class="fas fa-book"></i> <span class="menu-text">Persentase Nilai Mapel</span>
            </a>
        </li>
        <?php endif; ?>
        
        <?php if(has_role_akses(['siswa', 'orang_tua'])): ?>
        <?php if($_SESSION['role'] == 'siswa' && isset($is_siswa_lulus) && $is_siswa_lulus): ?>
        <li>
            <a href="siswa_kelulusan.php" class="<?= basename($_SERVER['PHP_SELF']) == 'siswa_kelulusan.php' ? 'active' : '' ?>">
                <i class="fas fa-graduation-cap"></i> <span class="menu-text">Kelulusan Saya</span>
            </a>
        </li>
        <li>
            <a href="nilai_siswa.php" class="<?= basename($_SERVER['PHP_SELF']) == 'nilai_siswa.php' ? 'active' : '' ?>">
                <i class="fas fa-file-alt"></i> <span class="menu-text">Nilai Rapor</span>
            </a>
        </li>
        <?php else: ?>
            <?php if($_SESSION['role'] == 'siswa'): ?>
            <li>
                <a href="profil.php" class="<?= basename($_SERVER['PHP_SELF']) == 'siswa_profil.php' ? 'active' : '' ?>">
                    <i class="fas fa-user-circle"></i> <span class="menu-text">Profil & Dokumen Saya</span>
                </a>
            </li>
            <li>
                <a href="rpp.php" class="<?= basename($_SERVER['PHP_SELF']) == 'rpp.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-invoice"></i> <span class="menu-text">RPP / Modul Ajar</span>
                </a>
            </li>
            <li>
                <a href="materi_siswa.php" class="<?= basename($_SERVER['PHP_SELF']) == 'materi_siswa.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-pdf"></i> <span class="menu-text">Materi Pembelajaran</span>
                </a>
            </li>
            <li>
                <a href="tugas.php" class="<?= basename($_SERVER['PHP_SELF']) == 'tugas.php' ? 'active' : '' ?>">
                    <i class="fas fa-tasks"></i> <span class="menu-text">Pengumpulan Tugas</span>
                </a>
            </li>
            <?php endif; ?>
            <li>
                <a href="nilai_siswa.php" class="<?= basename($_SERVER['PHP_SELF']) == 'nilai_siswa.php' ? 'active' : '' ?>">
                    <i class="fas fa-file-alt"></i> <span class="menu-text">Nilai Rapor</span>
                </a>
            </li>
            <li>
                <a href="jadwal_siswa.php" class="<?= basename($_SERVER['PHP_SELF']) == 'jadwal_siswa.php' ? 'active' : '' ?>">
                    <i class="fas fa-calendar"></i> <span class="menu-text">Jadwal Pelajaran</span>
                </a>
            </li>
        <?php endif; ?>
        <?php endif; ?>

        <?php if(has_role_akses(['admin'])): ?>
        <li>
            <a href="sarpras.php" class="<?= basename($_SERVER['PHP_SELF']) == 'sarpras.php' ? 'active' : '' ?>">
                <i class="fas fa-building"></i> <span class="menu-text">Sarpras</span>
            </a>
        </li>
        <?php endif; ?>

        <?php if(has_role_akses(['admin', 'bendahara', 'guru', 'kepsek'])): ?>
        <li>
            <a href="keuangan.php" class="<?= basename($_SERVER['PHP_SELF']) == 'keuangan.php' ? 'active' : '' ?>">
                <i class="fas fa-wallet"></i> <span class="menu-text"><?= $_SESSION['role'] == 'guru' ? 'Input Nota Belanja' : 'Keuangan' ?></span>
            </a>
        </li>
        <?php endif; ?>

        <?php if(has_role_akses(['admin'])): ?>
        <li>
            <a href="users.php" class="<?= basename($_SERVER['PHP_SELF']) == 'users.php' ? 'active' : '' ?>">
                <i class="fas fa-users-cog"></i> <span class="menu-text">Manajemen Pengguna</span>
            </a>
        </li>
        <li>
            <a href="backup.php" class="<?= basename($_SERVER['PHP_SELF']) == 'backup.php' ? 'active' : '' ?>">
                <i class="fas fa-database"></i> <span class="menu-text">Cadangan</span>
            </a>
        </li>
        <?php endif; ?>

        <li>
            <a href="faq.php" class="<?= basename($_SERVER['PHP_SELF']) == 'faq.php' ? 'active' : '' ?>">
                <i class="fas fa-question-circle"></i> <span class="menu-text">FAQ Aplikasi</span>
            </a>
        </li>
        <li>
            <a href="logout.php" class="text-danger mt-4">
                <i class="fas fa-sign-out-alt"></i> <span class="menu-text">Keluar</span>
            </a>
        </li>
    </ul>
</div>
<!-- End Sidebar -->

<!-- Main Content Wrapper -->
<div class="main-content w-100">
    <!-- Top Navbar -->
    <div class="top-navbar">
        <div class="sidebar-toggler">
            <i class="fas fa-bars"></i>
        </div>
        <div>
            <h5 class="mb-0 fw-bold d-none d-md-block title-app">SMS <span class="title-em">(School Management System)</span></h5>
        </div>
        <div class="user-profile dropdown">
            <div class="text-end me-2 d-none d-sm-block">
                <div class="fw-bold" style="font-size: 14px; color: #2c3e50;"><?= htmlspecialchars($_SESSION['nama_lengkap']); ?></div>
                <div class="text-muted" style="font-size: 12px; text-transform: uppercase;"><?= htmlspecialchars($_SESSION['role']); ?></div>
            </div>
            <a class="nav-link dropdown-toggle" href="#" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                <img src="https://ui-avatars.com/api/?name=<?= urlencode($_SESSION['nama_lengkap']); ?>&background=random" alt="Profile">
            </a>
            <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm mt-2">
                <li><a class="dropdown-item" href="profil.php"><i class="fas fa-user me-2 text-muted"></i> Profil Saya</a></li>
                <li><hr class="dropdown-divider"></li>
                <li><a class="dropdown-item text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Keluar</a></li>
            </ul>
        </div>
    </div>
    <!-- End Top Navbar -->
    
    <!-- Content Area -->
    <div class="content-area">
