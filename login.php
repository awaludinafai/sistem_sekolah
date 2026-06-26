<?php
require_once 'koneksi.php';

if (isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

$error = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $username = bersihkan_input($_POST['username']);
    $password = $_POST['password'];

    $stmt = $koneksi->prepare("SELECT id, username, password, role, nama_lengkap FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['nama_lengkap'] = $user['nama_lengkap'];
            
            header("Location: index.php");
            exit;
        } else {
            $error = "Password salah!";
        }
    } else {
        $error = "Username tidak ditemukan!";
    }
    $stmt->close();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - SMS (School Management System)</title>
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        html, body {
            height: 100%;
            margin: 0;
        }
        body {
            background: linear-gradient(180deg, #cfe2ff 0%, #e7f1ff 100%);
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            font-family: 'Inter', sans-serif;
        }
        main {
            flex: 1;
            display: flex;
            flex-direction: column;
            padding-bottom: 80px;
        }
        .page-header {
            background: #0d6efd;
            color: white;
            padding: 18px 0;
            box-shadow: 0 8px 24px rgba(13, 110, 253, 0.18);
        }
        .page-header .navbar-brand {
            font-weight: 700;
            letter-spacing: 1px;
            font-size: 1.6rem;
        }
        .login-card {
            border: none;
            border-radius: 18px;
            box-shadow: 0 22px 45px rgba(13, 110, 253, 0.14);
        }
        .login-logo {
            width: 100px;
            max-width: 100px;
            margin: 0 auto 18px;
            display: block;
        }
        .login-card .card-header {
            background: linear-gradient(135deg, #0d6efd 0%, #3b8cff 100%);
            border-radius: 18px 18px 0 0;
            color: white;
            text-align: center;
            padding: 30px 24px;
        }
        .login-card .card-header h1 {
            font-size: 2rem;
        }
        .login-card .card-body {
            padding: 30px 28px;
        }
        .form-control:focus {
            border-color: #0d6efd;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.25);
        }
        .btn-primary {
            background-color: #0d6efd;
            border-color: #0d6efd;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 12px 16px;
        }
        .btn-primary:hover {
            background-color: #0b5ed7;
            border-color: #0b5ed7;
        }
        .footer-bar {
            position: fixed;
            bottom: 0;
            left: 0;
            right: 0;
            background: white;
            padding: 14px 0;
            text-align: center;
            color: #495057;
            font-size: 0.95rem;
            border-top: 1px solid #dee2e6;
            z-index: 1000;
        }
        .footer-bar a {
            color: #0d6efd;
            text-decoration: none;
        }
        .footer-bar a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <header class="page-header">
        <div class="container d-flex justify-content-start align-items-center gap-3">
            <img src="assets/img/logo%201.png" alt="Logo" style="height: 40px; width: auto;" />
            <a class="navbar-brand text-white mb-0" href="#">SMS (School Management System)</a>
        </div>
    </header>

    <main class="container py-5">
        <div class="row justify-content-center">
            <div class="col-12 col-sm-10 col-md-8 col-lg-5">
                <div class="card login-card overflow-hidden">
                    <div class="card-header">
                        <img src="assets/img/logo%20%202.png" alt="Logo SMS (School Management System)" class="login-logo">
                        <h1 class="h4 mb-2 fw-semibold">Masuk ke<br>SMS (School Management System)</h1>
                        <p class="mb-0 text-white-75">Gunakan username dan password Anda untuk masuk.</p>
                    </div>
                    <div class="card-body">
                        <?php if($error): ?>
                            <div class="alert alert-danger py-2 mb-3"><?= $error ?></div>
                        <?php endif; ?>
                        <form method="POST" action="">
                            <div class="mb-3">
                                <label for="username" class="form-label">Username</label>
                                <input type="text" class="form-control" id="username" name="username" required placeholder="Masukkan username">
                            </div>
                            <div class="mb-4">
                                <label for="password" class="form-label">Password</label>
                                <input type="password" class="form-control" id="password" name="password" required placeholder="Masukkan password">
                            </div>
                            <button type="submit" class="btn btn-primary w-100">MASUK</button>
                        </form>
                        <div class="mt-4 text-center small text-muted">
                            <a href="register.php" class="text-decoration-none">Guru Baru? Daftar Akun</a>
                            <span class="mx-2">|</span>
                            <a href="register_siswa.php" class="text-decoration-none">Siswa Baru? Daftar Akun</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </main>

    <footer class="footer-bar">
        &copy; <?= date('Y'); ?> SMS (School Management System). <br> Powered by <a href="https://www.instagram.com/afweb.id" target="_blank">afweb.id</a>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
