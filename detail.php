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

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$stmt = mysqli_prepare($conn, "SELECT * FROM titles WHERE id = ?");
mysqli_stmt_bind_param($stmt, "i", $id);
mysqli_stmt_execute($stmt);
$title = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

if (!$title) {
    header("Location: user.php");
    exit;
}

$liked_ids = getLikedIds($conn, $session_token);
$isLiked = in_array($id, $liked_ids);
$total_wishlist = count($liked_ids);

$platRes = mysqli_query($conn, "SELECT p.nama_platform, p.badge_color, tp.keterangan 
                                FROM title_platforms tp 
                                JOIN platforms p ON tp.platform_id = p.id 
                                WHERE tp.title_id = $id");

$kat = mysqli_real_escape_string($conn, $title['kategori']);
$relatedRes = mysqli_query($conn, "SELECT * FROM titles WHERE kategori = '$kat' AND id != $id ORDER BY rating DESC LIMIT 4");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($title['judul']) ?> — Cinemora.</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=17">
</head>
<body>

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
        <?php $firstName = explode(' ', trim($_SESSION['user_nama']))[0]; ?>
        <div class="nav-right">
            <a href="wishlist.php" class="btn-pill-soft">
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

<main class="container detail-container">
    <a href="user.php" class="back-link btn-back-editorial">
        <span class="back-icon-circle" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14">
                <path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>
            </svg>
        </span>
        <span>Kembali ke Beranda</span>
    </a>

    <div class="detail-grid">
        <div class="detail-poster-col">
            <img src="<?= htmlspecialchars($title['poster_url']) ?>" alt="<?= htmlspecialchars($title['judul']) ?>" class="detail-poster">
            <button type="button" 
                    class="btn-like-large <?= $isLiked ? 'liked' : '' ?>" 
                    onclick="toggleLike(<?= $id ?>, this, true)">
                <?= $isLiked ? '♥ Tersimpan di Wishlist' : '♡ Simpan ke Wishlist' ?>
            </button>
        </div>

        <div class="detail-info-col">
            <div class="detail-badges">
                <span class="cat-badge-inline"><?= htmlspecialchars($title['kategori']) ?></span>
                <span class="status-badge"><?= htmlspecialchars($title['status_tayang']) ?></span>
                <span class="rating-pill">★ <?= $title['rating'] ?> / 10</span>
            </div>

            <h1 style="font-family: var(--font-display); font-size: 2.2rem;"><?= htmlspecialchars($title['judul']) ?></h1>
            <?php if (!empty($title['judul_asli'])): ?>
                <p class="original-title"><?= htmlspecialchars($title['judul_asli']) ?></p>
            <?php endif; ?>

            <div class="spec-grid">
                <div><small>Tahun Rilis</small><strong><?= $title['tahun'] ?></strong></div>
                <div><small>Durasi / Episode</small><strong><?= htmlspecialchars($title['jumlah_episode']) ?></strong></div>
                <div><small>Genre</small><strong><?= htmlspecialchars($title['genre']) ?></strong></div>
            </div>

            <div class="detail-section">
                <h3>Sinopsis</h3>
                <p><?= nl2br(htmlspecialchars($title['sinopsis'])) ?></p>
            </div>

            <div class="detail-section">
                <h3>Pemeran Utama</h3>
                <p><?= htmlspecialchars($title['pemeran']) ?></p>
            </div>

            <div class="detail-section">
                <h3>Tempat Menonton Resmi</h3>
                <div class="where-to-watch-list">
                    <?php while ($pl = mysqli_fetch_assoc($platRes)): ?>
                        <div class="wtw-card" style="border-left: 4px solid <?= htmlspecialchars($pl['badge_color']) ?>;">
                            <strong><?= htmlspecialchars($pl['nama_platform']) ?></strong>
                            <span><?= htmlspecialchars($pl['keterangan']) ?></span>
                        </div>
                    <?php endwhile; ?>
                </div>
            </div>
        </div>
    </div>

    <?php if (mysqli_num_rows($relatedRes) > 0): ?>
    <section class="related-section">
        <h2 style="font-family: var(--font-display);">Rekomendasi <?= htmlspecialchars($title['kategori']) ?> Lainnya</h2>
        <div class="poster-grid">
            <?php while ($rel = mysqli_fetch_assoc($relatedRes)): 
                $rId = (int)$rel['id'];
                $rLiked = in_array($rId, $liked_ids);
            ?>
            <article class="poster-card">
                <div class="poster-wrapper">
                    <button type="button" class="like-btn <?= $rLiked ? 'liked' : '' ?>" onclick="toggleLike(<?= $rId ?>, this)">♥</button>
                    <a href="detail.php?id=<?= $rId ?>">
                        <img src="<?= htmlspecialchars($rel['poster_url']) ?>" alt="<?= htmlspecialchars($rel['judul']) ?>">
                    </a>
                </div>
                <div class="card-body">
                    <div class="meta-top"><span><?= $rel['tahun'] ?></span><span>★ <?= $rel['rating'] ?></span></div>
                    <h3 class="card-title"><a href="detail.php?id=<?= $rId ?>"><?= htmlspecialchars($rel['judul']) ?></a></h3>
                </div>
            </article>
            <?php endwhile; ?>
        </div>
    </section>
    <?php endif; ?>
</main>

<div id="toast" class="toast"></div>
<script src="assets/js/app.js"></script>
</body>
</html>
