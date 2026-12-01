<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$host = "localhost";
$user = "root";
$pass = "";
$db   = "db_watchatlas";

$conn = mysqli_connect($host, $user, $pass, $db);
if (!$conn) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
mysqli_set_charset($conn, "utf8mb4");

// Token cadangan untuk pengunjung yang belum login
if (!isset($_SESSION['cinemora_token'])) {
    $_SESSION['cinemora_token'] = bin2hex(random_bytes(16));
}
$session_token = $_SESSION['cinemora_token'];

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === 'admin';
}

function getLikedIds($conn, $session_token) {
    $ids = [];
    if (isLoggedIn()) {
        $uid = (int)$_SESSION['user_id'];
        $stmt = mysqli_prepare($conn, "SELECT title_id FROM wishlists WHERE user_id = ?");
        mysqli_stmt_bind_param($stmt, "i", $uid);
    } else {
        $stmt = mysqli_prepare($conn, "SELECT title_id FROM wishlists WHERE session_token = ? AND user_id IS NULL");
        mysqli_stmt_bind_param($stmt, "s", $session_token);
    }
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($res)) {
        $ids[] = (int)$row['title_id'];
    }
    return $ids;
}
?>
