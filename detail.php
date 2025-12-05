<?php
require_once 'config.php';

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get tempat makan detail
$stmt = $conn->prepare("SELECT tm.*, d.nama_daerah, u.nama_lengkap as created_by_name,
                        COALESCE(AVG(ul.rating), 0) as avg_rating,
                        COUNT(DISTINCT ul.id) as jumlah_ulasan
                        FROM tempat_makan tm
                        LEFT JOIN daerah d ON tm.daerah_id = d.id
                        LEFT JOIN users u ON tm.created_by = u.id
                        LEFT JOIN ulasan ul ON tm.id = ul.tempat_makan_id
                        WHERE tm.id = ?
                        GROUP BY tm.id");
$stmt->execute([$id]);
$tempat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tempat) {
    header('Location: index.php');
    exit();
}

// Get menu
$stmt = $conn->prepare("SELECT m.*, k.nama_kategori 
                        FROM menu m
                        JOIN kategori_makanan k ON m.kategori_id = k.id
                        WHERE m.tempat_makan_id = ?
                        ORDER BY k.nama_kategori");
$stmt->execute([$id]);
$menu_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get ulasan
$stmt = $conn->prepare("SELECT u.*, us.nama_lengkap, us.username
                        FROM ulasan u
                        JOIN users us ON u.user_id = us.id
                        WHERE u.tempat_makan_id = ?
                        ORDER BY u.created_at DESC");
$stmt->execute([$id]);
$ulasan_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle submit ulasan
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isLoggedIn()) {
    $rating = $_POST['rating'];
    $komentar = $_POST['komentar'];
    
    // Cek apakah user sudah pernah review
    $stmt = $conn->prepare("SELECT id FROM ulasan WHERE tempat_makan_id = ? AND user_id = ?");
    $stmt->execute([$id, $_SESSION['user_id']]);
    
    if ($stmt->rowCount() > 0) {
        // Update ulasan
        $stmt = $conn->prepare("UPDATE ulasan SET rating = ?, komentar = ? WHERE tempat_makan_id = ? AND user_id = ?");
        if ($stmt->execute([$rating, $komentar, $id, $_SESSION['user_id']])) {
            $success = 'Ulasan berhasil diperbarui!';
            header("Refresh:0");
        }
    } else {
        // Insert ulasan baru
        $stmt = $conn->prepare("INSERT INTO ulasan (tempat_makan_id, user_id, rating, komentar) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$id, $_SESSION['user_id'], $rating, $komentar])) {
            $success = 'Ulasan berhasil ditambahkan!';
            header("Refresh:0");
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($tempat['nama_tempat']) ?> - Tempat Makan Sorong</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-orange-50 to-red-50 min-h-screen">
    <!-- Navbar -->
    <nav class="bg-gradient-to-r from-orange-500 to-red-500 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="index.php" class="flex items-center space-x-3">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <div>
                        <h1 class="text-2xl font-bold text-white">Kembali</h1>
                    </div>
                </a>
                
                <div class="flex items-center space-x-4">
                    <?php if (isLoggedIn()): ?>
                        <span class="text-white">Halo, <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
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
        <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
            <!-- Main Content -->
            <div class="lg:col-span-2 space-y-6">
                <!-- Detail Tempat Makan -->
                <div class="bg-white rounded-xl shadow-lg overflow-hidden">
                    <?php if ($tempat['foto']): ?>
                        <div class="h-64 overflow-hidden">
                            <img src="uploads/<?= htmlspecialchars($tempat['foto']) ?>" alt="<?= htmlspecialchars($tempat['nama_tempat']) ?>" 
                                 class="w-full h-full object-cover">
                        </div>
                    <?php else: ?>
                        <div class="h-64 bg-gradient-to-br from-orange-400 to-red-400 flex items-center justify-center">
                            <svg class="w-32 h-32 text-white opacity-50" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                            </svg>
                        </div>
                    <?php endif; ?>
                    
                    <div class="p-6">
                        <h1 class="text-3xl font-bold text-gray-800 mb-4"><?= htmlspecialchars($tempat['nama_tempat']) ?></h1>
                        
                        <div class="flex items-center mb-4">
                            <div class="flex items-center mr-6">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <svg class="w-6 h-6 <?= $i <= round($tempat['avg_rating']) ? 'text-yellow-500' : 'text-gray-300' ?>" fill="currentColor" viewBox="0 0 20 20">
                                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                    </svg>
                                <?php endfor; ?>
                                <span class="ml-2 text-xl font-bold text-gray-800"><?= number_format($tempat['avg_rating'], 1) ?></span>
                            </div>
                            <span class="text-gray-600">(<?= $tempat['jumlah_ulasan'] ?> ulasan)</span>
                        </div>
                        
                        <div class="flex items-center text-gray-700 mb-4">
                            <svg class="w-5 h-5 mr-2 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"></path>
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"></path>
                            </svg>
                            <span class="font-semibold"><?= htmlspecialchars($tempat['nama_daerah']) ?></span>
                        </div>
                        
                        <div class="mb-4">
                            <h3 class="text-lg font-bold text-gray-800 mb-2">Alamat</h3>
                            <p class="text-gray-700"><?= htmlspecialchars($tempat['alamat']) ?></p>
                        </div>
                        
                        <div>
                            <h3 class="text-lg font-bold text-gray-800 mb-2">Deskripsi</h3>
                            <p class="text-gray-700"><?= nl2br(htmlspecialchars($tempat['deskripsi'])) ?></p>
                        </div>
                    </div>
                </div>

                <!-- Menu -->
                <?php if (count($menu_list) > 0): ?>
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Menu</h2>
                    
                    <?php 
                    $grouped_menu = [];
                    foreach ($menu_list as $menu) {
                        $grouped_menu[$menu['nama_kategori']][] = $menu;
                    }
                    ?>
                    
                    <?php foreach ($grouped_menu as $kategori => $items): ?>
                        <div class="mb-4">
                            <h3 class="text-lg font-bold text-orange-600 mb-2"><?= htmlspecialchars($kategori) ?></h3>
                            <div class="space-y-2">
                                <?php foreach ($items as $item): ?>
                                    <div class="flex justify-between items-center p-3 bg-orange-50 rounded-lg">
                                        <span class="text-gray-800"><?= htmlspecialchars($item['nama_menu']) ?></span>
                                        <span class="font-bold text-orange-600">Rp <?= number_format($item['harga'], 0, ',', '.') ?></span>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <?php endif; ?>

                <!-- Form Ulasan -->
                <?php if (isLoggedIn()): ?>
                <div class="bg-white rounded-xl shadow-lg p-6">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Tulis Ulasan</h2>
                    
                    <?php if ($success): ?>
                    <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-4">
                        <?= $success ?>
                    </div>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <div class="mb-4">
                            <label class="block text-gray-700 font-semibold mb-2">Rating</label>
                            <div class="flex space-x-2">
                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                    <label class="cursor-pointer">
                                        <input type="radio" name="rating" value="<?= $i ?>" required class="hidden peer">
                                        <svg class="w-10 h-10 text-gray-300 peer-checked:text-yellow-500 hover:text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                        </svg>
                                    </label>
                                <?php endfor; ?>
                            </div>
                        </div>
                        
                        <div class="mb-4">
                            <label class="block text-gray-700 font-semibold mb-2">Komentar</label>
                            <textarea name="komentar" rows="4" required
                                      class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500"
                                      placeholder="Bagikan pengalaman Anda..."></textarea>
                        </div>
                        
                        <button type="submit" 
                                class="bg-gradient-to-r from-orange-500 to-red-500 text-white px-6 py-3 rounded-lg font-semibold hover:from-orange-600 hover:to-red-600 transition">
                            Kirim Ulasan
                        </button>
                    </form>
                </div>
                <?php else: ?>
                <div class="bg-orange-100 border border-orange-400 text-orange-700 px-4 py-3 rounded-lg">
                    <a href="login.php" class="font-semibold underline">Login</a> untuk memberikan ulasan
                </div>
                <?php endif; ?>
            </div>

            <!-- Sidebar Ulasan -->
            <div class="lg:col-span-1">
                <div class="bg-white rounded-xl shadow-lg p-6 sticky top-4">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4">Ulasan Pengguna</h2>
                    
                    <?php if (count($ulasan_list) > 0): ?>
                        <div class="space-y-4 max-h-[600px] overflow-y-auto">
                            <?php foreach ($ulasan_list as $ulasan): ?>
                                <div class="border-b border-gray-200 pb-4">
                                    <div class="flex items-center justify-between mb-2">
                                        <span class="font-bold text-gray-800"><?= htmlspecialchars($ulasan['nama_lengkap']) ?></span>
                                        <div class="flex items-center">
                                            <?php for ($i = 1; $i <= 5; $i++): ?>
                                                <svg class="w-4 h-4 <?= $i <= $ulasan['rating'] ? 'text-yellow-500' : 'text-gray-300' ?>" fill="currentColor" viewBox="0 0 20 20">
                                                    <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                                </svg>
                                            <?php endfor; ?>
                                        </div>
                                    </div>
                                    <p class="text-gray-600 text-sm"><?= nl2br(htmlspecialchars($ulasan['komentar'])) ?></p>
                                    <span class="text-xs text-gray-400 mt-1 block"><?= date('d M Y', strtotime($ulasan['created_at'])) ?></span>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-gray-500 text-center py-4">Belum ada ulasan</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</body>
</html>