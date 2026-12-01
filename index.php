<?php
require_once 'config/koneksi.php';

if (isAdmin()) {
    header("Location: admin/index.php");
    exit;
}
if (isLoggedIn()) {
    header("Location: user.php");
    exit;
}

$cat_counts = [
    'Drakor'  => 0,
    'Dracin'  => 0,
    'Indo'    => 0,
    'Bioskop' => 0,
];
$cat_res = mysqli_query($conn, "SELECT kategori, COUNT(*) AS c FROM titles GROUP BY kategori");
while ($cr = mysqli_fetch_assoc($cat_res)) {
    if (isset($cat_counts[$cr['kategori']])) {
        $cat_counts[$cr['kategori']] = (int)$cr['c'];
    }
}

$featured_res = mysqli_query($conn, "SELECT judul, kategori, tahun, rating, poster_url FROM titles ORDER BY rating DESC, id DESC LIMIT 3");
$featured = [];
while ($f = mysqli_fetch_assoc($featured_res)) {
    $featured[] = $f;
}

$platforms_res = mysqli_query($conn, "SELECT nama_platform, badge_color FROM platforms ORDER BY nama_platform ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cinemora. — Radar Film, Drakor, Dracin &amp; Bioskop</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="assets/css/style.css?v=17">
</head>
<body class="landing-body">

<!-- HERO UTAMA LANDING PAGE -->
<section class="landing-hero">
    <nav class="landing-navbar">
        <div class="container nav-content">
            <div class="nav-left">
                <a href="index.php" class="brand brand-light">
                    <span class="brand-icon">C</span> Cinemora.
                </a>
                <div class="nav-menu nav-menu-light">
                    <a href="#kategori">Kategori</a>
                    <a href="#fitur">Keunggulan</a>
                    <a href="#platform">Platform</a>
                </div>
            </div>

            <div class="nav-right">
                <a href="login.php" class="btn-pill-logout-light">Masuk</a>
                <a href="register.php" class="btn-landing-white">Daftar Gratis</a>
            </div>
        </div>
    </nav>

    <div class="container landing-hero-grid">
        <div class="landing-hero-copy">
            <span class="wishlist-eyebrow">✦ Radar Tayangan Resmi</span>
            <h1>Temukan Film &amp; Drama Favoritmu Tanpa Ribet</h1>
            <p class="landing-hero-desc">
                Cinemora membantumu melacak katalog Drakor, Dracin, Film Indonesia, hingga tayangan Bioskop terbaru beserta info platform streaming resmi dan wishlist pribadimu.
            </p>

            <div class="landing-cta-group">
                <a href="login.php" class="btn-landing-white btn-landing-lg">Masuk ke Akun</a>
                <a href="register.php" class="btn-pill-glass btn-landing-lg">Buat Akun Baru →</a>
            </div>
        </div>

        <div class="landing-poster-showcase" aria-hidden="true">
            <?php foreach ($featured as $idx => $item): ?>
                <div class="showcase-card showcase-card-<?= $idx + 1 ?>">
                    <img src="<?= htmlspecialchars($item['poster_url']) ?>" alt="<?= htmlspecialchars($item['judul']) ?>">
                    <div class="showcase-card-overlay">
                        <span class="showcase-cat"><?= htmlspecialchars($item['kategori']) ?></span>
                        <strong><?= htmlspecialchars($item['judul']) ?></strong>
                        <small><?= (int)$item['tahun'] ?> &bull; ★ <?= number_format((float)$item['rating'], 1) ?></small>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<!-- KATEGORI PILIHAN -->
<section class="container landing-section" id="kategori">
    <div class="landing-section-head">
        <span class="meta-pill">Koleksi Terkurasi</span>
        <h2>Empat Kategori Favorit dalam Satu Radar</h2>
        <p>Masuk dengan akunmu untuk menjelajahi detail sinopsis, pemeran, rating, dan tempat menonton resmi.</p>
    </div>

    <div class="landing-cat-grid">
        <a href="login.php" class="landing-cat-card">
            <span class="landing-cat-tag cat-soft-drakor">KR • <?= $cat_counts['Drakor'] ?> Judul</span>
            <h3>Drama Korea</h3>
            <p>Romantis, thriller, hingga serial populer Korea lengkap dengan jumlah episode &amp; status tayang.</p>
        </a>
        <a href="login.php" class="landing-cat-card">
            <span class="landing-cat-tag cat-soft-dracin">CN • <?= $cat_counts['Dracin'] ?> Judul</span>
            <h3>Drama China</h3>
            <p>Kisah remaja hangat, wuxia, hingga drama modern pilihan dari berbagai platform resmi.</p>
        </a>
        <a href="login.php" class="landing-cat-card">
            <span class="landing-cat-tag cat-soft-indo">ID • <?= $cat_counts['Indo'] ?> Judul</span>
            <h3>Series &amp; Film Indo</h3>
            <p>Karya sineas Nusantara terbaik mulai dari drama sejarah hingga komedi romantis berkualitas.</p>
        </a>
        <a href="login.php" class="landing-cat-card">
            <span class="landing-cat-tag cat-soft-bioskop">21+ • <?= $cat_counts['Bioskop'] ?> Judul</span>
            <h3>Sedang di Bioskop</h3>
            <p>Pantau film layar lebar yang sedang tayang dan jadwal rilisnya di XXI / CGV maupun OTT.</p>
        </a>
    </div>
</section>

<!-- KEUNGGULAN -->
<section class="landing-features-wrap" id="fitur">
    <div class="container landing-section">
        <div class="landing-section-head">
            <span class="meta-pill">Kenapa Cinemora?</span>
            <h2>Dirancang Khusus untuk Pencinta Film &amp; Drama</h2>
        </div>

        <div class="landing-feature-grid">
            <div class="landing-feature-card">
                <div class="feature-icon-box" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22">
                        <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
                    </svg>
                </div>
                <h3>Info Platform Resmi</h3>
                <p>Tidak perlu bingung mencari tempat menonton yang legal—setiap judul dilengkapi daftar platform resmi.</p>
            </div>

            <div class="landing-feature-card">
                <div class="feature-icon-box" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22">
                        <path d="M19 21l-7-5-7 5V5a2 2 0 0 1 2-2h10a2 2 0 0 1 2 2z"/>
                    </svg>
                </div>
                <h3>Wishlist &amp; Tracker Pribadi</h3>
                <p>Simpan tontonan favorit ke akunmu dan tandai statusnya antara <em>Ingin Ditonton</em> atau <em>Sudah Ditonton</em>.</p>
            </div>

            <div class="landing-feature-card">
                <div class="feature-icon-box" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="22" height="22">
                        <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
                    </svg>
                </div>
                <h3>Katalog Terkurasi</h3>
                <p>Filter cepat berdasarkan kategori, platform, judul, genre, maupun pemeran utama dalam satu tempat.</p>
            </div>
        </div>
    </div>
</section>

<!-- PLATFORM & CTA PENUTUP -->
<section class="container landing-section" id="platform">
    <div class="landing-cta-banner">
        <div class="landing-cta-text">
            <span class="wishlist-eyebrow">Platform Terhubung</span>
            <h2>Mulai Susun Daftar Tontonanmu Hari Ini</h2>
            <p>Masuk atau daftar sekarang untuk membuka seluruh katalog Cinemora.</p>

            <div class="landing-platform-pills">
                <?php while ($pl = mysqli_fetch_assoc($platforms_res)): ?>
                    <span class="landing-plat-chip">
                        <span class="plat-dot" style="background-color: <?= htmlspecialchars($pl['badge_color']) ?>;"></span>
                        <?= htmlspecialchars($pl['nama_platform']) ?>
                    </span>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="landing-cta-actions">
            <a href="login.php" class="btn-landing-white btn-landing-lg">Masuk Sekarang</a>
            <a href="register.php" class="btn-pill-glass btn-landing-lg">Daftar Akun</a>
        </div>
    </div>
</section>

<footer class="landing-footer">
    <div class="container landing-footer-inner">
        <span class="brand" style="font-size: 1.15rem;">
            <span class="brand-icon" style="width: 26px; height: 26px; font-size: 0.85rem;">C</span> Cinemora.
        </span>
        <small>&copy; <?= date('Y') ?> Cinemora. Radar Film, Drakor, Dracin &amp; Bioskop.</small>
    </div>
</footer>

</body>
</html>
