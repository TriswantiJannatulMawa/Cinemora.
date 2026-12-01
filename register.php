<?php
require_once 'config/koneksi.php';

if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? "admin/index.php" : "user.php"));
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = trim($_POST['nama']);
    $email = trim($_POST['email']);
    $raw_pass = $_POST['password'];

    if (strlen($raw_pass) < 6) {
        $error = "Password minimal 6 karakter!";
    } else {
        $cek = mysqli_prepare($conn, "SELECT id FROM users WHERE email = ?");
        mysqli_stmt_bind_param($cek, "s", $email);
        mysqli_stmt_execute($cek);
        if (mysqli_num_rows(mysqli_stmt_get_result($cek)) > 0) {
            $error = "Email ini sudah terdaftar. Silakan masuk.";
        } else {
            $pass = password_hash($raw_pass, PASSWORD_DEFAULT);
            $ins = mysqli_prepare($conn, "INSERT INTO users (nama, email, password, role) VALUES (?, ?, ?, 'user')");
            mysqli_stmt_bind_param($ins, "sss", $nama, $email, $pass);
            mysqli_stmt_execute($ins);
            header("Location: login.php?registered=1");
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun Baru — Cinemora.</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=18">
</head>
<body class="auth-body">

<div class="auth-card">
    <a href="index.php" class="auth-close-btn" title="Kembali ke Halaman Utama" aria-label="Kembali ke Halaman Utama">
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="16" height="16" aria-hidden="true">
            <path d="M18 6 6 18"/><path d="m6 6 12 12"/>
        </svg>
    </a>
    <a href="index.php" class="brand" style="justify-content: center; margin-bottom: 16px;">
        <span class="brand-icon">C</span> Cinemora.
    </a>
    <h2>Buat Akun User</h2>
    <p class="sub-caption" style="margin-bottom: 20px;">Daftar sekarang agar koleksi film & drakor favoritmu tersimpan aman.</p>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="auth-form">
        <label>Nama Lengkap</label>
        <input type="text" name="nama" placeholder="Masukkan nama lengkap" required>

        <label>Email</label>
        <input type="email" name="email" placeholder="nama@email.com" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="Minimal 6 karakter" required>

        <button type="submit" class="btn-pill-solid" style="width: 100%; margin-top: 8px;">Daftar Akun</button>
    </form>

    <p class="auth-footer">
        Sudah punya akun? <a href="login.php">Masuk di sini</a>
    </p>
</div>

</body>
</html>
