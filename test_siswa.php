<?php
require_once 'koneksi.php';

try {
    $sql = "INSERT INTO siswa (
            user_id, nama, nisn, kelas_id, nik, jenis_kelamin, tempat_lahir, tanggal_lahir, asal_sekolah, agama, 
            jml_saudara_kandung, jml_saudara_tiri, alamat, no_hp, email,
            nama_ibu, tmp_tgl_lahir_ibu, ket_ibu, pekerjaan_ibu, pendidikan_ibu, penghasilan_ibu, alamat_ibu, no_hp_ibu, email_ibu,
            nama_ayah, tmp_tgl_lahir_ayah, ket_ayah, pekerjaan_ayah, pendidikan_ayah, penghasilan_ayah, alamat_ayah, no_hp_ayah, email_ayah,
            nama_wali, tmp_tgl_lahir_wali, pekerjaan_wali, pendidikan_wali, penghasilan_wali, alamat_wali, no_hp_wali, email_wali,
            tinggi_badan, berat_badan, lingkar_kepala, doc_ijazah, doc_skl, doc_bantuan, photo
        ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
    $stmt = $koneksi->prepare($sql);
    
    // 48 variables
    $user_id = NULL; $nama="Test"; $nisn="9999999999"; $kelas_id=NULL; $nik="111"; $jenis_kelamin="Laki-laki"; 
    $tempat_lahir="A"; $tanggal_lahir=NULL; $asal_sekolah="A"; $agama="Islam"; 
    $jml_saudara_kandung=0; $jml_saudara_tiri=0; $alamat="A"; $no_hp="A"; $email="A";
    $nama_ibu="A"; $tmp_tgl_lahir_ibu="A"; $ket_ibu="Masih Hidup"; $pekerjaan_ibu="A"; $pendidikan_ibu="A"; $penghasilan_ibu="A"; $alamat_ibu="A"; $no_hp_ibu="A"; $email_ibu="A";
    $nama_ayah="A"; $tmp_tgl_lahir_ayah="A"; $ket_ayah="Masih Hidup"; $pekerjaan_ayah="A"; $pendidikan_ayah="A"; $penghasilan_ayah="A"; $alamat_ayah="A"; $no_hp_ayah="A"; $email_ayah="A";
    $nama_wali="A"; $tmp_tgl_lahir_wali="A"; $pekerjaan_wali="A"; $pendidikan_wali="A"; $penghasilan_wali="A"; $alamat_wali="A"; $no_hp_wali="A"; $email_wali="A";
    $tinggi_badan=0.0; $berat_badan=0.0; $lingkar_kepala=0.0; $doc_ijazah="A"; $doc_skl="A"; $doc_bantuan="A"; $photo="A";

    $stmt->bind_param("ississssssiissssssssssssssssssssssssssdddssss", 
            $user_id, $nama, $nisn, $kelas_id, $nik, $jenis_kelamin, $tempat_lahir, $tanggal_lahir, $asal_sekolah, $agama, 
            $jml_saudara_kandung, $jml_saudara_tiri, $alamat, $no_hp, $email,
            $nama_ibu, $tmp_tgl_lahir_ibu, $ket_ibu, $pekerjaan_ibu, $pendidikan_ibu, $penghasilan_ibu, $alamat_ibu, $no_hp_ibu, $email_ibu,
            $nama_ayah, $tmp_tgl_lahir_ayah, $ket_ayah, $pekerjaan_ayah, $pendidikan_ayah, $penghasilan_ayah, $alamat_ayah, $no_hp_ayah, $email_ayah,
            $nama_wali, $tmp_tgl_lahir_wali, $pekerjaan_wali, $pendidikan_wali, $penghasilan_wali, $alamat_wali, $no_hp_wali, $email_wali,
            $tinggi_badan, $berat_badan, $lingkar_kepala, $doc_ijazah, $doc_skl, $doc_bantuan, $photo
    );
    $stmt->execute();
    echo "SUCCESS";
} catch (Exception $e) {
    echo "ERROR: " . $e->getMessage();
}
