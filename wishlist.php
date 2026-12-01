<?php
require_once 'config/koneksi.php';

if (!isLoggedIn()) {
    header("Location: login.php");
    exit;
}
if (isAdmin()) {
    header("Location: admin/index.php");
    exit;
}

$filter_status = isset($_GET['status']) ? $_GET['status'] : 'semua';
$search = isset($_GET['q']) ? trim($_GET['q']) : '';
$uid = (int)$_SESSION['user_id'];

// Hitung ringkasan status wishlist milik user
$count_todo = 0;
$count_done = 0;
$cntStmt = mysqli_prepare($conn, "SELECT status_tonton, COUNT(*) AS c FROM wishlists WHERE user_id = ? GROUP BY status_tonton");
mysqli_stmt_bind_param($cntStmt, "i", $uid);
mysqli_stmt_execute($cntStmt);
$cntRes = mysqli_stmt_get_result($cntStmt);
while ($cr = mysqli_fetch_assoc($cntRes)) {
    if ($cr['status_tonton'] === 'selesai') {
        $count_done = (int)$cr['c'];
    } else {
        $count_todo += (int)$cr['c'];
    }
}
$total_wishlist = $count_todo + $count_done;

// Query daftar wishlist sesuai filter & pencarian
$sql = "SELECT t.*, w.status_tonton, w.created_at AS saved_at 
        FROM wishlists w 
        JOIN titles t ON w.title_id = t.id 
        WHERE w.user_id = ?";
$params = [$uid];
$types = "i";

if (in_array($filter_status, ['ingin_ditonton', 'selesai'])) {
    $sql .= " AND w.status_tonton = ?";
    $params[] = $filter_status;
    $types .= "s";
}

if ($search !== '') {
    $sql .= " AND (t.judul LIKE ? OR t.kategori LIKE ? OR t.genre LIKE ?)";
    $like_q = "%" . $search . "%";
    array_push($params, $like_q, $like_q, $like_q);
    $types .= "sss";
}

$sql .= " ORDER BY w.created_at DESC";
$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $types, ...$params);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
$firstName = explode(' ', trim($_SESSION['user_nama']))[0];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Wishlist Saya — Cinemora.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=17">
</head>
<body class="wishlist-body">

<nav class="navbar">
    <div class="container nav-content">
        <div class="nav-left">
            <a href="user.php" class="brand">
                <span class="brand-icon">C</span> Cinemora.
            </a>
            <div class="nav-menu">
                <a href="user.php">Jelajah</a>
                <a href="user.php#katalog">Katalog</a>
            </div>
        </div>

        <form action="wishlist.php" method="GET" class="nav-search-pill">
            <input type="hidden" name="status" value="<?= htmlspecialchars($filter_status) ?>">
            <svg class="search-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
            </svg>
            <input type="text" name="q" placeholder="Cari judul di wishlist kamu..." value="<?= htmlspecialchars($search) ?>">
        </form>

        <div class="nav-right">
            <a href="wishlist.php" class="btn-pill-soft active">
                <span aria-hidden="true">♥</span> Wishlist <span id="nav-badge" class="pill-count"><?= $total_wishlist ?></span>
            </a>
            <span class="user-chip" title="<?= htmlspecialchars($_SESSION['user_nama']) ?>">
                <span class="user-avatar-dot"><?= htmlspecialchars(mb_strtoupper(mb_substr($firstName, 0, 1))) ?></span>
                <span class="user-name-text"><?= htmlspecialchars($firstName) ?></span>
            </span>
            <a href="logout.php" class="btn-reset">Keluar</a>
        </div>
    </div>
</nav>

<main class="container wishlist-main">
    <!-- Banner Koleksi Pribadi Bertema Maroon -->
    <section class="wishlist-hero-banner">
        <div class="wishlist-hero-left">
            <span class="wishlist-eyebrow">♥ Koleksi Pribadi</span>
            <h1>Daftar Tontonan Tersimpan</h1>
            <p>
                Tersimpan di akun <strong><?= htmlspecialchars($_SESSION['user_nama']) ?></strong>. Tandai status tontonanmu agar tidak lupa.
            </p>
        </div>

        <div class="wishlist-hero-stats" aria-label="Ringkasan Wishlist">
            <div class="w-stat-card">
                <small>Total</small>
                <strong><?= $total_wishlist ?></strong>
            </div>
            <div class="w-stat-card">
                <small>Belum Ditonton</small>
                <strong><?= $count_todo ?></strong>
            </div>
            <div class="w-stat-card">
                <small>Sudah Ditonton</small>
                <strong><?= $count_done ?></strong>
            </div>
        </div>
    </section>

    <!-- Tab Filter Status -->
    <div class="wishlist-filter-bar">
        <div class="wishlist-tabs" role="tablist" aria-label="Filter status tontonan">
            <a href="wishlist.php?status=semua<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
               class="w-tab <?= $filter_status === 'semua' ? 'active' : '' ?>">
                Semua Tersimpan <span><?= $total_wishlist ?></span>
            </a>
            <a href="wishlist.php?status=ingin_ditonton<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
               class="w-tab <?= $filter_status === 'ingin_ditonton' ? 'active' : '' ?>">
                Belum Ditonton <span><?= $count_todo ?></span>
            </a>
            <a href="wishlist.php?status=selesai<?= $search !== '' ? '&q=' . urlencode($search) : '' ?>"
               class="w-tab <?= $filter_status === 'selesai' ? 'active' : '' ?>">
                Sudah Ditonton <span><?= $count_done ?></span>
            </a>
        </div>

        <?php if ($search !== ''): ?>
            <a href="wishlist.php?status=<?= urlencode($filter_status) ?>" class="btn-reset">Reset Pencarian</a>
        <?php endif; ?>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="poster-grid" id="wishlist-grid">
            <?php while ($row = mysqli_fetch_assoc($result)):
                $id = (int)$row['id'];
                $platRes = mysqli_query($conn, "SELECT p.nama_platform, p.badge_color FROM title_platforms tp JOIN platforms p ON tp.platform_id = p.id WHERE tp.title_id = $id");
            ?>
            <article class="poster-card" id="card-<?= $id ?>">
                <div class="poster-wrapper">
                    <span class="cat-badge"><?= htmlspecialchars($row['kategori']) ?></span>
                    <button type="button"
                            class="like-btn liked"
                            onclick="removeFromWishlist(<?= $id ?>)"
                            title="Hapus dari Wishlist">
                        ♥
                    </button>
                    <a href="detail.php?id=<?= $id ?>">
                        <img src="<?= htmlspecialchars($row['poster_url']) ?>" alt="<?= htmlspecialchars($row['judul']) ?>" loading="lazy">
                        <div class="poster-overlay">
                            <span>Lihat Detail</span>
                        </div>
                    </a>
                </div>

                <div class="card-body">
                    <div class="meta-top">
                        <span><?= $row['tahun'] ?></span>
                        <span>★ <?= $row['rating'] ?></span>
                    </div>
                    <h3 class="card-title"><a href="detail.php?id=<?= $id ?>"><?= htmlspecialchars($row['judul']) ?></a></h3>

                    <div class="platform-tags" style="margin-bottom: 10px;">
                        <?php while ($pl = mysqli_fetch_assoc($platRes)): ?>
                            <span class="plat-pill" style="border-color: <?= htmlspecialchars($pl['badge_color']) ?>; color: <?= htmlspecialchars($pl['badge_color']) ?>;">
                                <?= htmlspecialchars($pl['nama_platform']) ?>
                            </span>
                        <?php endwhile; ?>
                    </div>

                    <select class="status-select" onchange="updateWatchStatus(<?= $id ?>, this.value)">
                        <option value="ingin_ditonton" <?= $row['status_tonton'] === 'ingin_ditonton' ? 'selected' : '' ?>>📌 Ingin Ditonton</option>
                        <option value="selesai" <?= $row['status_tonton'] === 'selesai' ? 'selected' : '' ?>>✅ Sudah Ditonton</option>
                    </select>
                </div>
            </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state wishlist-empty-card">
            <div class="wishlist-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" width="32" height="32">
                    <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                    <path d="M12 7v5M9.5 9.5h5"/>
                </svg>
            </div>
            <h3><?= $search !== '' ? 'Judul tidak ditemukan di wishlist' : 'Belum ada tontonan di daftar ini' ?></h3>
            <p>
                <?= $search !== ''
                    ? 'Coba kata kunci lain atau tampilkan semua koleksi tersimpan milikmu.'
                    : 'Klik ikon hati (♥) pada poster film atau drama favoritmu di halaman Jelajah agar tersimpan rapi di sini.' ?>
            </p>
            <div class="wishlist-empty-actions">
                <a href="user.php" class="btn-pill-solid">Jelajahi Katalog</a>
                <a href="user.php?kategori=Drakor#katalog" class="wishlist-quick-cat">Drakor</a>
                <a href="user.php?kategori=Dracin#katalog" class="wishlist-quick-cat">Dracin</a>
                <a href="user.php?kategori=Indo#katalog" class="wishlist-quick-cat">Indo</a>
                <a href="user.php?kategori=Bioskop#katalog" class="wishlist-quick-cat">Bioskop</a>
            </div>
        </div>
    <?php endif; ?>
</main>

<div id="toast" class="toast"></div>
<script src="assets/js/app.js"></script>
</body>
</html>
