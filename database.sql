-- Database: tempat_makan_sorong

CREATE DATABASE IF NOT EXISTS tempat_makan_sorong;
USE tempat_makan_sorong;

-- Tabel Users
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    nama_lengkap VARCHAR(100) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    role ENUM('admin', 'user') DEFAULT 'user',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Tabel Daerah
CREATE TABLE daerah (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_daerah VARCHAR(100) NOT NULL
);

-- Tabel Tempat Makan
CREATE TABLE tempat_makan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_tempat VARCHAR(150) NOT NULL,
    deskripsi TEXT,
    alamat TEXT,
    daerah_id INT,
    foto VARCHAR(255),
    created_by INT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (daerah_id) REFERENCES daerah(id),
    FOREIGN KEY (created_by) REFERENCES users(id)
);

-- Tabel Kategori Makanan
CREATE TABLE kategori_makanan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nama_kategori ENUM('Makanan Berat', 'Makanan Ringan', 'Minuman') NOT NULL
);

-- Tabel Menu (Relasi Many-to-Many antara Tempat Makan dan Kategori)
CREATE TABLE menu (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tempat_makan_id INT,
    kategori_id INT,
    nama_menu VARCHAR(150),
    harga DECIMAL(10,2),
    FOREIGN KEY (tempat_makan_id) REFERENCES tempat_makan(id) ON DELETE CASCADE,
    FOREIGN KEY (kategori_id) REFERENCES kategori_makanan(id)
);

-- Tabel Ulasan
CREATE TABLE ulasan (
    id INT AUTO_INCREMENT PRIMARY KEY,
    tempat_makan_id INT,
    user_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    komentar TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (tempat_makan_id) REFERENCES tempat_makan(id) ON DELETE CASCADE,
    FOREIGN KEY (user_id) REFERENCES users(id)
);

-- Insert Data Default
INSERT INTO users (username, password, nama_lengkap, email, role) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin@tempatmakan.com', 'admin'),
('user1', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'User Demo', 'user@tempatmakan.com', 'user');
-- Password default: password

INSERT INTO daerah (nama_daerah) VALUES
('Remu Utara'),
('Remu Selatan'),
('Sorong Kota'),
('Sorong Timur'),
('Sorong Barat'),
('Klablim'),
('Malaimsimsa'),
('Malabutor');

INSERT INTO kategori_makanan (nama_kategori) VALUES
('Makanan Berat'),
('Makanan Ringan'),
('Minuman');