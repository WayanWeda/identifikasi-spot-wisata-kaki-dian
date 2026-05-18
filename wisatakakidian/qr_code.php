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

// Ambil data QR + nama spot, diurutkan dari ID terkecil (terlama) ke terbesar (terbaru)
// Tambahkan kolom kode_qr ke dalam select
$stmt = $pdo->query("
    SELECT q.*, s.nama_spot 
    FROM qr_code q 
    LEFT JOIN spot_wisata s ON q.id_spot = s.id_spot 
    ORDER BY q.id_qr ASC
");
$data_qr = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Ambil data spot untuk dropdown
$stmt_spot = $pdo->query("SELECT id_spot, nama_spot FROM spot_wisata ORDER BY nama_spot");
$data_spots = $stmt_spot->fetchAll(PDO::FETCH_ASSOC);

// Generate kode QR unik (hanya untuk referensi internal, TIDAK DIGUNAKAN untuk scan)
function generateQRCode() {
    return bin2hex(random_bytes(16));
}

// Proses tambah QR
if (isset($_POST['tambah_qr'])) {
    $id_spot = $_POST['id_spot'];
    $kode_qr_internal = generateQRCode(); // Ini hanya untuk referensi internal di database
    $url_redirect_input = trim($_POST['url_redirect']);

    // --- PENTING: TENTUKAN URL_REDIRECT YANG VALID ---
    if (empty($url_redirect_input)) {
        // Ganti 'http://localhost/wisataku' dengan ALAMAT DOMAIN ANDA YANG BISA DIAKSES SECARA UMUM
        // Contoh: https://kakidian.minahasa.go.id/handle_qr_scan.php?id_spot=...
        $base_url = "http://localhost/wisataku"; // <-- PERBAIKI INI
        $url_redirect_final = $base_url . "/handle_qr_scan.php?id_spot=" . $id_spot;
    } else {
        if (!filter_var($url_redirect_input, FILTER_VALIDATE_URL)) {
            die("URL Redirect tidak valid: " . htmlspecialchars($url_redirect_input));
        }
        $url_redirect_final = $url_redirect_input;
    }

    $stmt = $pdo->prepare("INSERT INTO qr_code (id_spot, kode_qr, url_redirect) VALUES (?, ?, ?)");
    $stmt->execute([$id_spot, $kode_qr_internal, $url_redirect_final]); // Gunakan $kode_qr_internal dan $url_redirect_final

    header("Location: qr_code.php");
    exit();
}

// Proses edit QR
if (isset($_POST['edit_qr'])) {
    $id_qr_to_edit = $_POST['id_qr'];
    $id_spot_new = $_POST['edit_id_spot'];
    $url_redirect_input = trim($_POST['edit_url_redirect']);

    if (empty($url_redirect_input)) {
        // Ganti 'http://localhost/wisataku' dengan ALAMAT DOMAIN ANDA YANG BISA DIAKSES SECARA UMUM
        $base_url = "http://localhost/wisataku"; // <-- PERBAIKI INI
        $url_redirect_final = $base_url . "/handle_qr_scan.php?id_spot=" . $id_spot_new;
    } else {
        if (!filter_var($url_redirect_input, FILTER_VALIDATE_URL)) {
            die("URL Redirect tidak valid: " . htmlspecialchars($url_redirect_input));
        }
        $url_redirect_final = $url_redirect_input;
    }

    $stmt = $pdo->prepare("UPDATE qr_code SET id_spot=?, url_redirect=? WHERE id_qr=?");
    $stmt->execute([$id_spot_new, $url_redirect_final, $id_qr_to_edit]); // Gunakan $url_redirect_final

    header("Location: qr_code.php");
    exit();
}


// Proses hapus QR
if (isset($_POST['hapus_qr'])) {
    $id = $_POST['id_qr'];

    try {
        // Mulai transaction untuk memastikan konsistensi
        $pdo->beginTransaction();

        // Hapus entri terkait di log_scan_qr terlebih dahulu
        $stmt_log = $pdo->prepare("DELETE FROM log_scan_qr WHERE id_qr = ?");
        $stmt_log->execute([$id]);

        // Baru hapus entri dari qr_code
        $stmt_qr = $pdo->prepare("DELETE FROM qr_code WHERE id_qr = ?");
        $stmt_qr->execute([$id]);

        // Commit transaction
        $pdo->commit();

        // Redirect setelah berhasil
        header("Location: qr_code.php");
        exit();
    } catch (PDOException $e) {
        // Rollback transaction jika ada error
        $pdo->rollback();
        // Anda bisa menampilkan pesan error atau log error
        // die("Gagal menghapus QR Code: " . $e->getMessage()); // Opsional: untuk debugging
        // Atau redirect kembali dengan pesan error
        header("Location: qr_code.php?error=delete_failed");
        exit();
    }
}

// Fungsi untuk menampilkan halaman print QR
if (isset($_GET['print_qr'])) {
    $id = $_GET['print_qr'];
    $stmt = $pdo->prepare("
        SELECT q.kode_qr, s.nama_spot -- Ambil kode_qr
        FROM qr_code q 
        LEFT JOIN spot_wisata s ON q.id_spot = s.id_spot 
        WHERE q.id_qr = ?
    ");
    $stmt->execute([$id]);
    $qr_data = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($qr_data) {
        // Gunakan kode_qr untuk membuat QR Code di halaman print
        $data_to_encode = $qr_data['kode_qr']; // <-- INI DIUBAH
        $spot_name = htmlspecialchars($qr_data['nama_spot']);
        echo '
        <!DOCTYPE html>
        <html>
        <head>
            <title>Print QR - ' . $spot_name . '</title>
            <style>
                body { display: flex; justify-content: center; align-items: center; height: 100vh; margin: 0; font-family: Arial, sans-serif; background-color: #fff; }
                .qr-print { text-align: center; }
                .qr-title { font-size: 1.2em; font-weight: bold; margin-bottom: 10px; }
                .qr-img { margin-bottom: 10px; }
                .qr-url { font-size: 0.8em; color: #555; word-break: break-all; max-width: 300px; }
            </style>
        </head>
        <body>
            <div class="qr-print">
                <div class="qr-title">' . $spot_name . '</div>
                <img class="qr-img" src="https://api.qrserver.com/v1/create-qr-code/?size=300x300&data=' . urlencode($data_to_encode) . '" alt="QR Code for ' . $spot_name . '">
                <div class="qr-url">Kode: ' . htmlspecialchars($data_to_encode) . '</div> <!-- Tampilkan kode_qr -->
            </div>
            <script>
                window.onload = function() {
                    window.print();
                    // window.close(); // Opsional: tutup jendela setelah print
                };
            </script>
        </body>
        </html>';
        exit();
    } else {
        die("QR Code tidak ditemukan.");
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Code Spot - Dashboard Admin</title>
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
            <li><a href="qr_code.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🔢</span> <span>QR Code</span></a></li>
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
                <h2 class="text-2xl font-bold">Data QR Code Spot</h2>
                <button onclick="openAddModal()" class="bg-green-600 text-white px-4 py-2 rounded-lg hover:bg-green-700">Tambah QR Code</button>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full bg-white border border-gray-200">
                    <thead>
                        <tr class="bg-gray-100">
                            <th class="py-3 px-4 border-b">No Urut</th>
                            <th class="py-3 px-4 border-b">QR Code</th>
                            <th class="py-3 px-4 border-b">Spot Wisata</th>
                            <th class="py-3 px-4 border-b">URL Redirect</th>
                            <th class="py-3 px-4 border-b">Tanggal Buat</th>
                            <th class="py-3 px-4 border-b">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        $no_urut = 1;
                        foreach ($data_qr as $row):
                        ?>
                        <tr class="hover:bg-gray-50">
                            <td class="py-3 px-4 border-b"><?php echo $no_urut; ?></td>
                            <td class="py-3 px-4 border-b">
                                <!-- TAMPILKAN QR CODE BERDASARKAN 'kode_qr' -->
                                <img src="https://api.qrserver.com/v1/create-qr-code/?size=100x100&data=<?php echo urlencode($row['kode_qr']); ?>" alt="QR Code for <?php echo htmlspecialchars($row['nama_spot'] ?? 'Unknown Spot'); ?>" class="w-16 h-16">
                            </td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['nama_spot'] ?? '-'); ?></td>
                            <td class="py-3 px-4 border-b">
                                <?php if ($row['url_redirect']): ?>
                                    <a href="<?php echo htmlspecialchars($row['url_redirect']); ?>" target="_blank" class="text-blue-600 hover:underline">
                                        <?php echo htmlspecialchars(substr($row['url_redirect'], 0, 30)) . '...'; ?>
                                    </a>
                                <?php else: ?>
                                    -
                                <?php endif; ?>
                            </td>
                            <td class="py-3 px-4 border-b"><?php echo htmlspecialchars($row['created_at']); ?></td>
                            <td class="py-3 px-4 border-b">
                                <button onclick="openEditModal(
                                    '<?php echo $row['id_qr']; ?>',
                                    '<?php echo $row['id_spot']; ?>',
                                    '<?php echo addslashes($row['url_redirect']); ?>' // Masih gunakan url_redirect untuk edit
                                )" class="text-blue-600 hover:underline mr-2">Edit</button>
                                <button onclick="openDeleteModal(
                                    '<?php echo $row['id_qr']; ?>',
                                    '<?php echo addslashes($row['url_redirect']); ?>' // Gunakan url_redirect untuk tampilan nama di modal hapus
                                )" class="text-red-600 hover:underline mr-2">Hapus</button>
                                <button onclick="printQR('<?php echo $row['id_qr']; ?>', '<?php echo addslashes($row['nama_spot']); ?>')" class="text-gray-600 hover:underline">Print</button>
                            </td>
                        </tr>
                        <?php
                        $no_urut++;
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
        <h3 class="text-xl font-bold mb-4">Tambah QR Code</h3>
        <form method="POST">
            <div class="mb-4">
                <label class="block text-gray-700">Spot Wisata</label>
                <select name="id_spot" required class="w-full px-3 py-2 border border-gray-300 rounded">
                    <option value="">Pilih Spot Wisata</option>
                    <?php foreach ($data_spots as $spot): ?>
                        <option value="<?php echo $spot['id_spot']; ?>">
                            <?php echo htmlspecialchars($spot['nama_spot']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">URL Redirect (Opsional)</label>
                <input type="url" name="url_redirect" placeholder="https://yoursite.com/detail-spot?id=123" class="w-full px-3 py-2 border border-gray-300 rounded">
                <p class="text-xs text-gray-500 mt-1">Kosongkan untuk gunakan URL default.</p>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeAddModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="tambah_qr" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Simpan</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit -->
<div id="editModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/2 p-6">
        <h3 class="text-xl font-bold mb-4">Edit QR Code</h3>
        <form method="POST">
            <input type="hidden" name="id_qr" id="editId">
            <div class="mb-4">
                <label class="block text-gray-700">Spot Wisata</label>
                <select name="edit_id_spot" id="editIdSpot" required class="w-full px-3 py-2 border border-gray-300 rounded">
                    <option value="">Pilih Spot Wisata</option>
                    <?php foreach ($data_spots as $spot): ?>
                        <option value="<?php echo $spot['id_spot']; ?>">
                            <?php echo htmlspecialchars($spot['nama_spot']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="mb-4">
                <label class="block text-gray-700">URL Redirect (Opsional)</label>
                <input type="url" name="edit_url_redirect" id="editUrl" placeholder="https://yoursite.com/detail-spot?id=123" class="w-full px-3 py-2 border border-gray-300 rounded">
                <p class="text-xs text-gray-500 mt-1">Kosongkan untuk gunakan URL default.</p>
            </div>
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeEditModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" name="edit_qr" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Update</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Hapus -->
<div id="deleteModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center hidden">
    <div class="bg-white rounded-lg shadow-lg w-1/3 p-6">
        <h3 class="text-xl font-bold mb-4">Konfirmasi Hapus</h3>
        <p>Apakah Anda yakin ingin menghapus QR: <strong id="hapusNama"></strong>?</p>
        <form method="POST" class="mt-4">
            <input type="hidden" name="id_qr" id="hapusId" value="">
            <input type="hidden" name="hapus_qr" value="1">
            <div class="flex justify-end space-x-3">
                <button type="button" onclick="closeDeleteModal()" class="px-4 py-2 bg-gray-300 rounded hover:bg-gray-400">Batal</button>
                <button type="submit" class="px-4 py-2 bg-red-600 text-white rounded hover:bg-red-700">Hapus</button>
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

    function openEditModal(id, id_spot, url) {
        document.getElementById('editId').value = id;
        document.getElementById('editIdSpot').value = id_spot;
        document.getElementById('editUrl').value = url;
        document.getElementById('editModal').classList.remove('hidden');
    }
    function closeEditModal() {
        document.getElementById('editModal').classList.add('hidden');
    }

    function openDeleteModal(id, url) {
        document.getElementById('hapusId').value = id;
        document.getElementById('hapusNama').textContent = url.substring(0, 20) + '...';
        document.getElementById('deleteModal').classList.remove('hidden');
    }
    function closeDeleteModal() {
        document.getElementById('deleteModal').classList.add('hidden');
    }

    function printQR(id, title) {
        const printWindow = window.open('?print_qr=' + encodeURIComponent(id), '_blank', 'width=400,height=600');
        printWindow.focus();
    }
</script>

</body>
</html>