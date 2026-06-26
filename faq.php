<?php
require_once 'koneksi.php';
cek_login(); // Semua user yang login dapat mengakses FAQ

$hide_footer = true;

include 'layouts/header.php';
include 'layouts/sidebar.php';
?>

<div class="row mb-4 mt-2">
    <div class="col-md-8 mx-auto text-center">
        <div class="badge bg-light text-primary px-3 py-2 rounded-pill mb-2 fw-bold text-uppercase shadow-sm">Pusat Bantuan</div>
        <h2 class="fw-bold text-secondary mb-2">FAQ & Panduan Aplikasi</h2>
        <p class="text-muted fs-6">Temukan jawaban instan atas pertanyaan umum mengenai penggunaan SMS (School Management System).</p>
        
        <!-- Search bar -->
        <div class="input-group input-group-lg shadow-sm rounded-pill overflow-hidden mt-4 border border-light" style="background: #fff;">
            <span class="input-group-text bg-white border-0 ps-4 text-muted"><i class="fas fa-search"></i></span>
            <input type="text" id="searchFaq" class="form-control border-0 ps-2 fs-6 py-3" placeholder="Ketik kata kunci pertanyaan di sini (misal: password, rapor, tugas)..." style="box-shadow: none;">
        </div>
    </div>
</div>

<!-- Tabs Category Filter -->
<div class="d-flex justify-content-center flex-wrap gap-2 mb-5">
    <button class="btn btn-outline-primary rounded-pill px-4 py-2 filter-btn active fw-bold shadow-sm" data-category="all">
        <i class="fas fa-th me-1"></i> Semua Kategori
    </button>
    <button class="btn btn-outline-primary rounded-pill px-4 py-2 filter-btn fw-bold shadow-sm" data-category="umum">
        <i class="fas fa-user-cog me-1"></i> Umum & Akun
    </button>
    <button class="btn btn-outline-primary rounded-pill px-4 py-2 filter-btn fw-bold shadow-sm" data-category="akademik">
        <i class="fas fa-graduation-cap me-1"></i> Akademik
    </button>
    <button class="btn btn-outline-primary rounded-pill px-4 py-2 filter-btn fw-bold shadow-sm" data-category="rapor">
        <i class="fas fa-file-invoice me-1"></i> Nilai Rapor
    </button>
    <button class="btn btn-outline-primary rounded-pill px-4 py-2 filter-btn fw-bold shadow-sm" data-category="keuangan">
        <i class="fas fa-wallet me-1"></i> Keuangan & Sistem
    </button>
</div>

<!-- Accordion FAQ -->
<div class="row mb-5">
    <div class="col-md-9 mx-auto">
        <div class="accordion accordion-custom" id="accordionFaq">
            
            <!-- KATEGORI UMUM -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="umum">
                <div class="card-header bg-white border-0 py-3" id="headingOne">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseOne" aria-expanded="false" aria-controls="collapseOne">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara mengubah profil dan foto saya?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseOne" class="collapse" aria-labelledby="headingOne" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Anda dapat masuk ke menu profil Anda (misalnya menu <strong>Profil Saya</strong> di sidebar bagi Guru, atau klik menu profil di pojok kanan atas) lalu klik tombol unggah foto atau perbarui biodata pribadi yang tersedia pada tab dokumen atau info pribadi.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="umum">
                <div class="card-header bg-white border-0 py-3" id="headingTwo">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwo" aria-expanded="false" aria-controls="collapseTwo">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana jika saya lupa password akun saya?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseTwo" class="collapse" aria-labelledby="headingTwo" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Demi alasan keamanan, fitur reset password mandiri tidak disediakan. Silakan hubungi unit **Tata Usaha (TU)** atau **Administrator IT Sekolah** untuk meminta pengaturan ulang kata sandi Anda ke default.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="umum">
                <div class="card-header bg-white border-0 py-3" id="headingThree">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThree" aria-expanded="false" aria-controls="collapseThree">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Apakah sistem ini dapat diakses dengan baik di ponsel pintar?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseThree" class="collapse" aria-labelledby="headingThree" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Ya. Aplikasi SMS (School Management System) ini dirancang menggunakan desain tata letak responsif (mobile-friendly), sehingga Anda dapat membukanya melalui peramban mobile (seperti Chrome atau Safari) di smartphone Anda dengan nyaman.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="umum">
                <div class="card-header bg-white border-0 py-3" id="headingThreePointFive">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThreePointFive" aria-expanded="false" aria-controls="collapseThreePointFive">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Siapa pembuat/pengembang aplikasi SMS (School Management System) ini?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseThreePointFive" class="collapse" aria-labelledby="headingThreePointFive" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Aplikasi SMS (School Management System) ini dikembangkan dan dibuat oleh <strong>afweb.id</strong>. Untuk informasi lebih lanjut, konsultasi, kustomisasi fitur, atau bantuan teknis, Anda dapat menghubungi tim pengembang melalui situs resmi atau saluran informasi di <a href="https://www.instagram.com/afweb.id" target="_blank" class="fw-bold text-decoration-none">afweb.id</a>.
                    </div>
                </div>
            </div>

            <!-- KATEGORI AKADEMIK -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="akademik">
                <div class="card-header bg-white border-0 py-3" id="headingFour">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFour" aria-expanded="false" aria-controls="collapseFour">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara guru membagikan materi pembelajaran dan tugas?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseFour" class="collapse" aria-labelledby="headingFour" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Guru dapat menavigasi ke menu <strong>Materi & Tugas</strong> di sidebar, lalu menekan tombol <strong>Tambah Materi</strong>. Masukkan informasi ringkasan materi, tentukan kelas dan mata pelajaran, serta lampirkan berkas materi (PDF/Gambar) jika ada. Jika tugas diaktifkan, tentukan tenggat waktu pengumpulan berkas.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="akademik">
                <div class="card-header bg-white border-0 py-3" id="headingFive">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFive" aria-expanded="false" aria-controls="collapseFive">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana siswa mengumpulkan tugas secara online?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseFive" class="collapse" aria-labelledby="headingFive" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Siswa dapat masuk ke menu <strong>Materi & Tugas</strong> di halaman akun mereka. Pilih judul pembelajaran yang aktif, baca petunjuk guru, lalu tekan tombol <strong>Kumpulkan Tugas</strong> di bagian bawah halaman untuk mengunggah file hasil kerja mereka.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="akademik">
                <div class="card-header bg-white border-0 py-3" id="headingSix">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSix" aria-expanded="false" aria-controls="collapseSix">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Di mana guru dapat mengunggah RPP / Modul Ajar?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseSix" class="collapse" aria-labelledby="headingSix" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Guru dapat mengakses menu <strong>RPP / Modul Ajar</strong> di sidebar, lalu klik tombol <strong>Unggah Dokumen RPP</strong>. Dokumen RPP yang diunggah akan otomatis terhubung dengan profil guru dan dapat dipantau oleh Kepala Sekolah atau Waka Kurikulum.
                    </div>
                </div>
            </div>
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="akademik">
                <div class="card-header bg-white border-0 py-3" id="headingSixteen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSixteen" aria-expanded="false" aria-controls="collapseSixteen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara menuliskan nama mata pelajaran Muatan Lokal (Mulok) di sistem?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseSixteen" class="collapse" aria-labelledby="headingSixteen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Nama mata pelajaran Muatan Lokal harus ditulis dengan format <strong>Muatan Lokal [Nama Pelajaran]</strong>. Sebagai contoh, jika mata pelajaran yang diinput adalah Bahasa Jawa, maka nama mata pelajaran tersebut diinput/ditulis dengan: <strong>Muatan Lokal Bahasa Jawa</strong>.
                    </div>
                </div>
            </div>

            <!-- KATEGORI RAPOR -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="rapor">
                <div class="card-header bg-white border-0 py-3" id="headingSeven">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeven" aria-expanded="false" aria-controls="collapseSeven">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara Wali Kelas mengisi catatan wali kelas?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseSeven" class="collapse" aria-labelledby="headingSeven" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Guru yang memiliki jabatan sebagai Wali Kelas dapat menavigasi ke menu <strong>Catatan Wali Kelas</strong> di sidebar. Di sana, pilih kelas binaan, lalu ketik catatan penilaian perkembangan siswa pada kolom input yang tersedia di samping nama masing-masing siswa, kemudian tekan tombol <strong>Simpan Catatan</strong>.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="rapor">
                <div class="card-header bg-white border-0 py-3" id="headingEight">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEight" aria-expanded="false" aria-controls="collapseEight">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Di mana siswa atau orang tua dapat mencetak Nilai Rapor?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseEight" class="collapse" aria-labelledby="headingEight" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Siswa atau orang tua dapat masuk ke menu <strong>Nilai Rapor</strong> di sidebar. Tentukan filter semester dan tahun ajaran yang diinginkan, kemudian tekan tombol <strong>Cetak Nilai Rapor</strong> untuk membuka jendela cetak halaman atau mengunduhnya sebagai dokumen PDF.
                    </div>
                </div>
            </div>

            <!-- KATEGORI KEUANGAN & SISTEM -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="keuangan">
                <div class="card-header bg-white border-0 py-3" id="headingNine">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseNine" aria-expanded="false" aria-controls="collapseNine">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara guru menginput nota belanja sekolah?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseNine" class="collapse" aria-labelledby="headingNine" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Guru dapat mengunggah bukti pengeluaran dengan masuk ke menu <strong>Input Nota Belanja</strong> di sidebar. Isi form detail nominal pengeluaran, peruntukan pengeluaran, serta lampirkan foto fisik nota belanja sebelum menekan tombol simpan agar diverifikasi oleh Bendahara.
                    </div>
                </div>
            </div>

            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="keuangan">
                <div class="card-header bg-white border-0 py-3" id="headingTen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTen" aria-expanded="false" aria-controls="collapseTen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara melakukan pencadangan, pemulihan (impor), dan pembersihan data aplikasi?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseTen" class="collapse" aria-labelledby="headingTen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Menu ini hanya dapat diakses oleh pengguna dengan peran <strong>Admin</strong> melalui menu <strong>Cadangan</strong> di sidebar. Di halaman tersebut, tersedia 3 fitur utama:
                        <ul class="mt-2 mb-0" style="font-size: 14px;">
                            <li><strong>Ekspor / Cadangan Data:</strong> Mengunduh seluruh database sekolah (kecuali FAQ) dalam bentuk file cadangan untuk arsip keamanan.</li>
                            <li><strong>Impor Data:</strong> Mengunggah kembali berkas cadangan yang sebelumnya diunduh untuk memulihkan database ke kondisi cadangan tersebut.</li>
                            <li><strong>Bersihkan Semua Data (Danger Zone):</strong> Mengosongkan data transaksi sekolah (data guru, siswa, kelas, absensi, nilai, dll) untuk memulai tahun ajaran baru secara bersih, dengan tetap mempertahankan profil sekolah, tahun pelajaran, dan akun Administrator utama.</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- KURIKULUM & FASE -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="umum">
                <div class="card-header bg-white border-0 py-3" id="headingEleven">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEleven" aria-expanded="false" aria-controls="collapseEleven">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Di mana Admin/Kepsek mengonfigurasi Kurikulum dan Fase Sekolah?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseEleven" class="collapse" aria-labelledby="headingEleven" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Admin atau Kepala Sekolah dapat mengaturnya melalui menu <strong>Profil Sekolah</strong> (Pengaturan Instansi). Terdapat kolom input <strong>Kurikulum yang Digunakan</strong> (misalnya Kurikulum Merdeka) dan <strong>Fase</strong> (misalnya Fase D) yang nantinya akan otomatis tampil di dashboard utama dan bagian cetak rapor siswa.
                    </div>
                </div>
            </div>

            <!-- REKAP NILAI KELAS & EXPORT EXCEL -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="rapor">
                <div class="card-header bg-white border-0 py-3" id="headingTwelve">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTwelve" aria-expanded="false" aria-controls="collapseTwelve">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara melihat dan mengekspor rekap nilai satu kelas?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseTwelve" class="collapse" aria-labelledby="headingTwelve" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Melalui menu <strong>Penilaian (Rapor)</strong>, Anda harus terlebih dahulu memilih kelas pada dropdown <strong>Filter Kelas</strong>. Setelah difilter, tombol <strong>Rekap Nilai Kelas</strong> akan aktif di bawah filter. Klik tombol tersebut untuk melihat matriks nilai seluruh siswa, dan Anda dapat menekan tombol <strong>Export Excel</strong> untuk mengunduhnya langsung dalam format CSV/Excel.
                    </div>
                </div>
            </div>

            <!-- TANGGAL BIODATA SISWA -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="rapor">
                <div class="card-header bg-white border-0 py-3" id="headingThirteen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseThirteen" aria-expanded="false" aria-controls="collapseThirteen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Mengapa tanggal cetak pada identitas/biodata siswa berbeda-beda?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseThirteen" class="collapse" aria-labelledby="headingThirteen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Tanggal yang tertera di atas tanda tangan Kepala Sekolah pada lembar cetak <strong>Identitas/Biodata Siswa</strong> disesuaikan secara otomatis dengan <strong>tanggal diterima</strong> siswa tersebut di sekolah, bukan tanggal hari ini saat Anda melakukan pencetakan.
                    </div>
                </div>
            </div>

            <!-- TAMPILAN MAPEL TANPA NILAI -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="rapor">
                <div class="card-header bg-white border-0 py-3" id="headingFourteen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFourteen" aria-expanded="false" aria-controls="collapseFourteen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Apakah mata pelajaran yang belum diinput nilainya oleh guru tetap muncul di rapor?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseFourteen" class="collapse" aria-labelledby="headingFourteen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Ya. Sistem menggunakan logika <em>Left Join</em> sehingga semua mata pelajaran yang terdaftar pada kelas siswa akan tetap muncul di rapor cetak meskipun nilainya belum diinput oleh guru ampu (ditampilkan dengan nilai `-`), guna menjaga kerapian dokumen laporan hasil belajar.
                    </div>
                </div>
            </div>

            <!-- HILANGKAN HEADER & FOOTER BROWSER SAAT PRINT -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="rapor">
                <div class="card-header bg-white border-0 py-3" id="headingFifteen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseFifteen" aria-expanded="false" aria-controls="collapseFifteen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara menghilangkan header dan footer bawaan browser (seperti URL/tanggal) saat mencetak?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseFifteen" class="collapse" aria-labelledby="headingFifteen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Halaman cetak rapor dan biodata telah dikonfigurasi dengan aturan cetak zero-margin secara otomatis. Pada jendela cetak browser (Chrome/Edge), pastikan opsi margin diset default/zero, sehingga default header (tanggal/judul) dan footer (URL) akan otomatis disembunyikan oleh sistem untuk hasil cetak yang bersih.
                    </div>
                </div>
            </div>

            <!-- PEMBAGIAN MENU AKADEMIK & WALI KELAS -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="umum">
                <div class="card-header bg-white border-0 py-3" id="headingSixteen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSixteen" aria-expanded="false" aria-controls="collapseSixteen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana pembagian menu navigasi (sidebar) baru bagi guru antara menu Akademik dan Wali Kelas?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseSixteen" class="collapse" aria-labelledby="headingSixteen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Menu navigasi guru kini disesuaikan secara dinamis:
                        <ul>
                            <li><strong>Akademik</strong>: Berisi tugas & materi pembelajaran, RPP/Modul Ajar, Absensi berbasis Mata Pelajaran (Mapel), serta penilaian rapor siswa.</li>
                            <li><strong>Wali Kelas</strong>: Dropdown khusus yang hanya muncul untuk Wali Kelas (atau staf admin/akademik). Berisi Absensi Harian kelas binaan, Rekap Absensi harian, dan Catatan Wali Kelas (termasuk nilai kehadiran kumulatif dan catatan proyek kokurikuler P5).</li>
                        </ul>
                    </div>
                </div>
            </div>

            <!-- REKAP PRESENSI MAPEL -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="akademik">
                <div class="card-header bg-white border-0 py-3" id="headingSeventeen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseSeventeen" aria-expanded="false" aria-controls="collapseSeventeen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Bagaimana cara melihat rekapitulasi presensi siswa per mata pelajaran?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseSeventeen" class="collapse" aria-labelledby="headingSeventeen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Anda dapat masuk to menu <strong>Akademik</strong> &gt; <strong>Absensi Mapel</strong>, kemudian klik tombol <strong>Rekap Absensi</strong> yang ada di bawah tombol input pada kartu mata pelajaran kelas Anda. Di halaman tersebut, Anda dapat melihat jumlah Hadir, Sakit, Izin, Alpa, total pertemuan, dan persentase kehadiran serta mengekspornya langsung ke format Excel/CSV.
                    </div>
                </div>
            </div>

            <!-- PEMBATASAN FILTER ABSENSI WALI KELAS -->
            <div class="card card-custom faq-item border-0 mb-3 shadow-sm rounded-3" data-category="akademik">
                <div class="card-header bg-white border-0 py-3" id="headingEighteen">
                    <h5 class="mb-0">
                        <button class="btn btn-link btn-block text-start text-dark fw-bold w-100 p-0 d-flex justify-content-between align-items-center text-decoration-none collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#collapseEighteen" aria-expanded="false" aria-controls="collapseEighteen">
                            <span class="faq-question"><i class="fas fa-question-circle text-primary me-2"></i> Mengapa guru hanya dapat melihat dan menginput absensi harian untuk satu kelas saja?</span>
                            <i class="fas fa-chevron-down text-muted transition-icon"></i>
                        </button>
                    </h5>
                </div>
                <div id="collapseEighteen" class="collapse" aria-labelledby="headingEighteen" data-bs-parent="#accordionFaq">
                    <div class="card-body pt-0 pb-4 px-4 text-muted faq-answer">
                        Absensi harian (pada menu <strong>Wali Kelas</strong> &gt; <strong>Absensi Harian</strong>) dirancang khusus untuk merekam kehadiran harian sekolah per kelas. Untuk menjaga kerahasiaan data dan mencegah kesalahan input antar-kelas, filter dan akses penginputan otomatis dikunci hanya untuk kelas yang diampu guru tersebut sebagai Wali Kelas. Pihak Staf Akademik (Admin/Kepsek/Kurikulum/Waka/Tendik) tetap dapat melihat dan menyaring seluruh kelas.
                    </div>
                </div>
            </div>

            <!-- NO RESULTS ALERT -->
            <div id="noResults" class="alert alert-warning text-center py-4 border-0 shadow-sm rounded-3" style="display: none;">
                <i class="fas fa-search-minus fa-2x mb-2 text-warning d-block"></i>
                Tidak ditemukan pertanyaan atau jawaban yang cocok dengan kata kunci Anda.
            </div>

        </div>
    </div>
</div>

<style>
/* Accordion Custom Styles */
.accordion-custom .card-custom {
    transition: all 0.3s ease;
    border: 1px solid rgba(0,0,0,0.03) !important;
}
.accordion-custom .card-custom:hover {
    transform: translateY(-2px);
    box-shadow: 0 .5rem 1.5rem rgba(0,0,0,0.08) !important;
}
.accordion-custom .btn-link {
    color: #495057;
}
.accordion-custom .btn-link:hover {
    color: var(--bs-primary);
}
.accordion-custom .transition-icon {
    transition: transform 0.3s ease;
}
.accordion-custom .btn-link:not(.collapsed) .transition-icon {
    transform: rotate(180deg);
    color: var(--bs-primary) !important;
}
.filter-btn {
    transition: all 0.2s ease;
}
.filter-btn.active {
    background-color: var(--bs-primary);
    color: #fff;
    border-color: var(--bs-primary);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const searchInput = document.getElementById('searchFaq');
    const filterBtns = document.querySelectorAll('.filter-btn');
    const faqItems = document.querySelectorAll('.faq-item');
    const noResults = document.getElementById('noResults');

    let activeCategory = 'all';

    function filterFaqs() {
        const query = searchInput.value.toLowerCase().trim();
        let visibleCount = 0;

        faqItems.forEach(item => {
            const category = item.getAttribute('data-category');
            const question = item.querySelector('.faq-question').textContent.toLowerCase();
            const answer = item.querySelector('.faq-answer').textContent.toLowerCase();

            const matchesCategory = activeCategory === 'all' || category === activeCategory;
            const matchesQuery = question.includes(query) || answer.includes(query);

            if (matchesCategory && matchesQuery) {
                item.style.display = 'block';
                visibleCount++;
            } else {
                // Tutup collapse jika disembunyikan agar rapi
                const collapseEl = item.querySelector('.collapse');
                if (collapseEl && collapseEl.classList.contains('show')) {
                    const bsCollapse = bootstrap.Collapse.getInstance(collapseEl);
                    if (bsCollapse) bsCollapse.hide();
                }
                item.style.display = 'none';
            }
        });

        if (visibleCount === 0) {
            noResults.style.display = 'block';
        } else {
            noResults.style.display = 'none';
        }
    }

    searchInput.addEventListener('input', filterFaqs);

    filterBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            filterBtns.forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeCategory = btn.getAttribute('data-category');
            filterFaqs();
        });
    });
});
</script>

<?php include 'layouts/footer.php'; ?>
