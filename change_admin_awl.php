<?php
$conn = new mysqli('localhost', 'root', '', 'e_data_school');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$username = 'awl';
$password = password_hash('awl', PASSWORD_DEFAULT);
$role = 'admin';
$nama = 'Administrator';

// Hapus admin atau awal sebelumnya
$conn->query("DELETE FROM users WHERE username IN ('admin', 'awal')");

// Buat user awl
$check = $conn->query("SELECT id FROM users WHERE username='awl'");
if ($check->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $password, $role, $nama);
    $stmt->execute();
} else {
    $stmt = $conn->prepare("UPDATE users SET password = ?, role = 'admin' WHERE username = 'awl'");
    $stmt->bind_param("s", $password);
    $stmt->execute();
}
echo "User admin diubah menjadi awl";
$conn->close();
?>
