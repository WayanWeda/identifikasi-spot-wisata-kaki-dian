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

// Ambil 3 wisata teratas berdasarkan jumlah ulasan, beserta gambar pertama dari galeri
$stmt = $pdo->query("
    SELECT w.*, 
           g.foto AS gambar_galeri, 
           COUNT(u.id_ulasan) AS jumlah_ulasan
    FROM wisata w
    LEFT JOIN galeri g ON w.id_wisata = g.id_wisata
    LEFT JOIN ulasan u ON w.id_wisata = u.id_wisata
    GROUP BY w.id_wisata
    ORDER BY jumlah_ulasan DESC, g.id_galeri ASC
    LIMIT 3
");
$wisata_rekomendasi = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Wisatawan - Wisata Kaki Dian</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-100">

<!-- Top Bar -->
<div class="sticky top-0 z-10 bg-white border-b border-gray-300 shadow-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between items-center h-14">
            <!-- Logo -->
            <div class="flex items-center">
                <span class="text-xl font-bold text-blue-600">Kaki Dian</span>
            </div>

            <!-- Search Bar -->
            <div class="hidden md:flex flex-1 max-w-md mx-4">
                <input type="text" placeholder="Cari wisata..." class="w-full px-4 py-1.5 rounded-full bg-gray-100 border border-gray-300 focus:outline-none focus:ring-1 focus:ring-blue-500">
            </div>

            <!-- Right Menu -->
            <div class="flex items-center space-x-4">
                <!-- Notification -->
                <div class="relative group">
                    <button class="p-1 rounded-full hover:bg-gray-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </button>
                </div>

                <!-- Profile with Logout Button -->
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-full bg-blue-500 flex items-center justify-center text-white font-bold">U</div>
                    <span class="hidden md:block text-sm font-medium text-gray-700"><?php echo htmlspecialchars($_SESSION['nama']); ?></span>
                    <a href="?logout" class="ml-2 text-sm bg-red-500 text-white px-3 py-1 rounded-full hover:bg-red-600">Keluar</a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="flex max-w-7xl mx-auto">
    <!-- Sidebar -->
    <aside class="w-60 min-h-screen bg-white border-r border-gray-300 pt-4">
        <ul class="space-y-1 px-4">
            <li><a href="dashboard_user.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🏠</span> <span>Dashboard</span></a></li>
            <li><a href="daftar_wisata.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🗺️</span> <span>Daftar Wisata</span></a></li>
            <li><a href="scan_qr.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🔍</span> <span>Scan QR</span></a></li>
            <li><a href="profil_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👤</span> <span>Profil Saya</span></a></li>
            <li><a href="ulasan_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan Saya</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold mb-4">Dashboard Wisatawan</h2>
            <p>Selamat datang! Jelajahi objek wisata favorit Anda dan temukan spot menarik melalui QR code.</p>

            <div class="mt-6">
                <h3 class="text-lg font-semibold mb-3">Wisata Rekomendasi</h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
                    <?php foreach ($wisata_rekomendasi as $wisata): ?>
                    <div class="border rounded-lg p-4 hover:shadow-md transition">
                        <?php if ($wisata['gambar_galeri']): ?>
                            <img src="uploads/<?php echo htmlspecialchars($wisata['gambar_galeri']); ?>" alt="<?php echo htmlspecialchars($wisata['nama_wisata']); ?>" class="w-full h-32 object-cover rounded">
                        <?php else: ?>
                            <img src="https://placehold.co/300x200" alt="No Image" class="w-full h-32 object-cover rounded">
                        <?php endif; ?>
                        <h4 class="font-semibold mt-2"><?php echo htmlspecialchars($wisata['nama_wisata']); ?></h4>
                        <p class="text-sm text-gray-600"><?php echo htmlspecialchars($wisata['lokasi']); ?></p>
                        <div class="mt-2 text-xs text-gray-500">
                            <?php echo $wisata['jumlah_ulasan']; ?> ulasan
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>