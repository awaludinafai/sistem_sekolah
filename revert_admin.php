<?php
$conn = new mysqli('localhost', 'root', '', 'e_data_school');

$username = 'admin';
$password = password_hash('password', PASSWORD_DEFAULT);
$role = 'admin';
$nama = 'Administrator System';

// Hapus awl / awal
$conn->query("DELETE FROM users WHERE username IN ('awl', 'awal')");

// Cek admin
$check = $conn->query("SELECT id FROM users WHERE username='admin'");
if ($check->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $password, $role, $nama);
    $stmt->execute();
} else {
    $stmt = $conn->prepare("UPDATE users SET password = ?, role = 'admin' WHERE username = 'admin'");
    $stmt->bind_param("s", $password);
    $stmt->execute();
}

// Hapus file
if (file_exists('change_admin.php')) unlink('change_admin.php');
if (file_exists('change_admin_awl.php')) unlink('change_admin_awl.php');

echo "Reverted to admin";
$conn->close();
?>
