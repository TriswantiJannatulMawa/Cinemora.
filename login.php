<?php
require_once 'config/koneksi.php';

if (isLoggedIn()) {
    header("Location: " . (isAdmin() ? "admin/index.php" : "user.php"));
    exit;
}

$error = '';
$success = isset($_GET['registered']) ? 'Pendaftaran berhasil! Silakan masuk dengan akunmu.' : '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = mysqli_prepare($conn, "SELECT id, nama, password, role FROM users WHERE email = ?");
    mysqli_stmt_bind_param($stmt, "s", $email);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $user = mysqli_fetch_assoc($res);

    if ($user && password_verify($password, $user['password'])) {
        $_SESSION['user_id']   = $user['id'];
        $_SESSION['user_nama'] = $user['nama'];
        $_SESSION['user_role'] = $user['role'];

        // Pindahkan wishlist tamu (jika ada) ke akun user yang baru login
        if ($user['role'] === 'user') {
            $uid = (int)$user['id'];
            $guestItems = mysqli_query($conn, "SELECT title_id, status_tonton FROM wishlists WHERE session_token = '$session_token' AND user_id IS NULL");
            while ($g = mysqli_fetch_assoc($guestItems)) {
                $tid = (int)$g['title_id'];
                $st  = $g['status_tonton'];
                $cek = mysqli_query($conn, "SELECT id FROM wishlists WHERE user_id = $uid AND title_id = $tid");
                if (mysqli_num_rows($cek) === 0) {
                    mysqli_query($conn, "INSERT INTO wishlists (user_id, title_id, status_tonton) VALUES ($uid, $tid, '$st')");
                }
            }
            mysqli_query($conn, "DELETE FROM wishlists WHERE session_token = '$session_token' AND user_id IS NULL");
        }

        if ($user['role'] === 'admin') {
            header("Location: admin/index.php");
        } else {
            header("Location: user.php");
        }
        exit;
    } else {
        $error = "Email atau password tidak cocok!";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — Cinemora.</title>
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
    <h2>Masuk ke Akun</h2>
    <p class="sub-caption" style="margin-bottom: 20px;">Masuk sebagai User untuk menyimpan wishlist atau sebagai Admin.</p>

    <?php if ($success): ?>
        <div class="alert-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <?php if ($error): ?>
        <div class="alert-error"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form method="POST" class="auth-form">
        <label>Email</label>
        <input type="email" name="email" placeholder="nama@email.com" required>

        <label>Password</label>
        <input type="password" name="password" placeholder="••••••••" required>

        <button type="submit" class="btn-pill-solid" style="width: 100%; margin-top: 8px;">Masuk Sekarang</button>
    </form>

    <p class="auth-footer">
        Belum punya akun? <a href="register.php">Daftar sekarang</a>
    </p>
</div>

</body>
</html>
