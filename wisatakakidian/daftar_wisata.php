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

/*
 Query ini bertujuan untuk mendapatkan semua entri dari tabel galeri,
 dan menggabungkannya dengan informasi wisata, spot wisata, dan QR code terkait.
 - Jika galeri terkait dengan id_spot, ambil info spot dan QR untuk spot itu.
 - Jika galeri terkait dengan id_wisata (dan tidak terkait spot), ambil info wisata dan biarkan spot/QR kosong/null.
 Urutkan berdasarkan id_wisata dan id_spot untuk tampilan yang rapi.
*/
$stmt = $pdo->query("
    SELECT 
        g.id_galeri,
        g.id_wisata,
        g.id_spot,
        g.foto AS foto_galeri,
        g.keterangan,
        COALESCE(w.nama_wisata, 'Wisata Umum') AS nama_wisata,
        COALESCE(w.lokasi, '') AS lokasi_wisata,
        COALESCE(w.deskripsi, '') AS deskripsi_wisata,
        COALESCE(w.latitude, NULL) AS latitude,
        COALESCE(w.longitude, NULL) AS longitude,
        COALESCE(s.nama_spot, 'Gambar Umum Wisata') AS nama_spot,
        COALESCE(s.deskripsi, '') AS deskripsi_spot,
        qr.kode_qr
    FROM galeri g
    LEFT JOIN wisata w ON g.id_wisata = w.id_wisata
    LEFT JOIN spot_wisata s ON g.id_spot = s.id_spot
    LEFT JOIN qr_code qr ON s.id_spot = qr.id_spot -- QR hanya terkait dengan spot
    ORDER BY g.id_wisata ASC, g.id_spot ASC, g.id_galeri ASC
");
$data_galeri = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Kelompokkan hasil query berdasarkan id_wisata untuk ditampilkan
$wisata_grouped = [];
foreach ($data_galeri as $galeri_item) {
    $id_wisata = $galeri_item['id_wisata'];
    if (!isset($wisata_grouped[$id_wisata])) {
        $wisata_grouped[$id_wisata] = [
            'info' => [
                'id_wisata' => $galeri_item['id_wisata'],
                'nama_wisata' => $galeri_item['nama_wisata'],
                'lokasi' => $galeri_item['lokasi_wisata'],
                'deskripsi' => $galeri_item['deskripsi_wisata'],
                'latitude' => $galeri_item['latitude'],
                'longitude' => $galeri_item['longitude']
            ],
            'items' => [] // Item galeri (bisa dari spot atau wisata umum)
        ];
    }
    // Tambahkan item galeri ke dalam array 'items' untuk wisata ini
    $wisata_grouped[$id_wisata]['items'][] = $galeri_item;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Wisata - Dashboard Wisatawan</title>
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
            <li><a href="daftar_wisata.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🗺️</span> <span>Daftar Wisata</span></a></li>
            <li><a href="scan_qr.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>🔍</span> <span>Scan QR</span></a></li>
            <li><a href="profil_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👤</span> <span>Profil Saya</span></a></li>
            <li><a href="ulasan_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan Saya</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold mb-4">Daftar Objek Wisata</h2>
            <p>Jelajahi wisata dan spot menarik di Minahasa Utara.</p>

            <div class="mt-6">
                <?php foreach ($wisata_grouped as $group): ?>
                <?php $wisata = $group['info']; ?>
                <div class="border rounded-lg p-4 mb-6">
                    <div class="flex justify-between items-start">
                        <div>
                            <h3 class="text-xl font-bold"><?php echo htmlspecialchars($wisata['nama_wisata']); ?></h3>
                            <p class="text-gray-600"><?php echo htmlspecialchars($wisata['lokasi']); ?></p>
                            <p class="mt-2"><?php echo htmlspecialchars($wisata['deskripsi']); ?></p>
                        </div>
                        <div class="text-right">
                            <?php if ($wisata['latitude'] && $wisata['longitude']): ?>
                            <a href="https://maps.google.com/?q=<?php echo $wisata['latitude']; ?>,<?php echo $wisata['longitude']; ?>" target="_blank" class="text-blue-600 hover:underline">Lihat di Maps</a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <?php if (!empty($group['items'])): ?>
                    <div class="mt-4">
                        <h4 class="font-semibold">Galeri & Spot:</h4>
                        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 mt-2">
                            <?php foreach ($group['items'] as $item): ?>
                            <div class="border rounded p-3 bg-gray-50">
                                <!-- Judul bisa berupa nama spot atau indikasi gambar umum wisata -->
                                <h5 class="font-medium"><?php echo htmlspecialchars($item['nama_spot']); ?></h5>
                                <!-- Deskripsi spot jika ada -->
                                <?php if ($item['deskripsi_spot']): ?>
                                    <p class="text-sm text-gray-600"><?php echo htmlspecialchars($item['deskripsi_spot']); ?></p>
                                <?php endif; ?>

                                <!-- Tampilkan Gambar dari Galeri -->
                                <?php if ($item['foto_galeri']): ?>
                                <div class="mt-2">
                                    <img src="uploads/<?php echo htmlspecialchars($item['foto_galeri']); ?>" alt="<?php echo htmlspecialchars($item['nama_spot']); ?>" class="w-full h-32 object-cover rounded">
                                </div>
                                <?php else: ?>
                                <div class="mt-2 h-32 bg-gray-200 rounded flex items-center justify-center">
                                    <span class="text-gray-500 text-sm">Tidak ada gambar</span>
                                </div>
                                <?php endif; ?>

                                <!-- QR Code (hanya muncul jika item terkait dengan spot dan QR ada) -->
                                <?php if ($item['kode_qr']): ?>
                                <div class="mt-2">
                                    <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?php echo urlencode($item['kode_qr']); ?>" alt="QR Code" class="w-16 h-16">
                                    <p class="text-xs text-gray-500">Scan untuk info lebih lanjut</p>
                                </div>
                                <?php endif; ?>
                            </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </main>
</div>

</body>
</html>