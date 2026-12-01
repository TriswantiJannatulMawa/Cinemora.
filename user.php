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

$liked_ids = getLikedIds($conn, $session_token);
$total_wishlist = count($liked_ids);

$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : 'Semua';
$platform = isset($_GET['platform']) ? (int)$_GET['platform'] : 0;
$search   = isset($_GET['q']) ? trim($_GET['q']) : '';

$platforms_list = mysqli_query($conn, "SELECT * FROM platforms ORDER BY nama_platform ASC");

// Ambil 5 tayangan unggulan untuk Full-Width Hero Banner
$heroRes = mysqli_query($conn, "SELECT * FROM titles ORDER BY rating DESC, id DESC LIMIT 5");
$heroSlides = [];
while ($h = mysqli_fetch_assoc($heroRes)) {
    $heroSlides[] = $h;
}

// Query utama katalog
$sql = "SELECT DISTINCT t.* FROM titles t 
        LEFT JOIN title_platforms tp ON t.id = tp.title_id 
        WHERE 1=1";
$params = [];
$types = "";

if ($kategori !== 'Semua' && in_array($kategori, ['Drakor', 'Dracin', 'Indo', 'Bioskop'])) {
    $sql .= " AND t.kategori = ?";
    $params[] = $kategori;
    $types .= "s";
}

if ($platform > 0) {
    $sql .= " AND tp.platform_id = ?";
    $params[] = $platform;
    $types .= "i";
}

if ($search !== '') {
    $sql .= " AND (t.judul LIKE ? OR t.judul_asli LIKE ? OR t.pemeran LIKE ? OR t.genre LIKE ?)";
    $like_q = "%" . $search . "%";
    array_push($params, $like_q, $like_q, $like_q, $like_q);
    $types .= "ssss";
}

$sql .= " ORDER BY t.id DESC";
$stmt = mysqli_prepare($conn, $sql);
if (!empty($params)) {
    mysqli_stmt_bind_param($stmt, $types, ...$params);
}
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jelajah Katalog — Cinemora.</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=17">
</head>
<body>

<!-- FULL-BLEED HERO BANNER + FLOATING NAVBAR -->
<section class="full-hero-banner" id="hero-slider">
    
    <!-- NAVBAR MELAYANG DI ATAS BANNER -->
    <nav class="navbar-floating">
        <div class="container nav-content">
            <div class="nav-left">
                <a href="user.php" class="brand brand-light">
                    <span class="brand-icon">C</span> Cinemora.
                </a>
                <div class="nav-menu nav-menu-light">
                    <a href="user.php" class="active">Jelajah</a>
                    <a href="#katalog">Katalog</a>
                </div>
            </div>

            <!-- Search Pill di Tengah Navbar -->
            <form action="user.php#katalog" method="GET" class="nav-search-pill nav-search-glass">
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                <?php if ($platform > 0): ?>
                    <input type="hidden" name="platform" value="<?= $platform ?>">
                <?php endif; ?>
                <svg class="search-icon-svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="16" height="16" aria-hidden="true">
                    <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                </svg>
                <input type="text" name="q" placeholder="Cari judul drakor, dracin, film..." value="<?= htmlspecialchars($search) ?>">
            </form>

            <!-- Tombol Kanan: Rapi Tanpa Duplikasi -->
            <?php $firstName = explode(' ', trim($_SESSION['user_nama']))[0]; ?>
            <div class="nav-right">
                <a href="wishlist.php" class="btn-pill-glass">
                    <span aria-hidden="true">♥</span> Wishlist <span id="nav-badge" class="pill-count"><?= $total_wishlist ?></span>
                </a>
                <span class="user-chip-light" title="<?= htmlspecialchars($_SESSION['user_nama']) ?>">
                    <span class="user-avatar-dot"><?= htmlspecialchars(mb_strtoupper(mb_substr($firstName, 0, 1))) ?></span>
                    <span class="user-name-text"><?= htmlspecialchars($firstName) ?></span>
                </span>
                <a href="logout.php" class="btn-pill-logout-light">Keluar</a>
            </div>
        </div>
    </nav>

    <!-- FULL BACKGROUND SLIDES -->
    <?php foreach ($heroSlides as $idx => $slide): 
        $sId = (int)$slide['id'];
        $sLiked = in_array($sId, $liked_ids);
    ?>
    <div class="hero-slide full-bg-slide <?= $idx === 0 ? 'active' : '' ?>" 
         style="background-image: linear-gradient(90deg, rgba(28, 13, 18, 0.92) 0%, rgba(43, 18, 26, 0.72) 52%, rgba(28, 13, 18, 0.30) 100%), url('<?= htmlspecialchars($slide['poster_url']) ?>');">
        
        <div class="container full-slide-inner">
            <div class="full-slide-content">
                <div class="slide-tags">
                    <span class="pill-featured">✦ Unggulan</span>
                    <span class="pill-cat"><?= htmlspecialchars($slide['kategori']) ?></span>
                    <span class="pill-rating">★ <?= $slide['rating'] ?></span>
                </div>

                <h1><?= htmlspecialchars($slide['judul']) ?></h1>
                <p class="full-slide-meta"><?= $slide['tahun'] ?> • <?= htmlspecialchars($slide['genre']) ?> • <?= htmlspecialchars($slide['jumlah_episode']) ?></p>
                <p class="full-slide-desc"><?= htmlspecialchars(mb_strimwidth($slide['sinopsis'], 0, 175, '...')) ?></p>

                <div class="editorial-actions">
                    <a href="detail.php?id=<?= $sId ?>" class="btn-pill-solid">Lihat Detail →</a>
                    <button type="button" 
                            class="btn-pill-glass <?= $sLiked ? 'liked' : '' ?>" 
                            onclick="toggleLike(<?= $sId ?>, this, true)">
                        <?= $sLiked ? '♥ Tersimpan di Wishlist' : '♡ Simpan ke Wishlist' ?>
                    </button>
                </div>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <!-- Panah Geser Kiri/Kanan -->
    <button type="button" class="slider-arrow prev" onclick="moveSlide(-1)" aria-label="Sebelumnya">‹</button>
    <button type="button" class="slider-arrow next" onclick="moveSlide(1)" aria-label="Berikutnya">›</button>

    <!-- BARIS BAWAH DI DALAM BANNER FULL: TAB GARIS BAWAH + DOTS -->
    <div class="full-banner-bottom">
        <div class="container editorial-bottom-bar" style="padding-bottom: 18px;">
            <div class="underline-tabs underline-tabs-light">
                <?php 
                $tabs = ['Semua', 'Drakor', 'Dracin', 'Indo', 'Bioskop'];
                foreach ($tabs as $tab): 
                    $activeClass = ($kategori === $tab) ? 'active' : '';
                    $url = "user.php?kategori=" . urlencode($tab) . ($platform > 0 ? "&platform=$platform" : "") . ($search !== '' ? "&q=" . urlencode($search) : "") . "#katalog";
                ?>
                    <a href="<?= $url ?>" class="u-tab <?= $activeClass ?>"><?= $tab ?></a>
                <?php endforeach; ?>
            </div>

            <div class="slider-dots">
                <?php foreach ($heroSlides as $idx => $slide): ?>
                    <button type="button" class="dot <?= $idx === 0 ? 'active' : '' ?>" onclick="goToSlide(<?= $idx ?>)"></button>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</section>

<!-- BAGIAN KATALOG POSTER & FILTER PLATFORM -->
<main class="container" id="katalog">
    <div class="catalog-header-row">
        <div>
            <h2>Katalog Tayangan <?= $kategori !== 'Semua' ? '— ' . htmlspecialchars($kategori) : '' ?></h2>
            <p class="sub-caption">
                Daftar tontonan tersimpan otomatis ke akun <strong><?= htmlspecialchars($_SESSION['user_nama']) ?></strong>.
            </p>
        </div>

        <div class="catalog-controls">
            <?php if ($search !== '' || $platform > 0 || $kategori !== 'Semua'): ?>
                <a href="user.php" class="btn-reset">Reset Filter</a>
            <?php endif; ?>

            <form action="user.php#katalog" method="GET" class="platform-filter-form">
                <input type="hidden" name="kategori" value="<?= htmlspecialchars($kategori) ?>">
                <?php if ($search !== ''): ?>
                    <input type="hidden" name="q" value="<?= htmlspecialchars($search) ?>">
                <?php endif; ?>

                <select name="platform" onchange="this.form.submit()" aria-label="Filter Platform">
                    <option value="0">Semua Platform & Bioskop</option>
                    <?php while ($p = mysqli_fetch_assoc($platforms_list)): ?>
                        <option value="<?= $p['id'] ?>" <?= ($platform === (int)$p['id']) ? 'selected' : '' ?>>
                            <?= htmlspecialchars($p['nama_platform']) ?>
                        </option>
                    <?php endwhile; ?>
                </select>
            </form>
        </div>
    </div>

    <?php if (mysqli_num_rows($result) > 0): ?>
        <div class="poster-grid">
            <?php while ($row = mysqli_fetch_assoc($result)): 
                $id = (int)$row['id'];
                $isLiked = in_array($id, $liked_ids);
                $platRes = mysqli_query($conn, "SELECT p.nama_platform, p.badge_color FROM title_platforms tp JOIN platforms p ON tp.platform_id = p.id WHERE tp.title_id = $id");
            ?>
            <article class="poster-card">
                <div class="poster-wrapper">
                    <span class="cat-badge"><?= htmlspecialchars($row['kategori']) ?></span>
                    
                    <button type="button" 
                            class="like-btn <?= $isLiked ? 'liked' : '' ?>" 
                            onclick="toggleLike(<?= $id ?>, this)" 
                            title="Simpan ke Wishlist">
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
                    <h3 class="card-title">
                        <a href="detail.php?id=<?= $id ?>"><?= htmlspecialchars($row['judul']) ?></a>
                    </h3>
                    <p class="card-genre"><?= htmlspecialchars($row['genre']) ?></p>

                    <div class="platform-tags">
                        <?php while ($pl = mysqli_fetch_assoc($platRes)): ?>
                            <span class="plat-pill" style="border-color: <?= htmlspecialchars($pl['badge_color']) ?>; color: <?= htmlspecialchars($pl['badge_color']) ?>;">
                                <?= htmlspecialchars($pl['nama_platform']) ?>
                            </span>
                        <?php endwhile; ?>
                    </div>
                </div>
            </article>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <h3>Tidak ada tayangan yang cocok</h3>
            <p>Coba ubah kata kunci pencarian atau pilih kombinasi kategori dan platform lain.</p>
            <a href="user.php" class="btn-pill-solid">Tampilkan Semua</a>
        </div>
    <?php endif; ?>
</main>

<div id="toast" class="toast"></div>
<script src="assets/js/app.js"></script>
</body>
</html>
