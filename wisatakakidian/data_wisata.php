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

// Ambil data wisata, diurutkan dari ID terkecil (terlama) ke terbesar (terbaru)
$stmt = $pdo->query("SELECT * FROM wisata ORDER BY id_wisata ASC"); // Diubah dari 'created_at DESC' menjadi 'id_wisata ASC'
$data_wisata = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Proses tambah wisata
if (isset($_POST['tambah_wisata'])) {
    $nama_wisata = trim($_POST['nama_wisata']);
    $lokasi = trim($_POST['lokasi']);
    $deskripsi = trim($_POST['deskripsi']);
    $latitude = !empty($_POST['latitude']) ? $_POST['latitude'] : null;
    $longitude = !empty($_POST['longitude']) ? $_POST['longitude'] : null;

    $stmt = $pdo->prepare("INSERT INTO wisata (nama_wisata, lokasi, deskripsi, latitude, longitude) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$nama_wisata, $lokasi, $deskripsi, $latitude, $longitude]);

    header("Location: data_wisata.php");
    exit();
}

// Proses edit wisata
if (isset($_POST['edit_wisata'])) {
    $id = $_POST['id_wisata'];
    $nama = trim($_POST['edit_nama_wisata']);
    $lokasi = trim($_POST['edit_lokasi']);
    $deskripsi = trim($_POST['edit_deskripsi']);
    $latitude = !empty($_POST['edit_latitude']) ? $_POST['edit_latitude'] : null;
    $longitude = !empty($_POST['edit_longitude']) ? $_POST['edit_longitude'] : null;

    $stmt = $pdo->prepare("UPDATE wisata SET nama_wisata=?, lokasi=?, deskripsi=?, latitude=?, longitude=? WHERE id_wisata=?");
    $stmt->execute([$nama, $lokasi, $deskripsi, $latitude, $longitude, $id]);

    header("Location: data_wisata.php");
    exit();
}

// Proses hapus wisata
if (isset($_POST['hapus_wisata'])) {
    $id = $_POST['id_wisata'];
    $stmt = $pdo->prepare("DELETE FROM wisata WHERE id_wisata = ?");
    $stmt->execute([$id]);

    header("Location: data_wisata.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Wisata - Dashboard Admin</title>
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
            <li><a href="data_wisata.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🗺️</span> <span>Data Wisata</span></a></li>
            <li><a href="data_spot.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📍</span> <span>Data Spot</span></a></li>
            <li><a href="qr_code.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🔢</span> <span>QR Code</span></a></li>
            <li><a href="fasilitas.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🏪</span> <span>Fasilitas</span></a></li>
            <li><a href="galeri.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📸</span> <span>Galeri</span></a></li>
            <li><a href="ulasan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan</span></a></li>
            <li><a href="log_scan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📋</span> <span>Log Scan</span></a></li>
            <li><a href="data_pengguna.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👥</span> <span>Data Pengguna</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Data Objek Wisata</h2>
                <button onclick="openAddModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Tambah Wisata</button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-100">
                            <!-- Kolom ID diubah menjadi No Urut -->
                            <th class="py-3 px-4 border-b">No Urut</th>
                            <th class="py-3 px-4 border-b">Nama Wisata</th>
                            <th class="py-3 px-4 border-b">Lokasi</th>
                            <th class="py-3 px-4 border-b">Deskripsi</th>
                            <th class="py-3 px-4 border-b">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Inisialisasi nomor urut
                        $no_urut = 1;
                        foreach ($data_wisata as $row):
                        ?>
                        <tr class="hover:bg-gray-50">
                            <!-- Tampilkan nomor urut -->
                            <td class="py-3 px-4 border-b"><?php echo $no_urut; ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama_wisata']); ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['lokasi']); ?></td>
                            <td class="py-3 px-4 border-b"><?php echo substr(htmlspecialchars($row['deskripsi']), 0, 50) . '...'; ?></td>
                            <td class="py-3 px-4 border-b">
                                <button onclick="openEditModal(
                                    '<?php echo $row['id_wisata']; ?>', // Masih gunakan id_wisata asli untuk operasi edit/hapus
                                    '<?php echo addslashes($row['nama_wisata']); ?>',
                                    '<?php echo addslashes($row['lokasi']); ?>',
                                    '<?php echo addslashes($row['deskripsi']); ?>',
                                    '<?php echo $row['latitude']; ?>',
                                    '<?php echo $row['longitude']; ?>'
                                )" class="text-blue-600 hover:underline mr-2">Edit</button>
                                <button onclick="openDeleteModal('<?php echo $row['id_wisata']; ?>', '<?php echo addslashes($row['nama_wisata']); ?>')" class="text-red-600 hover:underline">Hapus</button>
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

<!-- Modal Tambah -->
<div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Tambah Objek Wisata</h3>
        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-700">Nama Wisata</label>
                <input type="text" name="nama_wisata" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Lokasi</label>
                <input type="text" name="lokasi" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Deskripsi</label>
                <textarea name="deskripsi" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700">Latitude</label>
                    <input type="number" step="any" name="latitude" class="w-full px-3 py-2 border border-gray-300 rounded">
                </div>
                <div>
                    <label class="block text-gray-700">Longitude</label>
                    <input type="number" step="any" name="longitude" class="w-full px-3 py-2 border border-gray-300 rounded">
                </div>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="tambah_wisata" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Edit Objek Wisata</h3>
        <form method="POST">
            <input type="hidden" name="id_wisata" id="editId"> <!-- Hidden input tetap pakai id_wisata -->
            <div class="mb-4">
                <label class="block text-gray-700">Nama Wisata</label>
                <input type="text" name="edit_nama_wisata" id="editNama" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Lokasi</label>
                <input type="text" name="edit_lokasi" id="editLokasi" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Deskripsi</label>
                <textarea name="edit_deskripsi" id="editDeskripsi" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="grid grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700">Latitude</label>
                    <input type="number" step="any" name="edit_latitude" id="editLatitude" class="w-full px-3 py-2 border border-gray-300 rounded">
                </div>
                <div>
                    <label class="block text-gray-700">Longitude</label>
                    <input type="number" step="any" name="edit_longitude" id="editLongitude" class="w-full px-3 py-2 border border-gray-300 rounded">
                </div>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="edit_wisata" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/3 p-6">
        <h3 class="text-xl font-bold mb-4">Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus wisata: <strong id="hapusNama"></strong>?</p>
        <form method="POST" class="mt-4">
            <input type="hidden" name="id_wisata" id="hapusId"> <!-- Hidden input tetap pakai id_wisata -->
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="hapus_wisata" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openAddModal() {
        document.getElementById('addModal').classList.remove('hidden');
    }
    function closeAddModal() {
        document.getElementById('addModal').classList.add('hidden');
    }

    function openEditModal(id, nama, lokasi, deskripsi, lat, lng) {
        document.getElementById('editId').value = id;
        document.getElementById('editNama').value = nama;
        document.getElementById('editLokasi').value = lokasi;
        document.getElementById('editDeskripsi').value = deskripsi;
        document.getElementById('editLatitude').value = lat || '';
        document.getElementById('editLongitude').value = lng || '';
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