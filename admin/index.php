<?php
require_once '../config/koneksi.php';

if (!isAdmin()) {
    header("Location: ../login.php");
    exit;
}

// Hapus Tayangan & simpan notifikasi di session flash
if (isset($_GET['hapus'])) {
    $del_id = (int)$_GET['hapus'];
    if ($del_id > 0) {
        $stmt = mysqli_prepare($conn, "DELETE FROM titles WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $del_id);
        mysqli_stmt_execute($stmt);
        $_SESSION['flash_msg'] = 'deleted';
    }
    header("Location: index.php");
    exit;
}

// Ambil flash message (prioritas dari session, fallback dari ?msg= milik form_film.php)
$flash_key = '';
if (isset($_SESSION['flash_msg'])) {
    $flash_key = $_SESSION['flash_msg'];
    unset($_SESSION['flash_msg']);
} elseif (isset($_GET['msg']) && in_array($_GET['msg'], ['saved', 'deleted'], true)) {
    $flash_key = $_GET['msg'];
}

// Statistik jumlah judul & ringkasan per kategori untuk filter chip
$total_titles = (int)mysqli_fetch_assoc(mysqli_query($conn, "SELECT COUNT(*) AS c FROM titles"))['c'];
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

// Ambil semua platform per title sekaligus agar query lebih efisien
$platforms_by_title = [];
$plat_res = mysqli_query($conn, "SELECT tp.title_id, p.nama_platform, p.badge_color FROM title_platforms tp JOIN platforms p ON tp.platform_id = p.id ORDER BY p.nama_platform ASC");
while ($pr = mysqli_fetch_assoc($plat_res)) {
    $platforms_by_title[(int)$pr['title_id']][] = $pr;
}

$titles = mysqli_query($conn, "SELECT * FROM titles ORDER BY id DESC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin — Cinemora.</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;500;600;700&family=Sora:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/style.css?v=15">
</head>
<body class="admin-body">

<nav class="navbar admin-navbar">
    <div class="container nav-content">
        <a href="index.php" class="brand">
            <span class="brand-icon">C</span> Cinemora.
            <small class="admin-brand-tag">Admin Panel</small>
        </a>
        <div class="nav-right">
            <a href="../logout.php" class="btn-reset">Keluar</a>
        </div>
    </div>
</nav>

<main class="container admin-main">
    <!-- Header Katalog -->
    <div class="catalog-header-row admin-catalog-header">
        <div>
            <h2>Kelola Katalog Tayangan</h2>
            <p class="sub-caption">Tambah judul baru, ubah status tayang, atau kelola daftar platform resmi.</p>
        </div>
        <a href="form_film.php" class="btn-pill-solid">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="16" height="16" style="margin-right: 6px;" aria-hidden="true">
                <path d="M12 5v14M5 12h14"/>
            </svg>
            Tambah Film / Drama
        </a>
    </div>

    <!-- Flash Notification (Auto Fade-out + Clean URL) -->
    <?php if ($flash_key !== ''): ?>
        <div class="alert-success admin-flash-alert" id="adminFlashAlert" role="status" aria-live="polite">
            <div class="flash-alert-content">
                <span class="flash-alert-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" width="18" height="18">
                        <path d="M20 6 9 17l-5-5"/>
                    </svg>
                </span>
                <span>
                    <?= $flash_key === 'saved'
                        ? 'Data tayangan berhasil disimpan ke katalog!'
                        : 'Data tayangan berhasil dihapus dari katalog.' ?>
                </span>
            </div>
            <button type="button" class="flash-alert-close" id="closeFlashAlert" aria-label="Tutup notifikasi">&times;</button>
        </div>
    <?php endif; ?>

    <!-- Toolbar Pencarian & Filter Kategori Cepat -->
    <div class="admin-toolbar">
        <div class="admin-search-box">
            <svg class="admin-search-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="17" height="17" aria-hidden="true">
                <circle cx="11" cy="11" r="8"/><path d="m21 21-4.35-4.35"/>
            </svg>
            <input type="text" id="adminSearchInput" placeholder="Cari judul film, judul asli, genre, atau pemeran..." autocomplete="off">
            <button type="button" id="adminSearchClear" class="admin-search-clear" title="Bersihkan pencarian" aria-label="Bersihkan pencarian" hidden>&times;</button>
        </div>

        <div class="admin-filter-pills" role="tablist" aria-label="Filter kategori">
            <button type="button" class="filter-chip active" data-filter-cat="all">
                Semua <span><?= $total_titles ?></span>
            </button>
            <?php foreach ($cat_counts as $katName => $katTotal): ?>
                <button type="button" class="filter-chip" data-filter-cat="<?= $katName ?>">
                    <?= $katName ?> <span><?= $katTotal ?></span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>

    <div class="admin-table-meta">
        <span id="tableResultCount">Menampilkan <strong><?= $total_titles ?></strong> dari <?= $total_titles ?> tayangan</span>
    </div>

    <!-- Tabel Daftar Film -->
    <div class="admin-table-wrap">
        <table class="admin-table" id="adminFilmTable">
            <thead>
                <tr>
                    <th>Poster</th>
                    <th>Judul &amp; Detail</th>
                    <th>Kategori</th>
                    <th>Status &amp; Rating</th>
                    <th>Platform Tayang</th>
                    <th class="th-actions">Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if ($total_titles === 0): ?>
                    <tr class="empty-table-row">
                        <td colspan="6">Belum ada data film atau drama di katalog. Klik <strong>+ Tambah Film / Drama</strong> untuk memulai.</td>
                    </tr>
                <?php else: ?>
                    <?php while ($row = mysqli_fetch_assoc($titles)):
                        $tid = (int)$row['id'];
                        $posterSrc = (strpos($row['poster_url'], 'http') === 0) ? $row['poster_url'] : '../' . $row['poster_url'];
                        $kat = $row['kategori'];
                        $katClass = 'cat-soft-' . strtolower($kat);
                        $statusRaw = $row['status_tayang'];
                        $statusSlug = strtolower(str_replace(' ', '-', $statusRaw));
                        $rowPlats = $platforms_by_title[$tid] ?? [];
                        $searchBlob = strtolower($row['judul'] . ' ' . $row['judul_asli'] . ' ' . $row['genre'] . ' ' . $row['pemeran'] . ' ' . $row['tahun']);
                    ?>
                    <tr class="film-row"
                        data-category="<?= htmlspecialchars($kat) ?>"
                        data-search="<?= htmlspecialchars($searchBlob) ?>">
                        <td>
                            <div class="table-thumb-wrap">
                                <img src="<?= htmlspecialchars($posterSrc) ?>" alt="Poster <?= htmlspecialchars($row['judul']) ?>" class="table-thumb" loading="lazy">
                            </div>
                        </td>
                        <td>
                            <div class="table-title-cell">
                                <strong class="film-title-main"><?= htmlspecialchars($row['judul']) ?></strong>
                                <?php if (!empty($row['judul_asli'])): ?>
                                    <span class="film-title-orig"><?= htmlspecialchars($row['judul_asli']) ?></span>
                                <?php endif; ?>
                                <div class="film-sub-meta">
                                    <span><?= (int)$row['tahun'] ?></span>
                                    <span>&bull;</span>
                                    <span><?= htmlspecialchars($row['jumlah_episode']) ?></span>
                                    <?php if (!empty($row['genre'])): ?>
                                        <span>&bull;</span>
                                        <span class="film-genre-text"><?= htmlspecialchars($row['genre']) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="cat-badge-soft <?= htmlspecialchars($katClass) ?>"><?= htmlspecialchars($kat) ?></span>
                        </td>
                        <td>
                            <div class="status-rating-cell">
                                <span class="status-pill-soft status-<?= htmlspecialchars($statusSlug) ?>">
                                    <span class="status-dot"></span>
                                    <?= htmlspecialchars($statusRaw) ?>
                                </span>
                                <span class="rating-gold-badge">
                                    <svg viewBox="0 0 24 24" fill="#f59e0b" width="15" height="15" aria-hidden="true">
                                        <path d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z"/>
                                    </svg>
                                    <?= number_format((float)$row['rating'], 1) ?>
                                </span>
                            </div>
                        </td>
                        <td>
                            <div class="admin-plat-list">
                                <?php if (empty($rowPlats)): ?>
                                    <span class="plat-empty-text">Belum diatur</span>
                                <?php else: ?>
                                    <?php foreach ($rowPlats as $p):
                                        $badgeColor = !empty($p['badge_color']) ? $p['badge_color'] : '#7b243c';
                                    ?>
                                        <span class="admin-plat-pill">
                                            <span class="plat-dot" style="background-color: <?= htmlspecialchars($badgeColor) ?>;"></span>
                                            <?= htmlspecialchars($p['nama_platform']) ?>
                                        </span>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </div>
                        </td>
                        <td class="td-actions">
                            <div class="table-actions">
                                <a href="form_film.php?id=<?= $tid ?>" class="btn-action btn-action-edit" title="Edit <?= htmlspecialchars($row['judul']) ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15" aria-hidden="true">
                                        <path d="M12 20h9"/>
                                        <path d="M16.5 3.5a2.121 2.121 0 0 1 3 3L7 19l-4 1 1-4L16.5 3.5z"/>
                                    </svg>
                                    <span>Edit</span>
                                </a>
                                <button type="button"
                                        class="btn-action btn-action-delete js-open-delete-modal"
                                        data-delete-url="index.php?hapus=<?= $tid ?>"
                                        data-film-title="<?= htmlspecialchars($row['judul']) ?>"
                                        title="Hapus <?= htmlspecialchars($row['judul']) ?>">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="15" height="15" aria-hidden="true">
                                        <polyline points="3 6 5 6 21 6"/>
                                        <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                                        <line x1="10" y1="11" x2="10" y2="17"/>
                                        <line x1="14" y1="11" x2="14" y2="17"/>
                                    </svg>
                                    <span>Hapus</span>
                                </button>
                            </div>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                    <tr id="noFilterMatchRow" class="empty-table-row" style="display: none;">
                        <td colspan="6">Tidak ditemukan tayangan yang sesuai dengan pencarian atau filter kategori.</td>
                    </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</main>

<!-- Modal Konfirmasi Hapus Kustom Bertema Maroon -->
<div class="admin-modal-backdrop" id="deleteModal" aria-hidden="true" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
    <div class="admin-modal-card">
        <div class="admin-modal-icon" aria-hidden="true">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" width="26" height="26">
                <polyline points="3 6 5 6 21 6"/>
                <path d="M19 6v14a2 2 0 0 1-2 2H7a2 2 0 0 1-2-2V6m3 0V4a2 2 0 0 1 2-2h4a2 2 0 0 1 2 2v2"/>
                <line x1="10" y1="11" x2="10" y2="17"/>
                <line x1="14" y1="11" x2="14" y2="17"/>
            </svg>
        </div>
        <h3 id="deleteModalTitle">Hapus Tayangan?</h3>
        <p class="admin-modal-desc">
            Anda akan menghapus <strong id="deleteModalFilmName">tayangan ini</strong> dari katalog Cinemora. Data yang dihapus tidak dapat dikembalikan.
        </p>
        <div class="admin-modal-actions">
            <button type="button" class="btn-pill-outline" id="cancelDeleteBtn">Batal</button>
            <a href="#" class="btn-pill-solid btn-modal-danger" id="confirmDeleteBtn">Ya, Hapus Tayangan</a>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Bersihkan parameter ?msg dari URL dan auto fade-out flash alert setelah 3 detik
    if (window.location.search.includes('msg=')) {
        const url = new URL(window.location.href);
        url.searchParams.delete('msg');
        const cleanUrl = url.pathname + (url.search ? url.search : '') + url.hash;
        window.history.replaceState({}, document.title, cleanUrl);
    }

    const flashAlert = document.getElementById('adminFlashAlert');
    const closeFlashBtn = document.getElementById('closeFlashAlert');
    const dismissFlash = () => {
        if (!flashAlert || flashAlert.classList.contains('is-hiding')) return;
        flashAlert.classList.add('is-hiding');
        setTimeout(() => {
            flashAlert.remove();
        }, 350);
    };

    if (flashAlert) {
        const autoTimer = setTimeout(dismissFlash, 3000);
        if (closeFlashBtn) {
            closeFlashBtn.addEventListener('click', () => {
                clearTimeout(autoTimer);
                dismissFlash();
            });
        }
    }

    // 2. Pencarian & Filter Kategori Cepat
    const searchInput = document.getElementById('adminSearchInput');
    const searchClear = document.getElementById('adminSearchClear');
    const filterChips = document.querySelectorAll('.filter-chip');
    const filmRows = document.querySelectorAll('#adminFilmTable tbody tr.film-row');
    const noMatchRow = document.getElementById('noFilterMatchRow');
    const resultCountEl = document.getElementById('tableResultCount');
    const totalCount = filmRows.length;
    let activeCategory = 'all';

    function applyTableFilters() {
        const query = (searchInput ? searchInput.value : '').trim().toLowerCase();
        if (searchClear) {
            searchClear.hidden = query.length === 0;
        }

        let visibleCount = 0;
        filmRows.forEach((row) => {
            const rowCat = row.getAttribute('data-category') || '';
            const rowSearch = row.getAttribute('data-search') || '';
            const matchCat = activeCategory === 'all' || rowCat === activeCategory;
            const matchQuery = query === '' || rowSearch.includes(query);

            if (matchCat && matchQuery) {
                row.style.display = '';
                visibleCount++;
            } else {
                row.style.display = 'none';
            }
        });

        if (noMatchRow) {
            noMatchRow.style.display = (totalCount > 0 && visibleCount === 0) ? '' : 'none';
        }
        if (resultCountEl) {
            resultCountEl.innerHTML = 'Menampilkan <strong>' + visibleCount + '</strong> dari ' + totalCount + ' tayangan';
        }
    }

    function setActiveCategory(cat) {
        activeCategory = cat;
        filterChips.forEach((chip) => {
            chip.classList.toggle('active', chip.getAttribute('data-filter-cat') === cat);
        });
        applyTableFilters();
    }

    filterChips.forEach((chip) => {
        chip.addEventListener('click', () => {
            setActiveCategory(chip.getAttribute('data-filter-cat'));
        });
    });

    if (searchInput) {
        searchInput.addEventListener('input', applyTableFilters);
    }
    if (searchClear) {
        searchClear.addEventListener('click', () => {
            searchInput.value = '';
            searchInput.focus();
            applyTableFilters();
        });
    }

    // 3. Modal Konfirmasi Hapus Kustom
    const deleteModal = document.getElementById('deleteModal');
    const deleteFilmName = document.getElementById('deleteModalFilmName');
    const confirmDeleteBtn = document.getElementById('confirmDeleteBtn');
    const cancelDeleteBtn = document.getElementById('cancelDeleteBtn');

    function openDeleteModal(url, title) {
        deleteFilmName.textContent = '"' + title + '"';
        confirmDeleteBtn.setAttribute('href', url);
        deleteModal.classList.add('is-open');
        deleteModal.setAttribute('aria-hidden', 'false');
        document.body.style.overflow = 'hidden';
        cancelDeleteBtn.focus();
    }

    function closeDeleteModal() {
        deleteModal.classList.remove('is-open');
        deleteModal.setAttribute('aria-hidden', 'true');
        document.body.style.overflow = '';
    }

    document.querySelectorAll('.js-open-delete-modal').forEach((btn) => {
        btn.addEventListener('click', () => {
            openDeleteModal(
                btn.getAttribute('data-delete-url'),
                btn.getAttribute('data-film-title')
            );
        });
    });

    cancelDeleteBtn.addEventListener('click', closeDeleteModal);
    deleteModal.addEventListener('click', (e) => {
        if (e.target === deleteModal) closeDeleteModal();
    });
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && deleteModal.classList.contains('is-open')) {
            closeDeleteModal();
        }
    });
});
</script>

</body>
</html>
