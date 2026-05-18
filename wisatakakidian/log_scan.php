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

// Ambil data log scan + nama user dan kode QR (atau nama spot jika tersedia)
// Diurutkan dari waktu scan terbaru ke terlama
$stmt = $pdo->query("
    SELECT l.*, u.nama AS nama_user, qr.kode_qr, s.nama_spot 
    FROM log_scan_qr l 
    LEFT JOIN users u ON l.id_user = u.id 
    LEFT JOIN qr_code qr ON l.id_qr = qr.id_qr 
    LEFT JOIN spot_wisata s ON qr.id_spot = s.id_spot 
    ORDER BY l.waktu_scan DESC -- Diurutkan dari terbaru ke lama
");
$data_log = $stmt->fetchAll(PDO::FETCH_ASSOC);
// Tidak perlu hitung total jika hanya menampilkan urutan dari atas
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Log Scan QR - Dashboard Admin</title>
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
            <li><a href="log_scan.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>📋</span> <span>Log Scan</span></a></li>
            <li><a href="data_pengguna.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👥</span> <span>Data Pengguna</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <div class="flex justify-between items-center mb-6">
                <h2 class="text-2xl font-bold">Log Scan QR Code</h2>
                <span class="text-gray-500">Total: <?php echo count($data_log); ?> scan</span>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-100">
                            <!-- Kolom ID diubah menjadi No Urut -->
                            <th class="py-3 px-4 border-b">No Urut</th>
                            <th class="py-3 px-4 border-b">User</th>
                            <th class="py-3 px-4 border-b">Spot Wisata</th>
                            <th class="py-3 px-4 border-b">Kode QR</th>
                            <th class="py-3 px-4 border-b">Waktu Scan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        // Inisialisasi indeks
                        $index = 0;
                        foreach ($data_log as $row):
                        ?>
                        <tr class="hover:bg-gray-50">
                            <!-- Tampilkan nomor urut: index + 1 (karena query DESC, scan terbaru pertama) -->
                            <td class="py-3 px-4 border-b"><?php echo $index + 1; ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama_user'] ?? 'Anonim'); ?></td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama_spot'] ?? '-'); ?></td>
                            <td class="py-3 px-4 border-b">
                                <code><?php echo htmlspecialchars(substr($row['kode_qr'], 0, 10)) . '...'; ?></code>
                            </td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['waktu_scan']); ?></td>
                        </tr>
                        <?php
                        $index++; // Naikkan indeks setelah setiap iterasi
                        endforeach;
                        ?>
                    </tbody>
                </table>
            </div>
        </div>
    </main>
</div>

</body>
</html>