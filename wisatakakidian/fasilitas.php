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

// Ambil data fasilitas + nama wisata, diurutkan dari ID terkecil (terlama) ke terbesar (terbaru)
$stmt = $pdo->query("
    SELECT f.*, w.nama_wisata 
    FROM fasilitas f 
    LEFT JOIN wisata w ON f.id_wisata = w.id_wisata 
    ORDER BY f.id_fasilitas ASC -- Diubah dari 'id_fasilitas DESC' menjadi 'ASC'
");
$data_fasilitas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data wisata untuk dropdown
$stmt_wisata = $pdo->query("SELECT id_wisata, nama_wisata FROM wisata ORDER BY nama_wisata");
$data_wisata = $stmt_wisata->fetchAll(PDO::FETCH_ASSOC);

// Proses tambah fasilitas
if (isset($_POST['tambah_fasilitas'])) {
    $id_wisata = $_POST['id_wisata'];
    $nama_fasilitas = trim($_POST['nama_fasilitas']);
    $keterangan = trim($_POST['keterangan']);

    $stmt = $pdo->prepare("INSERT INTO fasilitas (id_wisata, nama_fasilitas, keterangan) VALUES (?, ?, ?)");
    $stmt->execute([$id_wisata, $nama_fasilitas, $keterangan]);

    header("Location: fasilitas.php");
    exit();
}

// Proses edit fasilitas
if (isset($_POST['edit_fasilitas'])) {
    $id = $_POST['id_fasilitas'];
    $id_wisata = $_POST['edit_id_wisata'];
    $nama = trim($_POST['edit_nama_fasilitas']);
    $keterangan = trim($_POST['edit_keterangan']);

    $stmt = $pdo->prepare("UPDATE fasilitas SET id_wisata=?, nama_fasilitas=?, keterangan=? WHERE id_fasilitas=?");
    $stmt->execute([$id_wisata, $nama, $keterangan, $id]);

    header("Location: fasilitas.php");
    exit();
}

// Proses hapus fasilitas
if (isset($_POST['hapus_fasilitas'])) {
    $id = $_POST['id_fasilitas'];
    $stmt = $pdo->prepare("DELETE FROM fasilitas WHERE id_fasilitas = ?");
    $stmt->execute([$id]);

    header("Location: fasilitas.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Fasilitas - Dashboard Admin</title>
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
            <li><a href="fasilitas.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🏪</span> <span>Fasilitas</span></a></li>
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
                <h2 class="text-2xl font-bold">Data Fasilitas Wisata</h2>
                <button onclick="openAddModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Tambah Fasilitas</button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-100">
                            <!-- Kolom ID diubah menjadi No Urut -->
                            <th class="py-3 px-4 border-b">No Urut</th>
                            <th class="py-3 px-4 border-b">Nama Fasilitas</th>
                            <th class="py-3 px-4 border-b">Objek Wisata</th>
                            <th class="py-3 px-4 border-b">Keterangan</th>
                            <th class="py-3 px-4 border-b">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Inisialisasi nomor urut
                        $no_urut = 1;
                        foreach ($data_fasilitas as $row):
                        ?>
                        <tr class="hover:bg-gray-50">
                            <!-- Tampilkan nomor urut -->
                            <td class="py-3 px-4 border-b"><?php echo $no_urut; ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama_fasilitas']); ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama_wisata'] ?? '-'); ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['keterangan'] ?? '-'); ?></td>
                            <td class="py-3 px-4 border-b">
                                <button onclick="openEditModal(
                                    '<?php echo $row['id_fasilitas']; ?>', // Masih gunakan id_fasilitas asli untuk operasi edit/hapus
                                    '<?php echo $row['id_wisata']; ?>',
                                    '<?php echo addslashes($row['nama_fasilitas']); ?>',
                                    '<?php echo addslashes($row['keterangan']); ?>'
                                )" class="text-blue-600 hover:underline mr-2">Edit</button>
                                <button onclick="openDeleteModal('<?php echo $row['id_fasilitas']; ?>', '<?php echo addslashes($row['nama_fasilitas']); ?>')" class="text-red-600 hover:underline">Hapus</button>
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
        <h3 class="text-xl font-bold mb-4">Tambah Fasilitas</h3>
        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-700">Objek Wisata</label>
                <select name="id_wisata" required class="w-full px-3 py-2 border border-gray-300 rounded">
                    <option value="">Pilih Objek Wisata</option>
                    <?php foreach ($data_wisata as $wisata): ?>
                        <option value="<?php echo $wisata['id_wisata']; ?>">
                            <?php echo htmlspecialchars($wisata['nama_wisata']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Nama Fasilitas</label>
                <input type="text" name="nama_fasilitas" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Keterangan</label>
                <textarea name="keterangan" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="tambah_fasilitas" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Edit Fasilitas</h3>
        <form method="POST">
            <input type="hidden" name="id_fasilitas" id="editId"> <!-- Hidden input tetap pakai id_fasilitas -->
            <div class="mb-4">
                <label class="block text-gray-700">Objek Wisata</label>
                <select name="edit_id_wisata" id="editIdWisata" required class="w-full px-3 py-2 border border-gray-300 rounded">
                    <option value="">Pilih Objek Wisata</option>
                    <?php foreach ($data_wisata as $wisata): ?>
                        <option value="<?php echo $wisata['id_wisata']; ?>">
                            <?php echo htmlspecialchars($wisata['nama_wisata']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Nama Fasilitas</label>
                <input type="text" name="edit_nama_fasilitas" id="editNama" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Keterangan</label>
                <textarea name="edit_keterangan" id="editKeterangan" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="edit_fasilitas" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/3 p-6">
        <h3 class="text-xl font-bold mb-4">Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus fasilitas: <strong id="hapusNama"></strong>?</p>
        <form method="POST" class="mt-4">
            <input type="hidden" name="id_fasilitas" id="hapusId"> <!-- Hidden input tetap pakai id_fasilitas -->
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="hapus_fasilitas" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Hapus</button>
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

    function openEditModal(id, id_wisata, nama, keterangan) {
        document.getElementById('editId').value = id;
        document.getElementById('editIdWisata').value = id_wisata;
        document.getElementById('editNama').value = nama;
        document.getElementById('editKeterangan').value = keterangan;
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