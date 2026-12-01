<?php
header('Content-Type: application/json');
require_once '../config/koneksi.php';

if (!isLoggedIn() || isAdmin()) {
    http_response_code(401);
    echo json_encode(['status' => 'error', 'message' => 'Silakan masuk sebagai user terlebih dahulu.']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
$title_id = isset($input['title_id']) ? (int)$input['title_id'] : 0;
$action   = isset($input['action']) ? $input['action'] : 'toggle';

if ($title_id <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'ID tidak valid']);
    exit;
}

$uid = isLoggedIn() ? (int)$_SESSION['user_id'] : null;

if ($action === 'update_status') {
    $status_tonton = ($input['status_tonton'] === 'selesai') ? 'selesai' : 'ingin_ditonton';
    if ($uid !== null) {
        $stmt = mysqli_prepare($conn, "UPDATE wishlists SET status_tonton = ? WHERE user_id = ? AND title_id = ?");
        mysqli_stmt_bind_param($stmt, "sii", $status_tonton, $uid, $title_id);
    } else {
        $stmt = mysqli_prepare($conn, "UPDATE wishlists SET status_tonton = ? WHERE session_token = ? AND user_id IS NULL AND title_id = ?");
        mysqli_stmt_bind_param($stmt, "ssi", $status_tonton, $session_token, $title_id);
    }
    mysqli_stmt_execute($stmt);
    echo json_encode(['status' => 'updated']);
    exit;
}

// Cek apakah sudah ada di wishlist
if ($uid !== null) {
    $cek = mysqli_prepare($conn, "SELECT id FROM wishlists WHERE user_id = ? AND title_id = ?");
    mysqli_stmt_bind_param($cek, "ii", $uid, $title_id);
} else {
    $cek = mysqli_prepare($conn, "SELECT id FROM wishlists WHERE session_token = ? AND user_id IS NULL AND title_id = ?");
    mysqli_stmt_bind_param($cek, "si", $session_token, $title_id);
}
mysqli_stmt_execute($cek);
$res = mysqli_stmt_get_result($cek);

if (mysqli_num_rows($res) > 0) {
    if ($uid !== null) {
        $del = mysqli_prepare($conn, "DELETE FROM wishlists WHERE user_id = ? AND title_id = ?");
        mysqli_stmt_bind_param($del, "ii", $uid, $title_id);
    } else {
        $del = mysqli_prepare($conn, "DELETE FROM wishlists WHERE session_token = ? AND user_id IS NULL AND title_id = ?");
        mysqli_stmt_bind_param($del, "si", $session_token, $title_id);
    }
    mysqli_stmt_execute($del);
    $liked = false;
} else {
    if ($uid !== null) {
        $ins = mysqli_prepare($conn, "INSERT INTO wishlists (user_id, title_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($ins, "ii", $uid, $title_id);
    } else {
        $ins = mysqli_prepare($conn, "INSERT INTO wishlists (session_token, title_id) VALUES (?, ?)");
        mysqli_stmt_bind_param($ins, "si", $session_token, $title_id);
    }
    mysqli_stmt_execute($ins);
    $liked = true;
}

$total = count(getLikedIds($conn, $session_token));
echo json_encode([
    'status' => 'success',
    'liked'  => $liked,
    'total'  => $total
]);
?>
