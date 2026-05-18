<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    header("Location: index.php");
    exit();
}

// Konfigurasi Database
$host = "localhost";
$dbname = "db_wisata";
$username_db = "root";
$password_db = "";

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname", $username_db, $password_db);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Koneksi gagal: " . $e->getMessage());
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

// Ambil data pengguna (users), diurutkan dari ID terkecil (terlama) ke terbesar (terbaru)
$stmt = $pdo->query("
    SELECT id, nama, email, role, created_at 
    FROM users 
    ORDER BY id ASC -- Diubah dari 'created_at DESC' menjadi 'id ASC'
");
$data_pengguna = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses edit user
if (isset($_POST['edit_user'])) {
    $id = $_POST['id_user'];
    $nama = trim($_POST['edit_nama']);
    $email = trim($_POST['edit_email']);
    $role = $_POST['edit_role'];

    $stmt = $pdo->prepare("UPDATE users SET nama=?, email=?, role=? WHERE id=?");
    $stmt->execute([$nama, $email, $role, $id]);

    header("Location: data_pengguna.php");
    exit();
}

// Proses hapus user
if (isset($_POST['hapus_user'])) {
    $id = $_POST['id_user'];

    // Cegah admin menghapus dirinya sendiri
    if ($id == $_SESSION['user_id']) {
        die("Anda tidak bisa menghapus akun sendiri.");
    }

    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ?");
    $stmt->execute([$id]);

    header("Location: data_pengguna.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Pengguna - Dashboard Admin</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<!-- Top Bar -->
<div class="sticky top-0 z-10 bg-white border-b border-gray-300 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-14">
            <div class="flex items-center">
                <span class="text-xl font-bold text-blue-600">Kaki Dian</span>
            </div>
            <div class="flex items-center space-x-4">
                <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center text-white font-bold">A</div>
                <span class="hidden md:block text-sm font-medium text-gray-700"><?php echo htmlspecialchars($_SESSION['nama']); ?></span>
                <a href="?logout" class="ml-2 text-sm bg-red-500 text-white px-3 py-1 rounded-full hover:bg-red-600">Keluar</a>
            </div>
        </div>
    </div>
</div>

<div class="flex max-w-7xl mx-auto">
    <!-- Sidebar -->
    <aside class="w-60 min-h-screen bg-white border-r border-gray-300 pt-4">
        <ul class="space-y-1 px-4">
            <li><a href="dashboard_admin.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🏠</span> <span>Dashboard</span></a></li>
            <li><a href="data_wisata.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🗺️</span> <span>Data Wisata</span></a></li>
            <li><a href="data_spot.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📍</span> <span>Data Spot</span></a></li>
            <li><a href="qr_code.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🔢</span> <span>QR Code</span></a></li>
            <li><a href="fasilitas.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🏪</span> <span>Fasilitas</span></a></li>
            <li><a href="galeri.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📸</span> <span>Galeri</span></a></li>
            <li><a href="ulasan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan</span></a></li>
            <li><a href="log_scan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📋</span> <span>Log Scan</span></a></li>
            <li><a href="data_pengguna.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>👥</span> <span>Data Pengguna</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Data Pengguna Terdaftar</h2>
                <span class="text-gray-500">Total: <?php echo count($data_pengguna); ?> pengguna</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-100">
                            <!-- Kolom ID diubah menjadi No Urut -->
                            <th class="py-3 px-4 border-b">No Urut</th>
                            <th class="py-3 px-4 border-b">Nama</th>
                            <th class="py-3 px-4 border-b">Email</th>
                            <th class="py-3 px-4 border-b">Role</th>
                            <th class="py-3 px-4 border-b">Tanggal Daftar</th>
                            <th class="py-3 px-4 border-b">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Inisialisasi nomor urut
                        $no_urut = 1;
                        foreach ($data_pengguna as $row):
                        ?>
                        <tr class="hover:bg-gray-50">
                            <!-- Tampilkan nomor urut -->
                            <td class="py-3 px-4 border-b"><?php echo $no_urut; ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama']); ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['email']); ?></td>
                            <td class="py-3 px-4 border-b">
                                <span class="px-2 py-1 rounded-full text-xs font-medium
                                    <?php echo $row['role'] === 'admin' ? 'bg-red-100 text-red-800' : 'bg-blue-100 text-blue-800'; ?>">
                                    <?php echo ucfirst($row['role']); ?>
                                </span>
                            </td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td class="py-3 px-4 border-b">
                                <button onclick="openEditModal(
                                    '<?php echo $row['id']; ?>', // Masih gunakan id asli untuk operasi edit/hapus
                                    '<?php echo addslashes($row['nama']); ?>',
                                    '<?php echo addslashes($row['email']); ?>',
                                    '<?php echo $row['role']; ?>'
                                )" class="text-blue-600 hover:underline mr-2">Edit</button>
                                <button onclick="openDeleteModal('<?php echo $row['id']; ?>', '<?php echo addslashes($row['nama']); ?>')" class="text-red-600 hover:underline">Hapus</button>
                            </td>
                        </tr>
                        <?php
                        $no_urut++; // Naikkan nomor urut untuk baris berikutnya
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

<!-- Modal Edit -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Edit Pengguna</h3>
        <form method="POST">
            <input type="hidden" name="id_user" id="editId"> <!-- Hidden input tetap pakai id -->
            <div class="mb-4">
                <label class="block text-gray-700">Nama</label>
                <input type="text" name="edit_nama" id="editNama" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Email</label>
                <input type="email" name="edit_email" id="editEmail" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Role</label>
                <select name="edit_role" id="editRole" required class="w-full px-3 py-2 border border-gray-300 rounded">
                    <option value="wisatawan">Wisatawan</option>
                    <option value="admin">Admin</option>
                </select>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="edit_user" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/3 p-6">
        <h3 class="text-xl font-bold mb-4">Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus pengguna: <strong id="hapusNama"></strong>?<br>
        <small class="text-red-500">Operasi ini tidak bisa dibatalkan.</small></p>
        <form method="POST" class="mt-4">
            <input type="hidden" name="id_user" id="hapusId"> <!-- Hidden input tetap pakai id -->
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="hapus_user" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(id, nama, email, role) {
        document.getElementById('editId').value = id;
        document.getElementById('editNama').value = nama;
        document.getElementById('editEmail').value = email;
        document.getElementById('editRole').value = role;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    function openDeleteModal(id, nama) {
        document.getElementById('hapusId').value = id;
        document.getElementById('hapusNama').textContent = nama;
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }
</script>

</body>
</html>