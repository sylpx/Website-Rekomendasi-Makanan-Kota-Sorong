<?php
require_once '../config.php';
requireAdmin();

// Get statistics
$total_tempat = $conn->query("SELECT COUNT(*) FROM tempat_makan")->fetchColumn();
$total_user = $conn->query("SELECT COUNT(*) FROM users WHERE role='user'")->fetchColumn();
$total_ulasan = $conn->query("SELECT COUNT(*) FROM ulasan")->fetchColumn();

// Get tempat makan list
$stmt = $conn->query("SELECT tm.*, d.nama_daerah, u.nama_lengkap as created_by_name,
                      COALESCE(AVG(ul.rating), 0) as avg_rating,
                      COUNT(DISTINCT ul.id) as jumlah_ulasan
                      FROM tempat_makan tm
                      LEFT JOIN daerah d ON tm.daerah_id = d.id
                      LEFT JOIN users u ON tm.created_by = u.id
                      LEFT JOIN ulasan ul ON tm.id = ul.tempat_makan_id
                      GROUP BY tm.id
                      ORDER BY tm.created_at DESC");
$tempat_makan_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Handle delete
if (isset($_GET['delete'])) {
    $id = $_GET['delete'];
    $stmt = $conn->prepare("DELETE FROM tempat_makan WHERE id = ?");
    if ($stmt->execute([$id])) {
        header('Location: dashboard.php?success=deleted');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Tempat Makan Sorong</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-orange-50 to-red-50 min-h-screen">
    <!-- Navbar -->
    <nav class="bg-gradient-to-r from-orange-500 to-red-500 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <div class="flex items-center space-x-3">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                    <div>
                        <h1 class="text-2xl font-bold text-white">Dashboard Admin</h1>
                        <p class="text-orange-100 text-sm">Kelola Tempat Makan</p>
                    </div>
                </div>
                
                <div class="flex items-center space-x-4">
                    <a href="../index.php" class="bg-white text-orange-600 px-4 py-2 rounded-lg font-semibold hover:bg-orange-100 transition">
                        Lihat Website
                    </a>
                    <span class="text-white">Admin: <?= htmlspecialchars($_SESSION['nama_lengkap']) ?></span>
                    <a href="../logout.php" class="bg-white text-red-600 px-4 py-2 rounded-lg font-semibold hover:bg-red-100 transition">
                        Logout
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8">
        <!-- Statistics -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mb-8">
            <div class="bg-gradient-to-br from-orange-400 to-orange-500 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-orange-100 text-sm">Total Tempat Makan</p>
                        <h3 class="text-4xl font-bold mt-2"><?= $total_tempat ?></h3>
                    </div>
                    <svg class="w-16 h-16 text-orange-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 3h2l.4 2M7 13h10l4-8H5.4M7 13L5.4 5M7 13l-2.293 2.293c-.63.63-.184 1.707.707 1.707H17m0 0a2 2 0 100 4 2 2 0 000-4zm-8 2a2 2 0 11-4 0 2 2 0 014 0z"></path>
                    </svg>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-red-400 to-red-500 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-red-100 text-sm">Total User</p>
                        <h3 class="text-4xl font-bold mt-2"><?= $total_user ?></h3>
                    </div>
                    <svg class="w-16 h-16 text-red-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
            </div>
            
            <div class="bg-gradient-to-br from-yellow-400 to-yellow-500 rounded-xl shadow-lg p-6 text-white">
                <div class="flex items-center justify-between">
                    <div>
                        <p class="text-yellow-100 text-sm">Total Ulasan</p>
                        <h3 class="text-4xl font-bold mt-2"><?= $total_ulasan ?></h3>
                    </div>
                    <svg class="w-16 h-16 text-yellow-200" fill="currentColor" viewBox="0 0 20 20">
                        <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Action Button -->
        <div class="mb-6">
            <a href="tambah_tempat.php" 
               class="inline-flex items-center bg-gradient-to-r from-orange-500 to-red-500 text-white px-6 py-3 rounded-lg font-semibold hover:from-orange-600 hover:to-red-600 transition shadow-lg">
                <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path>
                </svg>
                Tambah Tempat Makan
            </a>
        </div>

        <?php if (isset($_GET['success'])): ?>
        <div class="bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded-lg mb-6">
            Data berhasil <?= $_GET['success'] === 'deleted' ? 'dihapus' : 'disimpan' ?>!
        </div>
        <?php endif; ?>

        <!-- Table -->
        <div class="bg-white rounded-xl shadow-lg overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gradient-to-r from-orange-500 to-red-500 text-white">
                        <tr>
                            <th class="px-6 py-4 text-left">No</th>
                            <th class="px-6 py-4 text-left">Nama Tempat</th>
                            <th class="px-6 py-4 text-left">Daerah</th>
                            <th class="px-6 py-4 text-left">Rating</th>
                            <th class="px-6 py-4 text-left">Ulasan</th>
                            <th class="px-6 py-4 text-left">Tanggal</th>
                            <th class="px-6 py-4 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200">
                        <?php if (count($tempat_makan_list) > 0): ?>
                            <?php foreach ($tempat_makan_list as $index => $tempat): ?>
                            <tr class="hover:bg-orange-50 transition">
                                <td class="px-6 py-4"><?= $index + 1 ?></td>
                                <td class="px-6 py-4 font-semibold text-gray-800"><?= htmlspecialchars($tempat['nama_tempat']) ?></td>
                                <td class="px-6 py-4 text-gray-600"><?= htmlspecialchars($tempat['nama_daerah']) ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex items-center">
                                        <svg class="w-5 h-5 text-yellow-500 mr-1" fill="currentColor" viewBox="0 0 20 20">
                                            <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z"></path>
                                        </svg>
                                        <span class="font-semibold"><?= number_format($tempat['avg_rating'], 1) ?></span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 text-gray-600"><?= $tempat['jumlah_ulasan'] ?></td>
                                <td class="px-6 py-4 text-gray-600"><?= date('d M Y', strtotime($tempat['created_at'])) ?></td>
                                <td class="px-6 py-4">
                                    <div class="flex justify-center space-x-2">
                                        <a href="../detail.php?id=<?= $tempat['id'] ?>" 
                                           class="bg-blue-500 text-white px-3 py-1 rounded hover:bg-blue-600 transition text-sm">
                                            Lihat
                                        </a>
                                        <a href="edit_tempat.php?id=<?= $tempat['id'] ?>" 
                                           class="bg-yellow-500 text-white px-3 py-1 rounded hover:bg-yellow-600 transition text-sm">
                                            Edit
                                        </a>
                                        <a href="?delete=<?= $tempat['id'] ?>" 
                                           onclick="return confirm('Yakin ingin menghapus?')"
                                           class="bg-red-500 text-white px-3 py-1 rounded hover:bg-red-600 transition text-sm">
                                            Hapus
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <tr>
                                <td colspan="7" class="px-6 py-8 text-center text-gray-500">
                                    Belum ada data tempat makan
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>