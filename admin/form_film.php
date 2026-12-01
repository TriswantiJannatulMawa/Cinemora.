<?php
require_once '../config/koneksi.php';

if (!isAdmin()) {
    header("Location: ../login.php");
    exit;
}

$edit_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$data = [
    'judul' => '', 'judul_asli' => '', 'kategori' => 'Drakor', 'genre' => '',
    'tahun' => date('Y'), 'jumlah_episode' => '', 'status_tayang' => 'Ongoing',
    'rating' => '8.5', 'pemeran' => '', 'sinopsis' => '', 'poster_url' => ''
];
$selected_platforms = [];

if ($edit_id > 0) {
    $res = mysqli_query($conn, "SELECT * FROM titles WHERE id = $edit_id");
    if ($row = mysqli_fetch_assoc($res)) {
        $data = $row;
    }
    $pRes = mysqli_query($conn, "SELECT platform_id FROM title_platforms WHERE title_id = $edit_id");
    while ($pr = mysqli_fetch_assoc($pRes)) {
        $selected_platforms[] = (int)$pr['platform_id'];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul          = trim($_POST['judul']);
    $judul_asli     = trim($_POST['judul_asli']);
    $kategori       = $_POST['kategori'];
    $genre          = trim($_POST['genre']);
    $tahun          = (int)$_POST['tahun'];
    $jumlah_episode = trim($_POST['jumlah_episode']);
    $status_tayang  = $_POST['status_tayang'];
    $rating         = (float)$_POST['rating'];
    $pemeran        = trim($_POST['pemeran']);
    $sinopsis       = trim($_POST['sinopsis']);
    $poster_url     = trim($_POST['poster_url']);

    // Upload gambar poster jika dipilih dari perangkat
    if (isset($_FILES['poster_file']) && $_FILES['poster_file']['error'] === UPLOAD_ERR_OK) {
        $ext = strtolower(pathinfo($_FILES['poster_file']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png', 'webp'];
        if (in_array($ext, $allowed)) {
            $newName = 'uploads/poster_' . time() . '_' . rand(100, 999) . '.' . $ext;
            if (move_uploaded_file($_FILES['poster_file']['tmp_name'], '../' . $newName)) {
                $poster_url = $newName;
            }
        }
    }

    if ($poster_url === '') {
        $poster_url = 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=600&q=80';
    }

    if ($edit_id > 0) {
        $stmt = mysqli_prepare($conn, "UPDATE titles SET judul=?, judul_asli=?, kategori=?, genre=?, tahun=?, jumlah_episode=?, status_tayang=?, rating=?, pemeran=?, sinopsis=?, poster_url=? WHERE id=?");
        mysqli_stmt_bind_param($stmt, "ssssissdsssi", $judul, $judul_asli, $kategori, $genre, $tahun, $jumlah_episode, $status_tayang, $rating, $pemeran, $sinopsis, $poster_url, $edit_id);
        mysqli_stmt_execute($stmt);
        $target_id = $edit_id;
    } else {
        $stmt = mysqli_prepare($conn, "INSERT INTO titles (judul, judul_asli, kategori, genre, tahun, jumlah_episode, status_tayang, rating, pemeran, sinopsis, poster_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        mysqli_stmt_bind_param($stmt, "ssssissdsss", $judul, $judul_asli, $kategori, $genre, $tahun, $jumlah_episode, $status_tayang, $rating, $pemeran, $sinopsis, $poster_url);
        mysqli_stmt_execute($stmt);
        $target_id = mysqli_insert_id($conn);
    }

    // Simpan platform tayang resmi
    mysqli_query($conn, "DELETE FROM title_platforms WHERE title_id = $target_id");
    if (!empty($_POST['platforms'])) {
        $insPlat = mysqli_prepare($conn, "INSERT INTO title_platforms (title_id, platform_id, keterangan) VALUES (?, ?, 'Tersedia')");
        foreach ($_POST['platforms'] as $pid) {
            $pid_int = (int)$pid;
            mysqli_stmt_bind_param($insPlat, "ii", $target_id, $pid_int);
            mysqli_stmt_execute($insPlat);
        }
    }

    $_SESSION['flash_msg'] = 'saved';
    header("Location: index.php");
    exit;
}

$all_platforms = mysqli_query($conn, "SELECT * FROM platforms ORDER BY nama_platform ASC");
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $edit_id > 0 ? 'Edit' : 'Tambah' ?> Tayangan — Admin Cinemora.</title>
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
        <a href="index.php" class="btn-back-editorial">
            <span class="back-icon-circle" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" width="14" height="14">
                    <path d="M19 12H5"/><path d="m12 19-7-7 7-7"/>
                </svg>
            </span>
            <span>Kembali ke Dashboard</span>
        </a>
    </div>
</nav>

<main class="container" style="padding: 36px 24px 60px; max-width: 820px;">
    <div class="form-card-admin">
        <h2><?= $edit_id > 0 ? 'Edit Informasi Tayangan' : 'Tambah Film / Drama Baru' ?></h2>
        <p class="sub-caption" style="margin-bottom: 24px;">Lengkapi detail poster, sinopsis, dan platform resmi tempat menonton.</p>

        <form method="POST" enctype="multipart/form-data" class="auth-form">
            <div class="form-row-2">
                <div>
                    <label>Judul Utama *</label>
                    <input type="text" name="judul" value="<?= htmlspecialchars($data['judul']) ?>" placeholder="Contoh: Lovely Runner" required>
                </div>
                <div>
                    <label>Judul Asli (Opsional)</label>
                    <input type="text" name="judul_asli" value="<?= htmlspecialchars($data['judul_asli']) ?>" placeholder="Contoh: 선재 업고 튀어">
                </div>
            </div>

            <div class="form-row-3">
                <div>
                    <label>Kategori *</label>
                    <select name="kategori">
                        <?php foreach (['Drakor', 'Dracin', 'Indo', 'Bioskop'] as $kat): ?>
                            <option value="<?= $kat ?>" <?= $data['kategori'] === $kat ? 'selected' : '' ?>><?= $kat ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label>Tahun Rilis *</label>
                    <input type="number" name="tahun" value="<?= $data['tahun'] ?>" required>
                </div>
                <div>
                    <label>Rating (0 - 10) *</label>
                    <input type="number" step="0.1" max="10" min="0" name="rating" value="<?= $data['rating'] ?>" required>
                </div>
            </div>

            <div class="form-row-3">
                <div>
                    <label>Genre *</label>
                    <input type="text" name="genre" value="<?= htmlspecialchars($data['genre']) ?>" placeholder="Romantis, Drama, Komedi" required>
                </div>
                <div>
                    <label>Jumlah Episode / Durasi *</label>
                    <input type="text" name="jumlah_episode" value="<?= htmlspecialchars($data['jumlah_episode']) ?>" placeholder="16 Episode / Film (120 Menit)" required>
                </div>
                <div>
                    <label>Status Tayang *</label>
                    <select name="status_tayang">
                        <?php foreach (['Ongoing', 'Completed', 'Tayang di Bioskop', 'Coming Soon'] as $st): ?>
                            <option value="<?= $st ?>" <?= $data['status_tayang'] === $st ? 'selected' : '' ?>><?= $st ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>

            <label>Pemeran Utama *</label>
            <input type="text" name="pemeran" value="<?= htmlspecialchars($data['pemeran']) ?>" placeholder="Nama Aktor 1, Nama Aktor 2, ..." required>

            <label>Sinopsis Lengkap *</label>
            <textarea name="sinopsis" rows="4" placeholder="Tulis ringkasan cerita..." required><?= htmlspecialchars($data['sinopsis']) ?></textarea>

            <div class="form-row-2">
                <div>
                    <label>Upload Gambar Poster (JPG/PNG/WEBP)</label>
                    <input type="file" name="poster_file" accept=".jpg,.jpeg,.png,.webp">
                </div>
                <div>
                    <label>Atau Tempel Link URL Poster</label>
                    <input type="text" name="poster_url" value="<?= htmlspecialchars($data['poster_url']) ?>" placeholder="https://...">
                </div>
            </div>

            <label>Tempat Menonton Resmi (Pilih satu atau lebih)</label>
            <div class="checkbox-platforms">
                <?php while ($pl = mysqli_fetch_assoc($all_platforms)): 
                    $pid = (int)$pl['id'];
                ?>
                    <label class="plat-check-pill">
                        <input type="checkbox" name="platforms[]" value="<?= $pid ?>" <?= in_array($pid, $selected_platforms) ? 'checked' : '' ?>>
                        <span><?= htmlspecialchars($pl['nama_platform']) ?></span>
                    </label>
                <?php endwhile; ?>
            </div>

            <div style="display: flex; gap: 12px; margin-top: 24px;">
                <button type="submit" class="btn-pill-solid">Simpan Tayangan</button>
                <a href="index.php" class="btn-pill-outline">Batal</a>
            </div>
        </form>
    </div>
</main>

</body>
</html>
