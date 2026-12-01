CREATE DATABASE IF NOT EXISTS db_watchatlas CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE db_watchatlas;

CREATE TABLE IF NOT EXISTS users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Akun Admin Default (Email: admin@watchatlas.com | Password: password)
-- Akun User Contoh (Email: user@watchatlas.com | Password: password)
INSERT INTO users (nama, email, password, role) VALUES
('Admin WatchAtlas', 'admin@watchatlas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin'),
('Triswanti User', 'user@watchatlas.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user');

CREATE TABLE IF NOT EXISTS platforms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_platform VARCHAR(50) NOT NULL,
    badge_color VARCHAR(20) DEFAULT '#7b243c'
);

INSERT INTO platforms (nama_platform, badge_color) VALUES
('Netflix', '#E50914'),
('Viu', '#F5A623'),
('WeTV', '#FF6600'),
('iQIYI', '#00BE06'),
('Vidio', '#ED1C24'),
('Disney+ Hotstar', '#113CCF'),
('Bioskop XXI / CGV', '#B8860B');

CREATE TABLE IF NOT EXISTS titles (
    id INT AUTO_INCREMENT PRIMARY KEY,
    judul VARCHAR(150) NOT NULL,
    judul_asli VARCHAR(150) DEFAULT '',
    kategori ENUM('Drakor', 'Dracin', 'Indo', 'Bioskop') NOT NULL,
    genre VARCHAR(120) NOT NULL,
    tahun INT NOT NULL,
    jumlah_episode VARCHAR(50) NOT NULL,
    status_tayang VARCHAR(50) DEFAULT 'Completed',
    rating DECIMAL(3,1) DEFAULT 8.5,
    pemeran TEXT NOT NULL,
    sinopsis TEXT NOT NULL,
    poster_url VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS title_platforms (
    id INT AUTO_INCREMENT PRIMARY KEY,
    title_id INT NOT NULL,
    platform_id INT NOT NULL,
    keterangan VARCHAR(100) DEFAULT 'Tersedia',
    FOREIGN KEY (title_id) REFERENCES titles(id) ON DELETE CASCADE,
    FOREIGN KEY (platform_id) REFERENCES platforms(id) ON DELETE CASCADE
);

CREATE TABLE IF NOT EXISTS wishlists (
    id INT AUTO_INCREMENT PRIMARY KEY,
    user_id INT NULL,
    session_token VARCHAR(100) NULL,
    title_id INT NOT NULL,
    status_tonton ENUM('ingin_ditonton', 'selesai') DEFAULT 'ingin_ditonton',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (title_id) REFERENCES titles(id) ON DELETE CASCADE
);

INSERT INTO titles (judul, judul_asli, kategori, genre, tahun, jumlah_episode, status_tayang, rating, pemeran, sinopsis, poster_url) VALUES
('Lovely Runner', '선재 업고 튀어', 'Drakor', 'Romantis, Fantasi, Musik', 2024, '16 Episode', 'Completed', 9.1, 'Byeon Woo-seok, Kim Hye-yoon, Song Geon-hee', 'Im Sol melakukan perjalanan waktu kembali ke masa SMA demi menyelamatkan idola favoritnya, Ryu Sun-jae, dari takdir tragis di masa depan.', 'https://images.unsplash.com/photo-1518709268805-4e9042af9f23?auto=format&fit=crop&w=600&q=80'),
('Queen of Tears', '눈물의 여왕', 'Drakor', 'Romantis, Drama Keluarga', 2024, '16 Episode', 'Completed', 8.9, 'Kim Soo-hyun, Kim Ji-won, Park Sung-hoon', 'Pasangan suami istri pewaris konglomerat dan anak kepala desa menghadapi krisis pernikahan di tahun ketiga sebelum cinta mereka kembali bersemi.', 'https://images.unsplash.com/photo-1516450360452-9312f5e86fc7?auto=format&fit=crop&w=600&q=80'),
('Hidden Love', '偷偷藏不住', 'Dracin', 'Romantis, Remaja, Komedi', 2023, '25 Episode', 'Completed', 9.0, 'Zhao Lusi, Chen Zheyuan, Victor Ma', 'Sang Zhi diam-diam menyukai sahabat kakaknya sejak remaja, hingga bertahun-tahun kemudian keduanya bertemu kembali di kota yang sama.', 'https://images.unsplash.com/photo-1529626455594-4ff0802cfb7e?auto=format&fit=crop&w=600&q=80'),
('When I Fly Towards You', '当我飞奔向你', 'Dracin', 'Romantis, Persahabatan, Sekolah', 2023, '24 Episode', 'Completed', 9.1, 'Zhou Yiran, Zhang Miaoyi', 'Kisah hangat Su Zaizai yang ceria dan jatuh hati pada pandangan pertama kepada siswa pendiam berprestasi bernama Zhang Lurang.', 'https://images.unsplash.com/photo-1524504388940-b1c1722653e1?auto=format&fit=crop&w=600&q=80'),
('Gadis Kretek', 'Cigarette Girl', 'Indo', 'Drama Sejarah, Romantis', 2023, '5 Episode', 'Completed', 8.8, 'Dian Sastrowardoyo, Ario Bayu, Putri Marino', 'Perjalanan menyusuri rahasia masa lalu dan kisah cinta terpendam di balik industri kretek Nusantara pada era 1960-an.', 'https://images.unsplash.com/photo-1509198397868-475647b2a1e5?auto=format&fit=crop&w=600&q=80'),
('Jatuh Cinta Seperti di Film-Film', 'JESEDEF', 'Indo', 'Romantis, Komedi, Drama', 2023, 'Film (118 Menit)', 'Completed', 8.9, 'Ringgo Agus Rahman, Nirina Zubir', 'Seorang penulis skenario diam-diam menulis kisah cintanya sendiri saat berusaha mendekati sahabat lamanya yang baru berduka.', 'https://images.unsplash.com/photo-1485846234645-a62644f84728?auto=format&fit=crop&w=600&q=80'),
('Exhuma', '파묘', 'Bioskop', 'Horor, Misteri, Thriller', 2024, 'Film (134 Menit)', 'Tayang di Bioskop', 8.7, 'Choi Min-sik, Kim Go-eun, Lee Do-hyun', 'Dua dukun muda bersama ahli feng shui membongkar makam leluhur misterius yang memicu kutukan supranatural berbahaya.', 'https://images.unsplash.com/photo-1509248961158-e54f6934749c?auto=format&fit=crop&w=600&q=80'),
('Agak Laen', 'Agak Laen', 'Bioskop', 'Komedi, Horor', 2024, 'Film (119 Menit)', 'Tayang di Bioskop', 8.8, 'Bene Dion, Oki Rengga, Indra Jegel, Boris Bokir', 'Empat penjaga rumah hantu pasar malam panik menyembunyikan kejadian tak terduga yang justru membuat wahana mereka viral.', 'https://images.unsplash.com/photo-1536440136628-849c177e76a1?auto=format&fit=crop&w=600&q=80');

INSERT INTO title_platforms (title_id, platform_id, keterangan) VALUES
(1, 2, 'Sub Indo Lengkap'),
(2, 1, 'Netflix Original'),
(3, 1, 'Tersedia Semua Episode'),
(3, 3, 'VIP & Gratis'),
(4, 1, 'Sub Indo'),
(4, 4, 'Tersedia'),
(5, 1, 'Netflix Original Series'),
(6, 1, 'Streaming Resmi'),
(7, 7, 'Sedang Tayang'),
(8, 7, 'Sedang Tayang'),
(8, 1, 'Segera Hadir');
