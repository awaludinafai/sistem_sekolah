<?php
$conn = new mysqli('localhost', 'root', '', 'e_data_school');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$username = 'awal';
$password = password_hash('awal', PASSWORD_DEFAULT);
$role = 'admin';
$nama = 'Administrator';

// Hapus user 'admin' lama agar tidak bentrok
$conn->query("DELETE FROM users WHERE username='admin'");

// Cek jika user 'awal' sudah ada
$check = $conn->query("SELECT id FROM users WHERE username='awal'");
if ($check->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $password, $role, $nama);
    $stmt->execute();
} else {
    $stmt = $conn->prepare("UPDATE users SET password = ?, role = 'admin' WHERE username = 'awal'");
    $stmt->bind_param("s", $password);
    $stmt->execute();
}
echo "User login admin berhasil diubah menjadi: Username = awal, Password = awal";
$conn->close();
?>
