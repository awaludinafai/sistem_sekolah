<?php
require_once 'koneksi.php';
cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);

$type = isset($_GET['type']) ? bersihkan_input($_GET['type']) : '';
if (empty($type)) {
    die("Tipe tabel tidak valid.");
}

$filename = "Export_{$type}_" . date('Ymd_His') . ".csv";

header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename=' . $filename);
$output = fopen('php://output', 'w');
// Add BOM for correct UTF-8 rendering in Excel
fputs($output, $bom =(chr(0xEF) . chr(0xBB) . chr(0xBF)));

if ($type === 'siswa') {
    // Read filters
    $filter_kelas = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
    $filter_status = isset($_GET['status']) ? bersihkan_input($_GET['status']) : '';
    $filter_tahun = isset($_GET['tahun_lulus']) ? bersihkan_input($_GET['tahun_lulus']) : '';
    $filter_beasiswa = isset($_GET['is_beasiswa']) ? bersihkan_input($_GET['is_beasiswa']) : '';
    $filter_status_yp = isset($_GET['status_yatim_piatu']) ? bersihkan_input($_GET['status_yatim_piatu']) : '';

    $where_clauses = [];

    if ($filter_status === 'aktif') {
        $where_clauses[] = "s.status_lulus NOT IN ('Lulus', 'Lulus Tertunda', 'Keluar', 'Mutasi')";
    } elseif ($filter_status === 'lulus') {
        $where_clauses[] = "s.status_lulus IN ('Lulus', 'Lulus Tertunda')";
    } elseif ($filter_status === 'mutasi') {
        $where_clauses[] = "s.status_lulus IN ('Keluar', 'Mutasi')";
    }

    if ($filter_kelas > 0) {
        $where_clauses[] = "s.kelas_id = $filter_kelas";
    }

    if (!empty($filter_tahun)) {
        $where_clauses[] = "s.tahun_lulus = '" . $koneksi->real_escape_string($filter_tahun) . "'";
    }

    if ($filter_beasiswa === 'Ya') {
        $where_clauses[] = "s.is_beasiswa = 'Ya'";
    }

    if (!empty($filter_status_yp) || isset($_GET['is_yatim_piatu'])) {
        $where_clauses[] = "(s.ket_ayah = 'Sudah Meninggal' OR s.ket_ibu = 'Sudah Meninggal')";
        if ($filter_status_yp == 'yatim') {
            $where_clauses[] = "s.ket_ayah = 'Sudah Meninggal' AND (s.ket_ibu IS NULL OR s.ket_ibu != 'Sudah Meninggal')";
        } elseif ($filter_status_yp == 'piatu') {
            $where_clauses[] = "s.ket_ibu = 'Sudah Meninggal' AND (s.ket_ayah IS NULL OR s.ket_ayah != 'Sudah Meninggal')";
        } elseif ($filter_status_yp == 'yatim_piatu') {
            $where_clauses[] = "s.ket_ayah = 'Sudah Meninggal' AND s.ket_ibu = 'Sudah Meninggal'";
        }
    }

    $where = "";
    if (count($where_clauses) > 0) {
        $where = "WHERE " . implode(" AND ", $where_clauses);
    }

    // Headers (54 fields)
    $headers = [
        'ID', 'Nama Lengkap', 'NISN', 'NIS', 'Kelas', 'Jurusan', 'NIK', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir',
        'Tahun Masuk', 'Tanggal Diterima', 'Asal Sekolah', 'Agama', 'Jumlah Saudara Kandung', 'Jumlah Saudara Tiri',
        'Alamat (Sesuai KK)', 'Alamat Domisili', 'No HP', 'Email', 'Tinggi Badan (cm)', 'Berat Badan (kg)', 'Lingkar Kepala (cm)',
        'No Kartu Bantuan', 'Penerima Beasiswa', 'Jenis Beasiswa', 'Status Kelulusan', 'Tahun Kelulusan',
        'Nama Ibu', 'Tempat/Tgl Lahir Ibu', 'Status/Keterangan Ibu', 'Pekerjaan Ibu', 'Pendidikan Ibu', 'Penghasilan Ibu', 'Alamat Ibu', 'No HP Ibu', 'Email Ibu',
        'Nama Ayah', 'Tempat/Tgl Lahir Ayah', 'Status/Keterangan Ayah', 'Pekerjaan Ayah', 'Pendidikan Ayah', 'Penghasilan Ayah', 'Alamat Ayah', 'No HP Ayah', 'Email Ayah',
        'Nama Wali', 'Tempat/Tgl Lahir Wali', 'Pekerjaan Wali', 'Pendidikan Wali', 'Penghasilan Wali', 'Alamat Wali', 'No HP Wali', 'Email Wali'
    ];
    fputcsv($output, $headers);

    if (isset($_GET['template']) && $_GET['template'] === 'true') {
        fclose($output);
        exit;
    }

    $query = "SELECT s.*, k.nama_kelas, j.nama_jurusan FROM siswa s LEFT JOIN kelas k ON s.kelas_id = k.id LEFT JOIN jurusan j ON k.jurusan_id = j.id $where ORDER BY s.nama ASC";
    $res = $koneksi->query($query);
    while($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['id'], 
            $row['nama'], 
            $row['nisn'], 
            $row['nis'], 
            $row['nama_kelas'], 
            $row['nama_jurusan'], 
            $row['nik'], 
            $row['jenis_kelamin'], 
            $row['tempat_lahir'], 
            $row['tanggal_lahir'],
            $row['tahun_masuk'], 
            $row['tanggal_diterima'], 
            $row['asal_sekolah'], 
            $row['agama'], 
            $row['jml_saudara_kandung'], 
            $row['jml_saudara_tiri'],
            $row['alamat'], 
            $row['alamat_domisili'], 
            $row['no_hp'], 
            $row['email'], 
            $row['tinggi_badan'], 
            $row['berat_badan'], 
            $row['lingkar_kepala'],
            $row['no_kartu_bantuan'], 
            $row['is_beasiswa'], 
            $row['jenis_beasiswa'], 
            $row['status_lulus'], 
            $row['tahun_lulus'],
            $row['nama_ibu'], 
            $row['tmp_tgl_lahir_ibu'], 
            $row['ket_ibu'], 
            $row['pekerjaan_ibu'], 
            $row['pendidikan_ibu'], 
            $row['penghasilan_ibu'], 
            $row['alamat_ibu'], 
            $row['no_hp_ibu'], 
            $row['email_ibu'],
            $row['nama_ayah'], 
            $row['tmp_tgl_lahir_ayah'], 
            $row['ket_ayah'], 
            $row['pekerjaan_ayah'], 
            $row['pendidikan_ayah'], 
            $row['penghasilan_ayah'], 
            $row['alamat_ayah'], 
            $row['no_hp_ayah'], 
            $row['email_ayah'],
            $row['nama_wali'], 
            $row['tmp_tgl_lahir_wali'], 
            $row['pekerjaan_wali'], 
            $row['pendidikan_wali'], 
            $row['penghasilan_wali'], 
            $row['alamat_wali'], 
            $row['no_hp_wali'], 
            $row['email_wali']
        ]);
    }
} elseif ($type === 'guru') {
    fputcsv($output, [
        'ID', 'Nama Lengkap', 'NIK', 'Jenis Kelamin', 'Tempat Lahir', 'Tanggal Lahir', 
        'Nama Ibu Kandung', 'Agama', 'Status Pegawai', 'Alamat', 'Email', 'No HP', 
        'NIP', 'NUPTK', 'NRG', 'NPWP', 'No SK Pengangkatan', 'Tahun Masuk', 
        'Pendidikan Terakhir', 'Jenis GTK (Guru/Tendik)', 'Jabatan'
    ]);

    if (isset($_GET['template']) && $_GET['template'] === 'true') {
        fclose($output);
        exit;
    }

    $query = "SELECT * FROM guru ORDER BY nama ASC";
    $res = $koneksi->query($query);
    while($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['id'], $row['nama'], $row['nik'], $row['jenis_kelamin'], $row['tempat_lahir'], $row['tanggal_lahir'], 
            $row['nama_ibu_kandung'], $row['agama'], $row['status_pegawai'], $row['alamat'], $row['email'], $row['no_hp'], 
            $row['nip'], $row['nuptk'], $row['nrg'], $row['npwp'], $row['no_sk_pengangkatan'], $row['tahun_masuk'], 
            $row['pendidikan_terakhir'], $row['jenis_gtk'], $row['jabatan']
        ]);
    }
} elseif ($type === 'kelas') {
    fputcsv($output, ['ID', 'Tingkat', 'Nama Kelas', 'Jurusan', 'Wali Kelas']);
    $query = "SELECT k.*, j.nama_jurusan, g.nama as wali_kelas FROM kelas k LEFT JOIN jurusan j ON k.jurusan_id = j.id LEFT JOIN guru g ON k.wali_kelas_id = g.id ORDER BY k.tingkat ASC, k.nama_kelas ASC";
    $res = $koneksi->query($query);
    while($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['id'], $row['tingkat'], $row['nama_kelas'], $row['nama_jurusan'], $row['wali_kelas']
        ]);
    }
} elseif ($type === 'mapel') {
    fputcsv($output, ['ID', 'Kode Mapel', 'Nama Mata Pelajaran', 'Guru Pengampu', 'Kelas Terhubung', 'Tugas (%)', 'Ulangan Harian (%)', 'UTS (%)', 'UAS (%)', 'Kehadiran (%)']);
    $query = "SELECT m.*, g.nama as guru_pengampu, 
    (SELECT GROUP_CONCAT(k.nama_kelas SEPARATOR ', ') 
     FROM mapel_kelas mk 
     JOIN kelas k ON mk.kelas_id = k.id 
     WHERE mk.mapel_id = m.id) as daftar_kelas
    FROM mapel m 
    LEFT JOIN guru g ON m.guru_id = g.id 
    ORDER BY m.nama_mapel ASC";
    $res = $koneksi->query($query);
    while($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['id'],
            $row['kode_mapel'],
            $row['nama_mapel'],
            $row['guru_pengampu'] ?? 'Belum Diatur',
            $row['daftar_kelas'] ?? '-',
            $row['persen_tugas'],
            $row['persen_uh'] ?? 0,
            $row['persen_uts'],
            $row['persen_uas'],
            $row['persen_absen'] ?? 0
        ]);
    }
} elseif ($type === 'keuangan') {
    cek_akses(['admin', 'kepsek', 'bendahara', 'guru']);
    $role = $_SESSION['role'];
    $user_id = $_SESSION['user_id'];
    
    $filter_bulan = !empty($_GET['bulan']) ? $_GET['bulan'] : date('m');
    $filter_tahun = !empty($_GET['tahun']) ? $_GET['tahun'] : date('Y');
    
    if ($role == 'guru') {
        $query = "SELECT * FROM keuangan WHERE user_id = $user_id AND MONTH(tanggal) = '$filter_bulan' AND YEAR(tanggal) = '$filter_tahun' ORDER BY tanggal ASC, id ASC";
        fputcsv($output, ['ID', 'Nama Barang', 'Jumlah Barang', 'Nominal (Rp)', 'Tempat Belanja', 'Orang Berkaitan', 'Tanggal']);
    } else {
        $query = "SELECT k.*, u.nama_lengkap as penginput FROM keuangan k LEFT JOIN users u ON k.user_id = u.id WHERE MONTH(k.tanggal) = '$filter_bulan' AND YEAR(k.tanggal) = '$filter_tahun' ORDER BY k.tanggal ASC, k.id ASC";
        fputcsv($output, ['ID', 'Nama Barang', 'Jumlah Barang', 'Nominal (Rp)', 'Tempat Belanja', 'Orang Berkaitan', 'Tanggal', 'Penginput']);
    }
    
    $res = $koneksi->query($query);
    while($row = $res->fetch_assoc()) {
        $data = [
            $row['id'], $row['nama_barang'], $row['jumlah_barang'], $row['nominal'], 
            $row['tempat_belanja'], $row['orang_berkaitan'], $row['tanggal']
        ];
        if ($role != 'guru') {
            $data[] = $row['penginput'] ?? '-';
        }
        fputcsv($output, $data);
    }
} elseif ($type === 'users') {
    cek_akses(['admin']);
    fputcsv($output, ['ID', 'Username', 'Role', 'Nama Lengkap']);
    
    $tab = isset($_GET['tab']) ? bersihkan_input($_GET['tab']) : 'staf';
    if ($tab == 'siswa') {
        $where_role = "role = 'siswa'";
    } elseif ($tab == 'orang_tua') {
        $where_role = "role = 'orang_tua'";
    } else {
        $where_role = "role IN ('admin', 'kepsek', 'kurikulum', 'bendahara', 'guru', 'tendik', 'waka')";
    }
    
    $query = "SELECT id, username, role, nama_lengkap FROM users WHERE $where_role ORDER BY role ASC, nama_lengkap ASC";
    $res = $koneksi->query($query);
    while($row = $res->fetch_assoc()) {
        fputcsv($output, [
            $row['id'], $row['username'], $row['role'], $row['nama_lengkap']
        ]);
    }
} elseif ($type === 'absensi_rekap') {
    cek_akses(['admin', 'kepsek', 'kurikulum', 'guru']);
    $role = $_SESSION['role'];
    $is_admin_or_staff = in_array($role, ['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);
    $kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
    
    if (!$is_admin_or_staff) {
        $stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
        $stmt_guru->bind_param("i", $_SESSION['user_id']);
        $stmt_guru->execute();
        $guru = $stmt_guru->get_result()->fetch_assoc();
        $guru_id = $guru ? $guru['id'] : 0;
        
        $is_valid_class = false;
        if ($guru_id > 0 && $kelas_id > 0) {
            $check_q = $koneksi->query("SELECT id FROM kelas WHERE id = $kelas_id AND wali_kelas_id = $guru_id");
            if ($check_q && $check_q->num_rows > 0) {
                $is_valid_class = true;
            }
        }
        if (!$is_valid_class) {
            fputcsv($output, ['Akses Ditolak', 'Anda bukan Wali Kelas dari kelas yang diminta.']);
            fclose($output);
            exit;
        }
    }
    
    $tipe = isset($_GET['tipe']) ? $_GET['tipe'] : 'bulanan';
    $bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
    $tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
    $semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
    
    fputcsv($output, ['No', 'NISN', 'Nama Siswa', 'L/P', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Persentase Hadir (%)']);
    
    if ($kelas_id > 0) {
        if ($tipe === 'semester') {
            $year_parts = explode('/', $tahun_ajaran);
            $year1 = (int)$year_parts[0];
            $year2 = isset($year_parts[1]) ? (int)$year_parts[1] : ($year1 + 1);
            if ($semester === 1) {
                $cond_date = "a.tanggal >= '$year1-07-01' AND a.tanggal <= '$year1-12-31'";
            } else {
                $cond_date = "a.tanggal >= '$year2-01-01' AND a.tanggal <= '$year2-06-30'";
            }
        } else {
            $cond_date = "DATE_FORMAT(a.tanggal, '%Y-%m') = '$bulan'";
        }

        $query = "
            SELECT 
                s.id, s.nisn, s.nama, s.jenis_kelamin,
                SUM(CASE WHEN a.status = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                SUM(CASE WHEN a.status = 'Sakit' THEN 1 ELSE 0 END) as total_sakit,
                SUM(CASE WHEN a.status = 'Izin' THEN 1 ELSE 0 END) as total_izin,
                SUM(CASE WHEN a.status = 'Alpa' THEN 1 ELSE 0 END) as total_alpa
            FROM siswa s
            LEFT JOIN absensi a ON s.id = a.siswa_id AND $cond_date
            WHERE s.kelas_id = $kelas_id
            GROUP BY s.id
            ORDER BY s.nama ASC
        ";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $total_hari = $row['total_hadir'] + $row['total_sakit'] + $row['total_izin'] + $row['total_alpa'];
            $persen = $total_hari > 0 ? round(($row['total_hadir'] / $total_hari) * 100, 2) : 100;
            
            fputcsv($output, [
                $no++,
                $row['nisn'],
                $row['nama'],
                $row['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P',
                $row['total_hadir'],
                $row['total_sakit'],
                $row['total_izin'],
                $row['total_alpa'],
                $persen . '%'
            ]);
        }
    }
} elseif ($type === 'absensi_mapel_rekap') {
    cek_akses(['admin', 'kepsek', 'kurikulum', 'waka', 'tendik', 'guru']);
    $role = $_SESSION['role'];
    $is_admin_or_staff = in_array($role, ['admin', 'kepsek', 'kurikulum', 'waka', 'tendik']);
    $kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
    $mapel_id = isset($_GET['mapel_id']) ? (int)$_GET['mapel_id'] : 0;
    
    if (!$is_admin_or_staff) {
        $stmt_guru = $koneksi->prepare("SELECT id FROM guru WHERE user_id = ?");
        $stmt_guru->bind_param("i", $_SESSION['user_id']);
        $stmt_guru->execute();
        $guru = $stmt_guru->get_result()->fetch_assoc();
        $guru_id = $guru ? $guru['id'] : 0;
        
        $is_authorized = false;
        if ($guru_id > 0 && $kelas_id > 0 && $mapel_id > 0) {
            // Check if homeroom teacher (wali kelas)
            $check_wali = $koneksi->query("SELECT id FROM kelas WHERE id = $kelas_id AND wali_kelas_id = $guru_id");
            if ($check_wali && $check_wali->num_rows > 0) {
                $is_authorized = true;
            }
            // Check if subject teacher in that class
            if (!$is_authorized) {
                $check_jadwal = $koneksi->query("SELECT id FROM jadwal WHERE mapel_id = $mapel_id AND kelas_id = $kelas_id AND guru_id = $guru_id");
                if ($check_jadwal && $check_jadwal->num_rows > 0) {
                    $is_authorized = true;
                }
            }
        }
        if (!$is_authorized) {
            fputcsv($output, ['Akses Ditolak', 'Anda tidak memiliki wewenang untuk melihat data kelas/mata pelajaran ini.']);
            fclose($output);
            exit;
        }
    }
    
    $tipe = isset($_GET['tipe']) ? $_GET['tipe'] : 'bulanan';
    $bulan = isset($_GET['bulan']) ? $_GET['bulan'] : date('Y-m');
    $tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;
    $semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
    
    // Ambil data mapel & kelas
    $mapel_q = $koneksi->query("SELECT nama_mapel FROM mapel WHERE id = $mapel_id");
    $nama_mapel = $mapel_q && $mapel_q->num_rows > 0 ? $mapel_q->fetch_assoc()['nama_mapel'] : '';
    $kelas_q = $koneksi->query("SELECT nama_kelas FROM kelas WHERE id = $kelas_id");
    $nama_kelas = $kelas_q && $kelas_q->num_rows > 0 ? $kelas_q->fetch_assoc()['nama_kelas'] : '';
    
    fputcsv($output, ["Rekap Presensi Mapel: $nama_mapel ($nama_kelas)"]);
    fputcsv($output, ["Semester: $semester", "Tahun Pelajaran: $tahun_ajaran"]);
    fputcsv($output, []); // Baris kosong
    fputcsv($output, ['No', 'NISN', 'Nama Siswa', 'L/P', 'Hadir', 'Sakit', 'Izin', 'Alpa', 'Total Pertemuan', 'Persentase Hadir (%)']);
    
    if ($kelas_id > 0 && $mapel_id > 0) {
        if ($tipe === 'semester') {
            $year_parts = explode('/', $tahun_ajaran);
            $year1 = (int)$year_parts[0];
            $year2 = isset($year_parts[1]) ? (int)$year_parts[1] : ($year1 + 1);
            if ($semester === 1) {
                $cond_date = "am.tanggal >= '$year1-07-01' AND am.tanggal <= '$year1-12-31'";
            } else {
                $cond_date = "am.tanggal >= '$year2-01-01' AND am.tanggal <= '$year2-06-30'";
            }
        } else {
            $cond_date = "DATE_FORMAT(am.tanggal, '%Y-%m') = '$bulan'";
        }

        $query = "
            SELECT 
                s.id, s.nisn, s.nama, s.jenis_kelamin,
                SUM(CASE WHEN am.status = 'Hadir' THEN 1 ELSE 0 END) as total_hadir,
                SUM(CASE WHEN am.status = 'Sakit' THEN 1 ELSE 0 END) as total_sakit,
                SUM(CASE WHEN am.status = 'Izin' THEN 1 ELSE 0 END) as total_izin,
                SUM(CASE WHEN am.status = 'Alpa' THEN 1 ELSE 0 END) as total_alpa
            FROM siswa s
            LEFT JOIN absensi_mapel am ON s.id = am.siswa_id AND am.mapel_id = $mapel_id AND am.semester = $semester AND am.tahun_ajaran = '$tahun_ajaran' AND $cond_date
            WHERE s.kelas_id = $kelas_id
            GROUP BY s.id
            ORDER BY s.nama ASC
        ";
        $res = $koneksi->query($query);
        $no = 1;
        while ($row = $res->fetch_assoc()) {
            $total_pertemuan = $row['total_hadir'] + $row['total_sakit'] + $row['total_izin'] + $row['total_alpa'];
            $persen = $total_pertemuan > 0 ? round(($row['total_hadir'] / $total_pertemuan) * 100, 2) : 0;
            
            fputcsv($output, [
                $no++,
                $row['nisn'],
                $row['nama'],
                $row['jenis_kelamin'] == 'Laki-laki' ? 'L' : 'P',
                $row['total_hadir'] ?? 0,
                $row['total_sakit'] ?? 0,
                $row['total_izin'] ?? 0,
                $row['total_alpa'] ?? 0,
                $total_pertemuan,
                $persen . '%'
            ]);
        }
    }
} elseif ($type === 'nilai_rekap') {
    cek_akses(['admin', 'kepsek', 'kurikulum']);
    $kelas_id = isset($_GET['kelas_id']) ? (int)$_GET['kelas_id'] : 0;
    $semester = isset($_GET['semester']) ? (int)$_GET['semester'] : $semester_aktif;
    $tahun_ajaran = isset($_GET['tahun_ajaran']) ? $_GET['tahun_ajaran'] : $tahun_ajaran_aktif;

    if ($kelas_id > 0) {
        // Ambil info kelas
        $k_stmt = $koneksi->prepare("SELECT * FROM kelas WHERE id = ?");
        $k_stmt->bind_param("i", $kelas_id);
        $k_stmt->execute();
        $kelas = $k_stmt->get_result()->fetch_assoc();
        
        // Ambil semua mapel untuk kelas ini
        $mapels = [];
        $m_res = $koneksi->query("
            SELECT m.id, m.nama_mapel 
            FROM mapel m 
            JOIN mapel_kelas mk ON m.id = mk.mapel_id 
            WHERE mk.kelas_id = $kelas_id 
            ORDER BY m.nama_mapel ASC
        ");
        while ($m = $m_res->fetch_assoc()) {
            $mapels[] = $m;
        }

        // Headers
        $headers = ['No', 'NISN', 'Nama Siswa'];
        foreach($mapels as $m) {
            $headers[] = $m['nama_mapel'];
        }
        $headers[] = 'Rata-rata';
        $headers[] = 'Jml Tuntas';
        fputcsv($output, $headers);

        // Ambil semua siswa di kelas ini beserta nilainya (pivot)
        $query = "SELECT id, nisn, nama FROM siswa WHERE kelas_id = $kelas_id ORDER BY nama ASC";
        $s_res = $koneksi->query($query);
        $no = 1;
        while ($s = $s_res->fetch_assoc()) {
            $s_id = $s['id'];
            $nilai_mapel = [];
            $total_nilai = 0;
            $jumlah_mapel_dinilai = 0;
            $jumlah_tuntas = 0;
            
            // Ambil nilai per mapel untuk siswa ini
            $n_query = "
                SELECT mapel_id, nilai_akhir, status_tuntas 
                FROM nilai 
                WHERE siswa_id = $s_id AND semester = $semester AND tahun_ajaran = '$tahun_ajaran'
            ";
            $n_res = $koneksi->query($n_query);
            while ($n = $n_res->fetch_assoc()) {
                $nilai_mapel[$n['mapel_id']] = [
                    'nilai' => $n['nilai_akhir'],
                    'status' => $n['status_tuntas']
                ];
                if ($n['nilai_akhir'] !== NULL) {
                    $total_nilai += $n['nilai_akhir'];
                    $jumlah_mapel_dinilai++;
                    if ($n['status_tuntas'] == 'Tuntas') $jumlah_tuntas++;
                }
            }
            
            $row_data = [
                $no++,
                $s['nisn'],
                $s['nama']
            ];
            
            foreach($mapels as $m) {
                $m_id = $m['id'];
                $n_akhir = $nilai_mapel[$m_id]['nilai'] ?? NULL;
                $row_data[] = $n_akhir !== NULL ? number_format($n_akhir, 1) : '-';
            }
            
            $rata_rata = $jumlah_mapel_dinilai > 0 ? ($total_nilai / $jumlah_mapel_dinilai) : 0;
            $row_data[] = number_format($rata_rata, 1);
            $row_data[] = $jumlah_tuntas . ' / ' . count($mapels);
            
            fputcsv($output, $row_data);
        }
    }
} else {
    // Generic Export untuk tabel lain (ekskul, jadwal, nilai, dll)
    // Gunakan whitelist untuk mencegah akses tidak sah dan SQL Injection
    $allowed_tables = [
        'ekskul', 'ekskul_nilai', 'ekskul_siswa', 'ekskul_absensi', 
        'jadwal', 'nilai', 'tugas_submit', 'materi_pembelajaran', 
        'rpp', 'mapel_kelas', 'sarpras', 'jurusan', 'absensi', 'catatan_wali'
    ];
    
    if (!in_array($type, $allowed_tables)) {
        fputcsv($output, ['Akses Ditolak', 'Tabel ini tidak dapat di-export secara umum atau tidak terdaftar.']);
    } else {
        $res = $koneksi->query("SELECT * FROM `" . $type . "` LIMIT 5000"); // limit agar tidak over memory
        if ($res && $res->num_rows > 0) {
            $first = true;
            while($row = $res->fetch_assoc()) {
                if ($first) {
                    fputcsv($output, array_keys($row));
                    $first = false;
                }
                fputcsv($output, array_values($row));
            }
        } else {
            fputcsv($output, ['Data kosong atau tabel tidak ditemukan di database']);
        }
    }
}

fclose($output);
exit;
