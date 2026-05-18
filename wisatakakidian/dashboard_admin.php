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

// Ambil statistik dari database
$stmt = $pdo->query("SELECT COUNT(*) FROM wisata");
$total_wisata = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM spot_wisata");
$total_spot = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM users");
$total_pengguna = $stmt->fetchColumn();

$stmt = $pdo->query("SELECT COUNT(*) FROM ulasan");
$total_ulasan = $stmt->fetchColumn();

// Scan hari ini
$today = date('Y-m-d');
$stmt = $pdo->prepare("SELECT COUNT(*) FROM log_scan_qr WHERE DATE(waktu_scan) = ?");
$stmt->execute([$today]);
$scan_hari_ini = $stmt->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - Wisata Kaki Dian</title>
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
                <div class="relative group">
                    <button class="p-1 rounded-full hover:bg-gray-200">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 text-gray-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                        </svg>
                    </button>
                </div>

                <!-- Profile with Logout Button -->
                <div class="flex items-center space-x-2">
                    <div class="w-8 h-8 rounded-full bg-green-500 flex items-center justify-center text-white font-bold">A</div>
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
            <li><a href="dashboard_admin.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🏠</span> <span>Dashboard</span></a></li>
            <li><a href="data_wisata.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🗺️</span> <span>Data Wisata</span></a></li>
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
            <h2 class="text-2xl font-bold mb-4">Dashboard Admin</h2>
            <p>Selamat datang di panel administrasi sistem informasi wisata.</p>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6 mt-6">
                <div class="bg-blue-100 p-4 rounded-lg">
                    <h3 class="font-semibold">Total Wisata</h3>
                    <p class="text-2xl"><?php echo $total_wisata; ?></p>
                </div>
                <div class="bg-green-100 p-4 rounded-lg">
                    <h3 class="font-semibold">Spot Terdaftar</h3>
                    <p class="text-2xl"><?php echo $total_spot; ?></p>
                </div>
                <div class="bg-yellow-100 p-4 rounded-lg">
                    <h3 class="font-semibold">Scan Hari Ini</h3>
                    <p class="text-2xl"><?php echo $scan_hari_ini; ?></p>
                </div>
                <div class="bg-purple-100 p-4 rounded-lg">
                    <h3 class="font-semibold">Total Pengguna</h3>
                    <p class="text-2xl"><?php echo $total_pengguna; ?></p>
                </div>
                <div class="bg-pink-100 p-4 rounded-lg">
                    <h3 class="font-semibold">Total Ulasan</h3>
                    <p class="text-2xl"><?php echo $total_ulasan; ?></p>
                </div>
                <div class="bg-indigo-100 p-4 rounded-lg">
                    <h3 class="font-semibold">Scan Keseluruhan</h3>
                    <p class="text-2xl">
                        <?php
                        $stmt = $pdo->query("SELECT COUNT(*) FROM log_scan_qr");
                        echo $stmt->fetchColumn();
                        ?>
                    </p>
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>