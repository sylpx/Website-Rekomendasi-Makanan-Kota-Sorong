<?php
require_once '../config.php';
requireAdmin();

$id = isset($_GET['id']) ? $_GET['id'] : 0;

// Get tempat makan data
$stmt = $conn->prepare("SELECT * FROM tempat_makan WHERE id = ?");
$stmt->execute([$id]);
$tempat = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$tempat) {
    header('Location: dashboard.php');
    exit();
}

// Get menu
$stmt = $conn->prepare("SELECT * FROM menu WHERE tempat_makan_id = ?");
$stmt->execute([$id]);
$menu_list = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get daerah and kategori
$daerah_list = $conn->query("SELECT * FROM daerah ORDER BY nama_daerah")->fetchAll(PDO::FETCH_ASSOC);
$kategori_list = $conn->query("SELECT * FROM kategori_makanan")->fetchAll(PDO::FETCH_ASSOC);

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama_tempat = $_POST['nama_tempat'];
    $deskripsi = $_POST['deskripsi'];
    $alamat = $_POST['alamat'];
    $daerah_id = $_POST['daerah_id'];
    
    // Handle upload gambar
    $foto = $tempat['foto']; // Keep old photo by default
    
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === 0) {
        $allowed = ['jpg', 'jpeg', 'png', 'gif'];
        $filename = $_FILES['foto']['name'];
        $filetype = pathinfo($filename, PATHINFO_EXTENSION);
        
        if (in_array(strtolower($filetype), $allowed)) {
            $newname = 'tempat_' . time() . '.' . $filetype;
            $upload_path = '../uploads/' . $newname;
            
            if (move_uploaded_file($_FILES['foto']['tmp_name'], $upload_path)) {
                // Delete old photo if exists
                if ($tempat['foto'] && file_exists('../uploads/' . $tempat['foto'])) {
                    unlink('../uploads/' . $tempat['foto']);
                }
                $foto = $newname;
            } else {
                $error = 'Gagal upload gambar!';
            }
        } else {
            $error = 'Format gambar tidak valid! Gunakan JPG, JPEG, PNG, atau GIF.';
        }
    }
    
    if (!$error) {
        try {
            $conn->beginTransaction();
            
            // Update tempat makan
            $stmt = $conn->prepare("UPDATE tempat_makan SET nama_tempat = ?, deskripsi = ?, alamat = ?, daerah_id = ?, foto = ? WHERE id = ?");
            $stmt->execute([$nama_tempat, $deskripsi, $alamat, $daerah_id, $foto, $id]);
            
            // Delete old menu
            $stmt = $conn->prepare("DELETE FROM menu WHERE tempat_makan_id = ?");
            $stmt->execute([$id]);
            
            // Insert new menu
            if (isset($_POST['menu_nama']) && is_array($_POST['menu_nama'])) {
                $stmt = $conn->prepare("INSERT INTO menu (tempat_makan_id, kategori_id, nama_menu, harga) VALUES (?, ?, ?, ?)");
                
                foreach ($_POST['menu_nama'] as $index => $nama_menu) {
                    if (!empty($nama_menu) && !empty($_POST['menu_kategori'][$index]) && !empty($_POST['menu_harga'][$index])) {
                        $stmt->execute([
                            $id,
                            $_POST['menu_kategori'][$index],
                            $nama_menu,
                            $_POST['menu_harga'][$index]
                        ]);
                    }
                }
            }
            
            $conn->commit();
            header('Location: dashboard.php?success=updated');
            exit();
            
        } catch (Exception $e) {
            $conn->rollBack();
            $error = 'Gagal menyimpan data: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Tempat Makan - Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gradient-to-br from-orange-50 to-red-50 min-h-screen">
    <!-- Navbar -->
    <nav class="bg-gradient-to-r from-orange-500 to-red-500 shadow-lg">
        <div class="container mx-auto px-4 py-4">
            <div class="flex justify-between items-center">
                <a href="dashboard.php" class="flex items-center space-x-3">
                    <svg class="w-10 h-10 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
                    </svg>
                    <div>
                        <h1 class="text-2xl font-bold text-white">Edit Tempat Makan</h1>
                    </div>
                </a>
                
                <a href="../logout.php" class="bg-white text-red-600 px-4 py-2 rounded-lg font-semibold hover:bg-red-100 transition">
                    Logout
                </a>
            </div>
        </div>
    </nav>

    <div class="container mx-auto px-4 py-8 max-w-4xl">
        <div class="bg-white rounded-xl shadow-lg p-8">
            <?php if ($error): ?>
            <div class="bg-red-100 border border-red-400 text-red-700 px-4 py-3 rounded-lg mb-6">
                <?= $error ?>
            </div>
            <?php endif; ?>
            
            <form method="POST" enctype="multipart/form-data" id="formEdit">
                <!-- Informasi Dasar -->
                <div class="mb-8">
                    <h2 class="text-2xl font-bold text-gray-800 mb-4 pb-2 border-b-2 border-orange-500">
                        Informasi Dasar
                    </h2>
                    
                    <div class="space-y-4">
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Nama Tempat Makan *</label>
                            <input type="text" name="nama_tempat" required 
                                   value="<?= htmlspecialchars($tempat['nama_tempat']) ?>"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Foto Tempat Makan</label>
                            
                            <?php if ($tempat['foto']): ?>
                            <div class="mb-3">
                                <p class="text-sm font-semibold text-gray-700 mb-2">Foto Saat Ini:</p>
                                <img src="../uploads/<?= htmlspecialchars($tempat['foto']) ?>" alt="Current" 
                                     class="w-full max-w-md h-64 object-cover rounded-lg border-2 border-orange-300">
                            </div>
                            <?php endif; ?>
                            
                            <input type="file" name="foto" accept="image/*" onchange="previewImage(event)"
                                   class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                            <p class="text-sm text-gray-500 mt-1">Upload gambar baru jika ingin mengganti. Format: JPG, JPEG, PNG, GIF (Max 5MB)</p>
                            
                            <!-- Preview Image -->
                            <div id="imagePreview" class="mt-4 hidden">
                                <p class="text-sm font-semibold text-gray-700 mb-2">Preview Gambar Baru:</p>
                                <img id="preview" src="" alt="Preview" class="w-full max-w-md h-64 object-cover rounded-lg border-2 border-green-300">
                            </div>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Daerah *</label>
                            <select name="daerah_id" required 
                                    class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                <option value="">Pilih Daerah</option>
                                <?php foreach ($daerah_list as $daerah): ?>
                                    <option value="<?= $daerah['id'] ?>" <?= $tempat['daerah_id'] == $daerah['id'] ? 'selected' : '' ?>>
                                        <?= htmlspecialchars($daerah['nama_daerah']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Alamat Lengkap *</label>
                            <textarea name="alamat" rows="3" required 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500"><?= htmlspecialchars($tempat['alamat']) ?></textarea>
                        </div>
                        
                        <div>
                            <label class="block text-gray-700 font-semibold mb-2">Deskripsi *</label>
                            <textarea name="deskripsi" rows="5" required 
                                      class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500"><?= htmlspecialchars($tempat['deskripsi']) ?></textarea>
                        </div>
                    </div>
                </div>

                <!-- Menu -->
                <div class="mb-8">
                    <div class="flex justify-between items-center mb-4 pb-2 border-b-2 border-orange-500">
                        <h2 class="text-2xl font-bold text-gray-800">Menu</h2>
                        <button type="button" onclick="tambahMenu()" 
                                class="bg-orange-500 text-white px-4 py-2 rounded-lg font-semibold hover:bg-orange-600 transition text-sm">
                            + Tambah Menu
                        </button>
                    </div>
                    
                    <div id="menuContainer" class="space-y-4">
                        <?php if (count($menu_list) > 0): ?>
                            <?php foreach ($menu_list as $menu): ?>
                                <div class="menu-item grid grid-cols-12 gap-3 items-end">
                                    <div class="col-span-5">
                                        <label class="block text-gray-700 font-semibold mb-2">Nama Menu</label>
                                        <input type="text" name="menu_nama[]" 
                                               value="<?= htmlspecialchars($menu['nama_menu']) ?>"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                    </div>
                                    
                                    <div class="col-span-3">
                                        <label class="block text-gray-700 font-semibold mb-2">Kategori</label>
                                        <select name="menu_kategori[]" 
                                                class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                            <option value="">Pilih</option>
                                            <?php foreach ($kategori_list as $kategori): ?>
                                                <option value="<?= $kategori['id'] ?>" <?= $menu['kategori_id'] == $kategori['id'] ? 'selected' : '' ?>>
                                                    <?= htmlspecialchars($kategori['nama_kategori']) ?>
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                    
                                    <div class="col-span-3">
                                        <label class="block text-gray-700 font-semibold mb-2">Harga (Rp)</label>
                                        <input type="number" name="menu_harga[]" 
                                               value="<?= $menu['harga'] ?>"
                                               class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                    </div>
                                    
                                    <div class="col-span-1">
                                        <button type="button" onclick="hapusMenu(this)" 
                                                class="w-full bg-red-500 text-white px-3 py-2 rounded-lg hover:bg-red-600 transition">
                                            ✕
                                        </button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        <?php else: ?>
                            <div class="menu-item grid grid-cols-12 gap-3 items-end">
                                <div class="col-span-5">
                                    <label class="block text-gray-700 font-semibold mb-2">Nama Menu</label>
                                    <input type="text" name="menu_nama[]" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                
                                <div class="col-span-3">
                                    <label class="block text-gray-700 font-semibold mb-2">Kategori</label>
                                    <select name="menu_kategori[]" 
                                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                        <option value="">Pilih</option>
                                        <?php foreach ($kategori_list as $kategori): ?>
                                            <option value="<?= $kategori['id'] ?>"><?= htmlspecialchars($kategori['nama_kategori']) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="col-span-3">
                                    <label class="block text-gray-700 font-semibold mb-2">Harga (Rp)</label>
                                    <input type="number" name="menu_harga[]" 
                                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                                </div>
                                
                                <div class="col-span-1">
                                    <button type="button" onclick="hapusMenu(this)" 
                                            class="w-full bg-red-500 text-white px-3 py-2 rounded-lg hover:bg-red-600 transition">
                                        ✕
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- Submit Button -->
                <div class="flex justify-end space-x-4">
                    <a href="dashboard.php" 
                       class="bg-gray-300 text-gray-700 px-6 py-3 rounded-lg font-semibold hover:bg-gray-400 transition">
                        Batal
                    </a>
                    <button type="submit" 
                            class="bg-gradient-to-r from-orange-500 to-red-500 text-white px-8 py-3 rounded-lg font-semibold hover:from-orange-600 hover:to-red-600 transition shadow-lg">
                        Simpan Perubahan
                    </button>
                </div>
            </form>
        </div>
    </div>

    <script>
        const kategoriOptions = `<?php foreach ($kategori_list as $kategori): ?><option value="<?= $kategori['id'] ?>"><?= htmlspecialchars($kategori['nama_kategori']) ?></option><?php endforeach; ?>`;
        
        function previewImage(event) {
            const reader = new FileReader();
            reader.onload = function() {
                const preview = document.getElementById('preview');
                const previewContainer = document.getElementById('imagePreview');
                preview.src = reader.result;
                previewContainer.classList.remove('hidden');
            }
            reader.readAsDataURL(event.target.files[0]);
        }
        
        function tambahMenu() {
            const container = document.getElementById('menuContainer');
            const menuItem = document.createElement('div');
            menuItem.className = 'menu-item grid grid-cols-12 gap-3 items-end';
            menuItem.innerHTML = `
                <div class="col-span-5">
                    <label class="block text-gray-700 font-semibold mb-2">Nama Menu</label>
                    <input type="text" name="menu_nama[]" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="Contoh: Nasi Goreng">
                </div>
                
                <div class="col-span-3">
                    <label class="block text-gray-700 font-semibold mb-2">Kategori</label>
                    <select name="menu_kategori[]" 
                            class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500">
                        <option value="">Pilih</option>
                        ${kategoriOptions}
                    </select>
                </div>
                
                <div class="col-span-3">
                    <label class="block text-gray-700 font-semibold mb-2">Harga (Rp)</label>
                    <input type="number" name="menu_harga[]" 
                           class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:outline-none focus:ring-2 focus:ring-orange-500"
                           placeholder="15000">
                </div>
                
                <div class="col-span-1">
                    <button type="button" onclick="hapusMenu(this)" 
                            class="w-full bg-red-500 text-white px-3 py-2 rounded-lg hover:bg-red-600 transition">
                        ✕
                    </button>
                </div>
            `;
            container.appendChild(menuItem);
        }
        
        function hapusMenu(btn) {
            const menuItems = document.querySelectorAll('.menu-item');
            if (menuItems.length > 1) {
                btn.closest('.menu-item').remove();
            } else {
                alert('Minimal harus ada 1 menu!');
            }
        }
    </script>
</body>
</html>