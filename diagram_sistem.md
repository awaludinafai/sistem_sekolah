# Use Case & Class Diagram - E-Data School

Dokumen ini memuat diagram Use Case dan Class Diagram untuk sistem informasi manajemen sekolah **E-Data School**.

---

## 1. Use Case Diagram

Diagram Use Case menggambarkan interaksi antara aktor (Admin, Kepala Sekolah, Kurikulum, Guru, Siswa, Orang Tua) dan fitur-fitur di dalam aplikasi.

```mermaid
flowchart TD
    %% Actors
    Admin([Actor: Admin])
    Kepsek([Actor: Kepala Sekolah])
    Kurikulum([Actor: Kurikulum])
    Guru([Actor: Guru])
    Siswa([Actor: Siswa])
    OrangTua([Actor: Orang Tua])

    %% Use Cases
    UC_Login(Login ke Sistem)
    UC_ProfilInstansi(Kelola Profil Instansi)
    UC_MasterUser(Kelola Akun Pengguna)
    UC_MasterAkademik(Kelola Jurusan, Kelas, Mapel)
    UC_Jadwal(Kelola Jadwal Pelajaran)
    UC_MateriTugas(Kelola Materi & Tugas)
    UC_KirimTugas(Unduh Materi & Kirim Tugas)
    UC_Absensi(Input Absensi Harian & Ekskul)
    UC_Nilai(Input Nilai & Cetak Rapor)
    UC_LihatRapor(Lihat Nilai Rapor)
    UC_Sarpras(Kelola Inventaris Sarpras)
    UC_Keuangan(Kelola Keuangan / Nota)
    UC_CetakBiodata(Cetak Biodata Siswa/Guru)

    %% Admin Connections
    Admin --> UC_Login
    Admin --> UC_ProfilInstansi
    Admin --> UC_MasterUser
    Admin --> UC_MasterAkademik
    Admin --> UC_Jadwal
    Admin --> UC_Sarpras
    Admin --> UC_Keuangan
    Admin --> UC_CetakBiodata

    %% Kurikulum Connections
    Kurikulum --> UC_Login
    Kurikulum --> UC_MasterAkademik
    Kurikulum --> UC_Jadwal
    Kurikulum --> UC_Nilai

    %% Kepsek Connections
    Kepsek --> UC_Login
    Kepsek --> UC_CetakBiodata
    Kepsek --> UC_LihatRapor
    Kepsek --> UC_Keuangan
    Kepsek --> UC_Sarpras

    %% Guru Connections
    Guru --> UC_Login
    Guru --> UC_MateriTugas
    Guru --> UC_Absensi
    Guru --> UC_Nilai
    Guru --> UC_Keuangan

    %% Siswa Connections
    Siswa --> UC_Login
    Siswa --> UC_KirimTugas
    Siswa --> UC_LihatRapor
    Siswa --> UC_CetakBiodata

    %% OrangTua Connections
    OrangTua --> UC_Login
    OrangTua --> UC_LihatRapor
```

---

## 2. Class Diagram

Class Diagram menggambarkan struktur kelas data, properti (kolom), dan metode fungsional, serta relasi asosiasi antar objek di dalam aplikasi.

```mermaid
classDiagram
    class User {
        +int id
        +string username
        +string password
        +string role
        +string nama_lengkap
        +login()
        +logout()
    }

    class Instansi {
        +int id
        +string nama_instansi
        +string npsn
        +string nis_nss_nds
        +string status_sekolah
        +string alamat
        +string provinsi
        +string kabupaten
        +string kecamatan
        +string desa
        +string kode_pos
        +string kepala_sekolah
        +string nip_kepala_sekolah
        +string naungan
        +updateProfil()
    }

    class Siswa {
        +int id
        +int user_id
        +string nama
        +string nisn
        +string nis
        +int kelas_id
        +string tempat_lahir
        +date tanggal_lahir
        +string jenis_kelamin
        +string no_hp
        +string status_lulus
        +registerSelf()
        +getCetakBiodata()
    }

    class Guru {
        +int id
        +int user_id
        +string nama
        +string nip
        +string nuptk
        +string jabatan
        +string jenis_gtk
        +inputNilai()
        +inputAbsen()
    }

    class Kelas {
        +int id
        +string nama_kelas
        +int tingkat
        +int jurusan_id
        +int wali_kelas_id
    }

    class Jurusan {
        +int id
        +string nama_jurusan
        +string keterangan
    }

    class Mapel {
        +int id
        +string kode_mapel
        +string nama_mapel
        +int guru_id
        +int persen_tugas
        +int persen_uh
        +int persen_uts
        +int persen_uas
    }

    class Jadwal {
        +int id
        +string hari
        +string tahun_ajaran
        +int semester
        +time jam_mulai
        +time jam_selesai
        +int mapel_id
        +int kelas_id
        +int guru_id
    }

    class Nilai {
        +int id
        +int siswa_id
        +int mapel_id
        +int kelas_id
        +int semester
        +string tahun_ajaran
        +float tugas_1
        +float tugas_2
        +double uh_1
        +float uts
        +float uas
        +float nilai_akhir
        +string status_tuntas
        +hitungNilaiAkhir()
    }

    class Absensi {
        +int id
        +date tanggal
        +int siswa_id
        +string status
        +string keterangan
    }

    class Ekskul {
        +int id
        +string nama_ekskul
        +int pembina_id
        +string format_penilaian
    }

    class Keuangan {
        +int id
        +string nama_barang
        +int jumlah_barang
        +decimal nominal
        +int user_id
        +date tanggal
        +string nota
    }

    User <|-- Siswa : Role Siswa
    User <|-- Guru : Role Guru/Staff
    Siswa "*" --> "1" Kelas : Belajar di
    Kelas "*" --> "1" Jurusan : Terdiri dari
    Kelas "1" --> "1" Guru : Wali Kelas
    Guru "1" --> "*" Mapel : Mengampu
    Jadwal "*" --> "1" Mapel : Berisi
    Jadwal "*" --> "1" Kelas : Diadakan di
    Jadwal "*" --> "1" Guru : Diajar oleh
    Siswa "1" --> "*" Nilai : Memiliki
    Mapel "1" --> "*" Nilai : Dinilai di
    Siswa "1" --> "*" Absensi : Melakukan
    Ekskul "*" --> "1" Guru : Dibina oleh
    Keuangan "*" --> "1" User : Diinput oleh
```
