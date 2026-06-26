<?php
$conn = new mysqli('localhost', 'root', '', 'e_data_school');
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$username = 'admin';
$password = password_hash('admin', PASSWORD_DEFAULT); // Password awal adalah 'admin'
$role = 'admin';
$nama = 'Administrator';

// Check if admin exists
$check = $conn->query("SELECT id FROM users WHERE username='admin'");
if ($check->num_rows == 0) {
    $stmt = $conn->prepare("INSERT INTO users (username, password, role, nama_lengkap) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $username, $password, $role, $nama);
    if ($stmt->execute()) {
        echo "Admin awal berhasil ditambahkan. Username: admin, Password: admin";
    } else {
        echo "Gagal menambahkan admin: " . $stmt->error;
    }
} else {
    // Update password
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = 'admin'");
    $stmt->bind_param("s", $password);
    $stmt->execute();
    echo "Admin sudah ada. Password di-reset menjadi: admin";
}
$conn->close();
?>
