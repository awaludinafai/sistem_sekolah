# Entity Relationship Diagram (ERD)

Berikut adalah diagram ERD untuk sistem informasi manajemen sekolah **E-Data School**.

```mermaid
erDiagram
    absensi {
        int id PK
        date tanggal FK
        int siswa_id FK
        enum status 
        varchar keterangan 
    }

    ekskul {
        int id PK
        varchar nama_ekskul 
        int pembina_id FK
        varchar format_penilaian 
    }

    ekskul_absensi {
        int id PK
        int ekskul_id FK
        int siswa_id FK
        date tanggal 
        enum status 
        varchar keterangan 
    }

    ekskul_nilai {
        int id PK
        int ekskul_id FK
        int siswa_id FK
        int semester 
        varchar tahun_ajaran 
        varchar nilai 
        text catatan_pembina 
    }

    ekskul_siswa {
        int id PK
        int ekskul_id FK
        int siswa_id FK
        date tanggal_gabung 
    }

    guru {
        int id PK
        int user_id FK
        varchar nama 
        enum jenis_kelamin 
        varchar nik 
        varchar tempat_lahir 
        date tanggal_lahir 
        varchar nama_ibu_kandung 
        varchar agama 
        varchar status_pegawai 
        text alamat 
        varchar email 
        varchar no_hp 
        varchar nip 
        varchar nuptk 
        varchar nrg 
        varchar npwp 
        varchar no_sk_pengangkatan 
        year tahun_masuk 
        varchar pendidikan_terakhir 
        varchar nama_universitas 
        enum jenis_gtk 
        varchar jabatan 
        varchar photo 
        varchar status_perkawinan 
        int jumlah_anak 
        varchar nama_pasangan 
        varchar no_hp_pasangan 
        varchar doc_sk_pertama 
        varchar doc_buku_rekening 
        varchar doc_npwp 
    }

    instansi {
        int id PK
        varchar nama_instansi 
        varchar npsn 
        varchar nis_nss_nds 
        varchar status_sekolah 
        text alamat 
        varchar provinsi 
        varchar kabupaten 
        varchar kecamatan 
        varchar desa 
        varchar kode_pos 
        varchar sk_pendirian 
        date tanggal_sk_pendirian 
        varchar sk_ijin_operasional 
        varchar no_telpon 
        varchar email 
        varchar website 
        varchar logo 
        varchar kop_surat 
        varchar kepala_sekolah 
        varchar nip_kepala_sekolah 
        varchar naungan 
        varchar nama_operator 
        varchar hp_operator 
    }

    jadwal {
        int id PK
        enum hari 
        varchar tahun_ajaran 
        int semester 
        time jam_mulai 
        time jam_selesai 
        int mapel_id FK
        int kelas_id FK
        int guru_id FK
    }

    jurusan {
        int id PK
        varchar nama_jurusan 
        text keterangan 
    }

    kelas {
        int id PK
        varchar nama_kelas 
        int tingkat 
        int jurusan_id FK
        int wali_kelas_id FK
    }

    keuangan {
        int id PK
        varchar nama_barang 
        int jumlah_barang 
        decimal nominal 
        varchar tempat_belanja 
        varchar orang_berkaitan 
        int user_id FK
        date tanggal 
        varchar nota 
    }

    mapel {
        int id PK
        varchar kode_mapel 
        varchar nama_mapel 
        varchar kategori 
        int guru_id FK
        int persen_tugas 
        int persen_uh 
        int persen_uts 
        int persen_uas 
    }

    mapel_kelas {
        int mapel_id PK
        int kelas_id PK
    }

    materi_pembelajaran {
        int id PK
        int guru_id FK
        int mapel_id FK
        int kelas_id FK
        int pertemuan_ke 
        varchar judul 
        text ringkasan 
        varchar file_materi 
        date tanggal 
        timestamp created_at 
    }

    nilai {
        int id PK
        int siswa_id FK
        int mapel_id FK
        int kelas_id FK
        int semester 
        varchar tahun_ajaran 
        float tugas_1 
        float tugas_2 
        float tugas_3 
        float tugas_4 
        float tugas_5 
        double uh_1 
        double uh_2 
        double uh_3 
        double uh_4 
        double uh_5 
        float uts 
        float uas 
        float nilai_akhir 
        enum status_tuntas 
        text catatan_tercapai 
        text catatan_belum_tercapai 
    }

    rpp {
        int id PK
        int guru_id FK
        varchar nama_dokumen 
        int mapel_id FK
        int kelas_id FK
        varchar file_rpp 
        date tanggal_upload 
        text keterangan 
        timestamp created_at 
    }

    sarpras {
        int id PK
        varchar nama_barang 
        varchar kode_barang 
        varchar kategori 
        int jumlah 
        enum kondisi 
        varchar lokasi 
        date tanggal_perolehan 
        int baik 
        int rusak_ringan 
        int rusak_berat 
    }

    siswa {
        int id PK
        int user_id FK
        varchar nama 
        varchar nisn 
        varchar tahun_masuk 
        date tanggal_diterima 
        varchar nis 
        int kelas_id FK
        varchar nik 
        enum jenis_kelamin 
        varchar tempat_lahir 
        date tanggal_lahir 
        varchar asal_sekolah 
        varchar agama 
        int jml_saudara_kandung 
        int jml_saudara_tiri 
        int anak_ke 
        text alamat 
        text alamat_domisili 
        varchar no_hp 
        varchar email 
        varchar nama_ibu 
        varchar tmp_tgl_lahir_ibu 
        enum ket_ibu 
        varchar pekerjaan_ibu 
        varchar pendidikan_ibu 
        varchar penghasilan_ibu 
        text alamat_ibu 
        varchar no_hp_ibu 
        varchar email_ibu 
        varchar nama_ayah 
        varchar tmp_tgl_lahir_ayah 
        enum ket_ayah 
        varchar pekerjaan_ayah 
        varchar pendidikan_ayah 
        varchar penghasilan_ayah 
        text alamat_ayah 
        varchar no_hp_ayah 
        varchar email_ayah 
        varchar nama_wali 
        varchar tmp_tgl_lahir_wali 
        varchar pekerjaan_wali 
        varchar pendidikan_wali 
        varchar penghasilan_wali 
        text alamat_wali 
        varchar no_hp_wali 
        varchar email_wali 
        float tinggi_badan 
        float berat_badan 
        float lingkar_kepala 
        varchar doc_ijazah 
        varchar doc_skl 
        varchar doc_transkrip 
        varchar doc_biodata 
        text doc_bantuan 
        varchar photo 
        enum status_lulus 
        varchar tahun_lulus 
        varchar doc_kk 
        varchar doc_akte 
        varchar doc_ktp_ayah 
        varchar doc_ktp_ibu 
        varchar no_kartu_bantuan 
        enum is_beasiswa 
        varchar jenis_beasiswa 
    }

    tahun_pelajaran {
        int id PK
        varchar tahun_ajaran 
        int semester 
        enum status 
    }

    tugas_submit {
        int id PK
        int materi_id FK
        int siswa_id FK
        varchar file_tugas 
        text catatan_siswa 
        int nilai 
        text catatan_guru 
        timestamp tanggal_submit 
        timestamp tanggal_dinilai 
    }

    users {
        int id PK
        varchar username 
        varchar password 
        enum role 
        varchar nama_lengkap 
        timestamp created_at 
    }

    siswa ||--o{ absensi : "has"
    guru ||--o{ ekskul : "has"
    ekskul ||--o{ ekskul_absensi : "has"
    siswa ||--o{ ekskul_absensi : "has"
    ekskul ||--o{ ekskul_nilai : "has"
    siswa ||--o{ ekskul_nilai : "has"
    ekskul ||--o{ ekskul_siswa : "has"
    siswa ||--o{ ekskul_siswa : "has"
    mapel ||--o{ jadwal : "has"
    kelas ||--o{ jadwal : "has"
    guru ||--o{ jadwal : "has"
    jurusan ||--o{ kelas : "has"
    guru ||--o{ kelas : "has"
    guru ||--o{ mapel : "has"
    mapel ||--o{ mapel_kelas : "has"
    kelas ||--o{ mapel_kelas : "has"
    guru ||--o{ materi_pembelajaran : "has"
    mapel ||--o{ materi_pembelajaran : "has"
    kelas ||--o{ materi_pembelajaran : "has"
    siswa ||--o{ nilai : "has"
    mapel ||--o{ nilai : "has"
    kelas ||--o{ nilai : "has"
    guru ||--o{ rpp : "has"
    mapel ||--o{ rpp : "has"
    kelas ||--o{ rpp : "has"
    kelas ||--o{ siswa : "has"
    materi_pembelajaran ||--o{ tugas_submit : "has"
    siswa ||--o{ tugas_submit : "has"
```
