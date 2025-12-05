<?php
require_once 'config.php';

// Get filter parameters
$daerah_filter = isset($_GET['daerah']) ? $_GET['daerah'] : '';
$kategori_filter = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$search = isset($_GET['search']) ? $_GET['search'] : '';

// Build query
$query = "SELECT tm.*, d.nama_daerah, 
          COALESCE(AVG(u.rating), 0) as avg_rating,
          COUNT(DISTINCT u.id) as jumlah_ulasan
          FROM tempat_makan tm
          LEFT JOIN daerah d ON tm.daerah_id = d.id
          LEFT JOIN ulasan u ON tm.id = u.tempat_makan_id
          WHERE 1=1";

$params = [];

if ($daerah_filter) {
    $query .= " AND tm.daerah_id = ?";
    $params[] = $daerah_filter;
}

if ($kategori_filter) {
    $query .= " AND tm.id IN (SELECT tempat_makan_id FROM menu WHERE kategori_id = ?)";
    $params[] = $kategori_filter;
}

if ($search) {
    $query .= " AND (tm.nama_tempat LIKE ? OR tm.deskripsi LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " GROUP BY tm.id ORDER BY avg_rating DESC, tm.created_at DESC";

$stmt = $conn->prepare($query);
$stmt->execute($params);
$tempat_makan_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daerah list
$daerah_list = $conn->query("SELECT * FROM daerah ORDER BY nama_daerah")->fetchAll(PDO::FETCH_ASSOC);

// Get kategori list
$kategori_list = $conn->query("SELECT * FROM kategori_makanan")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tempat Makan Sorong - Rekomendasi Kuliner Terbaik</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-orange-50 to-red-50 min-h-screen">
    <!-- Navbar -->
    <nav class="bg-gradient-to-r from-orange-500 to-red-500 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                    <div>
                        <h1 class="text-2xl font-bold text-white">Tempat Makan Sorong</h1>
                        <p class="text-orange-100 text-sm">Rekomendasi Kuliner Terbaik</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <span class="text-white">Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
                        <?php if (isAdmin()): ?>
                            <a href="admin/dashboard.php" class="bg-white text-orange-600 px-4 py-2 rounded-lg font-semibold hover:bg-orange-100 transition">
                                Dashboard Admin
                            </a>
                        <?php endif; ?>
                        <a href="logout.php" class="bg-white text-red-600 px-4 py-2 rounded-lg font-semibold hover:bg-red-100 transition">
                            Logout
                        </a>
                    <?php else: ?>
                        <a href="login.php" class="bg-white text-orange-600 px-4 py-2 rounded-lg font-semibold hover:bg-orange-100 transition">
                            Login
                        </a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>
    <div class="container mx-auto px-4 py-8">
        <!-- Filter Section -->
        <div class="bg-white rounded-xl shadow-lg p-6 mb-8">
            <h2 class="text-2xl font-bold text-gray-800 mb-4 flex items-center">
                <svg class="w-6 h-6 mr-2 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 4a1 1 0 011-1h16a1 1 0 011 1v2.586a1 1 0 01-.293.707l-6.414 6.414a1 1 0 00-.293.707V17l-4 4v-6.586a1 1 0 00-.293-.707L3.293 7.293A1 1 0 013 6.586V4z"></path>
                </svg>
                Filter & Pencarian
            </h2>
            
            <form method="GET" class="grid grid-cols-1 md:grid-cols-4 gap-4">
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Cari Tempat</label>
                    <input type="text" name="search" value="<?= htmlspecialchars($search) ?>" 
                           placeholder="Nama tempat makan..."
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                </div>
                
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Daerah</label>
                    <select name="daerah" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option value="">Semua Daerah</option>
                        <?php foreach ($daerah_list as $daerah): ?>
                            <option value="<?= $daerah['id'] ?>" <?= $daerah_filter == $daerah['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($daerah['nama_daerah']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div>
                    <label class="block text-gray-700 font-semibold mb-2">Kategori</label>
                    <select name="kategori" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option value="">Semua Kategori</option>
                        <?php foreach ($kategori_list as $kategori): ?>
                            <option value="<?= $kategori['id'] ?>" <?= $kategori_filter == $kategori['id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($kategori['nama_kategori']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="flex items-end space-x-2">
                    <button type="submit" class="flex-1 bg-gradient-to-r from-orange-500 to-red-500 text-white px-6 py-2 rounded-lg font-semibold hover:from-orange-600 hover:to-red-600 transition">
                        Cari
                    </button>
                    <a href="index.php" class="bg-gray-200 text-gray-700 px-4 py-2 rounded-lg font-semibold hover:bg-gray-300 transition">
                        Reset
                    </a>
                </div>
            </form>
        </div>

        <!-- Tempat Makan List -->
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
            <?php if (count($tempat_makan_list) > 0): ?>
                <?php foreach ($tempat_makan_list as $tempat): ?>
                    <div class="bg-white rounded-xl shadow-lg overflow-hidden hover:shadow-2xl transition duration-300 transform hover:-translate-y-1">
                        <div class="h-48 overflow-hidden">
                            <?php if (!empty($tempat['foto'])): ?>
                                <img src="uploads/<?= htmlspecialchars($tempat['foto']) ?>" 
                                    class="w-full h-full object-cover" alt="<?= htmlspecialchars($tempat['nama_tempat']) ?>">
                            <?php else: ?>
                                <div class="w-full h-full bg-gradient-to-br from-orange-400 to-red-400 flex items-center justify-center">
                                    <svg class="w-24 h-24 text-white opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                            d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0
                                            0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                                    </svg>
                                </div>
                            <?php endif; ?>
                        </div>
                        
                        <div class="p-6">
                            <h3 class="text-xl font-bold text-gray-800 mb-2"><?= htmlspecialchars($tempat['nama_tempat']) ?></h3>
                            
                            <div class="flex items-center mb-3">
                                <svg class="w-5 h-5 text-yellow-500 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                </svg>
                                <span class="font-bold text-gray-800"><?= number_format($tempat['avg_rating'], 1) ?></span>
                                <span class="text-gray-500 ml-2">(<?= $tempat['jumlah_ulasan'] ?> ulasan)</span>
                            </div>
                            
                            <div class="flex items-center text-gray-600 mb-3">
                                <svg class="w-5 h-5 mr-2 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                </svg>
                                <span class="text-sm"><?= htmlspecialchars($tempat['nama_daerah']) ?></span>
                            </div>
                            
                            <p class="text-gray-600 text-sm mb-4 line-clamp-2"><?= htmlspecialchars(substr($tempat['deskripsi'], 0, 100)) ?>...</p>
                            
                            <a href="detail.php?id=<?= $tempat['id'] ?>" 
                               class="block w-full text-center bg-gradient-to-r from-orange-500 to-red-500 text-white px-4 py-2 rounded-lg font-semibold hover:from-orange-600 hover:to-red-600 transition">
                                Lihat Detail
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-span-full text-center py-12">
                    <svg class="w-24 h-24 mx-auto text-gray-400 mb-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.172 16.172a4 4 0 015.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <h3 class="text-xl font-bold text-gray-600">Tidak ada tempat makan ditemukan</h3>
                    <p class="text-gray-500">Coba ubah filter pencarian Anda</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>