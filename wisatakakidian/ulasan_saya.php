<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'wisatawan') {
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

$id_user = $_SESSION['user_id'];

// Ambil data wisata untuk dropdown
$stmt = $pdo->query("SELECT id_wisata, nama_wisata FROM wisata ORDER BY nama_wisata");
$data_wisata = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil ulasan milik user ini
$stmt = $pdo->prepare("
    SELECT u.*, w.nama_wisata 
    FROM ulasan u 
    LEFT JOIN wisata w ON u.id_wisata = w.id_wisata 
    WHERE u.id_user = ?
    ORDER BY u.created_at DESC
");
$stmt->execute([$id_user]);
$ulasan_user = $stmt->fetchAll(PDO::FETCH_ASSOC);

$pesan = '';

// Proses tambah ulasan
if (isset($_POST['tambah_ulasan'])) {
    $id_wisata = $_POST['id_wisata'];
    $rating = $_POST['rating'];
    $komentar = trim($_POST['komentar']);

    // Cek apakah sudah pernah mengulas wisata ini
    $stmt = $pdo->prepare("SELECT id_ulasan FROM ulasan WHERE id_user = ? AND id_wisata = ?");
    $stmt->execute([$id_user, $id_wisata]);
    if ($stmt->rowCount() > 0) {
        $pesan = '<div class="p-2 bg-yellow-100 text-yellow-700 rounded">Anda sudah memberikan ulasan untuk wisata ini sebelumnya.</div>';
    } else {
        $stmt = $pdo->prepare("INSERT INTO ulasan (id_user, id_wisata, rating, komentar) VALUES (?, ?, ?, ?)");
        $stmt->execute([$id_user, $id_wisata, $rating, $komentar]);
        $pesan = '<div class="p-2 bg-green-100 text-green-700 rounded">Ulasan berhasil ditambahkan.</div>';
    }
}

// Proses edit ulasan
if (isset($_POST['edit_ulasan'])) {
    $id_ulasan = $_POST['id_ulasan'];
    $rating = $_POST['edit_rating'];
    $komentar = trim($_POST['edit_komentar']);

    // Verifikasi bahwa ulasan milik user ini
    $stmt = $pdo->prepare("SELECT id_ulasan FROM ulasan WHERE id_ulasan = ? AND id_user = ?");
    $stmt->execute([$id_ulasan, $id_user]);
    if ($stmt->rowCount() === 0) {
        $pesan = '<div class="p-2 bg-red-100 text-red-700 rounded">Ulasan tidak ditemukan atau bukan milik Anda.</div>';
    } else {
        $stmt = $pdo->prepare("UPDATE ulasan SET rating = ?, komentar = ? WHERE id_ulasan = ?");
        $stmt->execute([$rating, $komentar, $id_ulasan]);
        $pesan = '<div class="p-2 bg-green-100 text-green-700 rounded">Ulasan berhasil diperbarui.</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ulasan Saya - Dashboard Wisatawan</title>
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
                <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">U</div>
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
            <li><a href="dashboard_user.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🏠</span> <span>Dashboard</span></a></li>
            <li><a href="daftar_wisata.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🗺️</span> <span>Daftar Wisata</span></a></li>
            <li><a href="scan_qr.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🔍</span> <span>Scan QR</span></a></li>
            <li><a href="profil_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👤</span> <span>Profil Saya</span></a></li>
            <li><a href="ulasan_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>⭐</span> <span>Ulasan Saya</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold mb-4">Ulasan Saya</h2>

            <?php if ($pesan): ?>
                <?php echo $pesan; ?>
            <?php endif; ?>

            <!-- Form Tambah Ulasan -->
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-3">Tambah Ulasan</h3>
                <form method="POST">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700">Objek Wisata</label>
                            <select name="id_wisata" required class="w-full px-3 py-2 border border-gray-300 rounded">
                                <option value="">Pilih Wisata</option>
                                <?php foreach ($data_wisata as $wisata): ?>
                                    <option value="<?php echo $wisata['id_wisata']; ?>">
                                        <?php echo htmlspecialchars($wisata['nama_wisata']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div>
                            <label class="block text-gray-700">Rating</label>
                            <select name="rating" required class="w-full px-3 py-2 border border-gray-300 rounded">
                                <option value="1">⭐</option>
                                <option value="2">⭐⭐</option>
                                <option value="3">⭐⭐⭐</option>
                                <option value="4">⭐⭐⭐⭐</option>
                                <option value="5">⭐⭐⭐⭐⭐</option>
                            </select>
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="block text-gray-700">Komentar</label>
                        <textarea name="komentar" rows="3" required class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
                    </div>
                    <button type="submit" name="tambah_ulasan" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Kirim Ulasan</button>
                </form>
            </div>

            <!-- Daftar Ulasan -->
            <div>
                <h3 class="text-lg font-semibold mb-3">Daftar Ulasan Saya</h3>
                <?php if (count($ulasan_user) > 0): ?>
                    <div class="space-y-4">
                        <?php foreach ($ulasan_user as $row): ?>
                        <div class="border rounded-lg p-4 bg-gray-50">
                            <div class="flex justify-between">
                                <h4 class="font-medium"><?php echo htmlspecialchars($row['nama_wisata']); ?></h4>
                                <div>
                                    <?php 
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $row['rating'] ? '⭐' : '☆';
                                    }
                                    ?>
                                </div>
                            </div>
                            <p class="mt-2"><?php echo htmlspecialchars($row['komentar']); ?></p>
                            <div class="mt-3 text-sm text-gray-500">
                                <?php echo htmlspecialchars($row['created_at']); ?>
                            </div>
                            <div class="mt-2">
                                <button onclick="openEditModal(
                                    '<?php echo $row['id_ulasan']; ?>',
                                    '<?php echo $row['rating']; ?>',
                                    '<?php echo addslashes($row['komentar']); ?>'
                                )" class="text-blue-600 hover:underline text-sm">Edit</button>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p>Anda belum memiliki ulasan.</p>
                <?php endif; ?>
            </div>
        </div>
    </main>
</div>

<!-- Modal Edit -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Edit Ulasan</h3>
        <form method="POST">
            <input type="hidden" name="id_ulasan" id="editId">
            <div class="mb-4">
                <label class="block text-gray-700">Rating</label>
                <select name="edit_rating" id="editRating" required class="w-full px-3 py-2 border border-gray-300 rounded">
                    <option value="1">⭐</option>
                    <option value="2">⭐⭐</option>
                    <option value="3">⭐⭐⭐</option>
                    <option value="4">⭐⭐⭐⭐</option>
                    <option value="5">⭐⭐⭐⭐⭐</option>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">Komentar</label>
                <textarea name="edit_komentar" id="editKomentar" rows="3" required class="w-full px-3 py-2 border border-gray-300 rounded"></textarea>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="edit_ulasan" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>

<script>
    function openEditModal(id, rating, komentar) {
        document.getElementById('editId').value = id;
        document.getElementById('editRating').value = rating;
        document.getElementById('editKomentar').value = komentar;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }
</script>

</body>
</html>