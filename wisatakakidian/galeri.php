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

// Ambil data galeri + nama wisata + nama spot
$stmt = $pdo->query("
    SELECT g.*, w.nama_wisata, s.nama_spot 
    FROM galeri g 
    LEFT JOIN wisata w ON g.id_wisata = w.id_wisata 
    LEFT JOIN spot_wisata s ON g.id_spot = s.id_spot 
    ORDER BY g.id_galeri DESC
");
$data_galeri = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data wisata untuk dropdown
$stmt_wisata = $pdo->query("SELECT id_wisata, nama_wisata FROM wisata ORDER BY nama_wisata");
$data_wisata = $stmt_wisata->fetchAll(PDO::FETCH_ASSOC);

// Direktori upload gambar
$direktori_upload = __DIR__ . '/uploads/';
if (!is_dir($direktori_upload)) {
    mkdir($direktori_upload, 0755, true);
}

// Proses tambah galeri
if (isset($_POST['tambah_galeri'])) {
    $id_wisata = $_POST['id_wisata'] ?: null;
    $id_spot = $_POST['id_spot'] ?: null;
    $keterangan = trim($_POST['keterangan']);

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $nama_file = $_FILES['foto']['name'];
        $tmp_file = $_FILES['foto']['tmp_name'];
        $file_ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $file_baru = uniqid() . '_' . time() . '.' . $file_ext;
        $upload_path = $direktori_upload . $file_baru;

        if (move_uploaded_file($tmp_file, $upload_path)) {
            $stmt = $pdo->prepare("INSERT INTO galeri (id_wisata, id_spot, foto, keterangan) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id_wisata, $id_spot, $file_baru, $keterangan]);
        }
    }

    header("Location: galeri.php");
    exit();
}

// Proses edit galeri
if (isset($_POST['edit_galeri'])) {
    $id = $_POST['id_galeri'];
    $id_wisata = $_POST['edit_id_wisata'] ?: null;
    $id_spot = $_POST['edit_id_spot'] ?: null;
    $keterangan = trim($_POST['edit_keterangan']);

    // Cek apakah upload gambar baru
    if (isset($_FILES['edit_foto']) && $_FILES['edit_foto']['error'] === UPLOAD_ERR_OK) {
        $lama = $pdo->query("SELECT foto FROM galeri WHERE id_galeri = $id")->fetchColumn();
        if ($lama && file_exists($direktori_upload . $lama)) {
            unlink($direktori_upload . $lama); // Hapus file lama
        }

        $nama_file = $_FILES['edit_foto']['name'];
        $tmp_file = $_FILES['edit_foto']['tmp_name'];
        $file_ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
        $file_baru = uniqid() . '_' . time() . '.' . $file_ext;
        $upload_path = $direktori_upload . $file_baru;

        if (move_uploaded_file($tmp_file, $upload_path)) {
            $stmt = $pdo->prepare("UPDATE galeri SET id_wisata=?, id_spot=?, foto=?, keterangan=? WHERE id_galeri=?");
            $stmt->execute([$id_wisata, $id_spot, $file_baru, $keterangan, $id]);
        }
    } else {
        $stmt = $pdo->prepare("UPDATE galeri SET id_wisata=?, id_spot=?, keterangan=? WHERE id_galeri=?");
        $stmt->execute([$id_wisata, $id_spot, $keterangan, $id]);
    }

    header("Location: galeri.php");
    exit();
}

// Proses hapus galeri
if (isset($_POST['hapus_galeri'])) {
    $id = $_POST['id_galeri'];
    $lama = $pdo->query("SELECT foto FROM galeri WHERE id_galeri = $id")->fetchColumn();
    if ($lama && file_exists($direktori_upload . $lama)) {
        unlink($direktori_upload . $lama); // Hapus file dari server
    }

    $stmt = $pdo->prepare("DELETE FROM galeri WHERE id_galeri = ?");
    $stmt->execute([$id]);

    header("Location: galeri.php");
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Data Galeri - Dashboard Admin</title>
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
            <li><a href="galeri.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>📸</span> <span>Galeri</span></a></li>
            <li><a href="ulasan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan</span></a></li>
            <li><a href="log_scan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>📋</span> <span>Log Scan</span></a></li>
            <li><a href="data_pengguna.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👥</span> <span>Data Pengguna</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Data Galeri Wisata</h2>
                <button onclick="openAddModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Tambah Foto</button>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6">
                <?php foreach ($data_galeri as $row): ?>
                <div class="border rounded-lg p-4 shadow-sm">
                    <img src="uploads/<?php echo htmlspecialchars($row['foto']); ?>" alt="Galeri" class="w-full h-40 object-cover rounded">
                    <div class="mt-3">
                        <h4 class="font-semibold"><?php echo htmlspecialchars($row['nama_wisata'] ?? 'Umum'); ?></h4>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($row['nama_spot'] ?? 'Spot Umum'); ?></p>
                        <p class="text-xs text-gray-500"><?php echo htmlspecialchars($row['keterangan'] ?? '-'); ?></p>
                        <div class="mt-3 flex space-x-2">
                            <button onclick="openEditModal(
                                '<?php echo $row['id_galeri']; ?>',
                                '<?php echo $row['id_wisata'] ?? ""; ?>',
                                '<?php echo $row['id_spot'] ?? ""; ?>',
                                '<?php echo addslashes($row['keterangan']); ?>'
                            )" class="text-blue-600 hover:underline text-sm">Edit</button>
                            <button onclick="openDeleteModal('<?php echo $row['id_galeri']; ?>', '<?php echo addslashes($row['keterangan']); ?>')" class="text-red-600 hover:underline text-sm">Hapus</button>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal Tambah -->
<div id="addModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Tambah Foto Galeri</h3>
        <form method="POST" enctype="multipart/form-data">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700">Objek Wisata</label>
                    <select name="id_wisata" id="wisataSelect" class="w-full px-3 py-2 border border-gray-300 rounded">
                        <option value="">(Semua Tempat)</option>
                        <?php foreach ($data_wisata as $wisata): ?>
                            <option value="<?php echo $wisata['id_wisata']; ?>">
                                <?php echo htmlspecialchars($wisata['nama_wisata']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700">Spot Wisata</label>
                    <select name="id_spot" id="spotSelect" class="w-full px-3 py-2 border border-gray-300 rounded">
                        <option value="">(Semua Spot)</option>
                    </select>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Upload Foto</label>
                <input type="file" name="foto" accept="image/*" required class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Keterangan</label>
                <textarea name="keterangan" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="tambah_galeri" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Edit Foto Galeri</h3>
        <form method="POST" enctype="multipart/form-data">
            <input type="hidden" name="id_galeri" id="editId">
            <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                <div>
                    <label class="block text-gray-700">Objek Wisata</label>
                    <select name="edit_id_wisata" id="editWisataSelect" class="w-full px-3 py-2 border border-gray-300 rounded">
                        <option value="">(Semua Tempat)</option>
                        <?php foreach ($data_wisata as $wisata): ?>
                            <option value="<?php echo $wisata['id_wisata']; ?>">
                                <?php echo htmlspecialchars($wisata['nama_wisata']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label class="block text-gray-700">Spot Wisata</label>
                    <select name="edit_id_spot" id="editSpotSelect" class="w-full px-3 py-2 border border-gray-300 rounded">
                        <option value="">(Semua Spot)</option>
                    </select>
                </div>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Ganti Foto (Opsional)</label>
                <input type="file" name="edit_foto" accept="image/*" class="w-full px-3 py-2 border border-gray-300 rounded">
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Keterangan</label>
                <textarea name="edit_keterangan" id="editKeterangan" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="edit_galeri" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/3 p-6">
        <h3 class="text-xl font-bold mb-4">Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus foto: <strong id="hapusNama"></strong>?</p>
        <form method="POST" class="mt-4">
            <input type="hidden" name="id_galeri" id="hapusId">
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="hapus_galeri" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Hapus</button>
            </div>
        </form>
    </div>
</div>

<script>
    const spotsData = <?php echo json_encode($pdo->query("SELECT id_spot, id_wisata, nama_spot FROM spot_wisata")->fetchAll(PDO::FETCH_ASSOC)); ?>;
    
    function filterSpots(selectId, wisataId) {
        const spotSelect = document.getElementById(selectId);
        spotSelect.innerHTML = '<option value="">(Semua Spot)</option>';

        spotsData.forEach(spot => {
            if (wisataId === '' || parseInt(spot.id_wisata) === parseInt(wisataId)) {
                const option = document.createElement('option');
                option.value = spot.id_spot;
                option.textContent = spot.nama_spot;
                spotSelect.appendChild(option);
            }
        });
    }

    document.getElementById('wisataSelect').addEventListener('change', function() {
        filterSpots('spotSelect', this.value);
    });

    document.getElementById('editWisataSelect').addEventListener('change', function() {
        filterSpots('editSpotSelect', this.value);
    });

    function openAddModal() {
        document.getElementById('addModal').classList.remove('hidden');
        document.getElementById('spotSelect').innerHTML = '<option value="">(Semua Spot)</option>';
    }
    function closeAddModal() {
        document.getElementById('addModal').classList.add('hidden');
    }

    function openEditModal(id, id_wisata, id_spot, keterangan) {
        document.getElementById('editId').value = id;
        document.getElementById('editWisataSelect').value = id_wisata || '';
        document.getElementById('editKeterangan').value = keterangan;
        
        // Isi spot berdasarkan wisata
        filterSpots('editSpotSelect', id_wisata);
        setTimeout(() => {
            document.getElementById('editSpotSelect').value = id_spot || '';
        }, 100);
        
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    function openDeleteModal(id, keterangan) {
        document.getElementById('hapusId').value = id;
        document.getElementById('hapusNama').textContent = keterangan.substring(0, 20) + '...';
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }
</script>

</body>
</html>