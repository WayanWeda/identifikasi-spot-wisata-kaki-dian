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

// Simpan log scan ke database
if (isset($_POST['kode_qr'])) {
    $kode_qr = $_POST['kode_qr'];
    $id_user = $_SESSION['user_id'];

    // Ambil id_qr dari tabel qr_code berdasarkan kode_qr
    $stmt = $pdo->prepare("SELECT id_qr FROM qr_code WHERE kode_qr = ?");
    $stmt->execute([$kode_qr]);
    $result = $stmt->fetch();

    if ($result) {
        $id_qr = $result['id_qr'];
        // Insert log scan
        $stmt = $pdo->prepare("INSERT INTO log_scan_qr (id_qr, id_user) VALUES (?, ?)");
        $stmt->execute([$id_qr, $id_user]);

        // Ambil URL redirect
        $stmt = $pdo->prepare("SELECT url_redirect FROM qr_code WHERE kode_qr = ?");
        $stmt->execute([$kode_qr]);
        $url = $stmt->fetchColumn();

        if ($url) {
            header("Location: $url");
            exit();
        } else {
            $pesan = "QR tidak memiliki URL tujuan.";
        }
    } else {
        $pesan = "QR Code tidak dikenali.";
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Scan QR - Dashboard Wisatawan</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <script src="https://unpkg.com/jsqr@1.4.0/dist/jsQR.js"></script>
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
            <li><a href="scan_qr.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>🔍</span> <span>Scan QR</span></a></li>
            <li><a href="profil_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>👤</span> <span>Profil Saya</span></a></li>
            <li><a href="ulasan_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan Saya</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold mb-4">Scan QR Code</h2>
            <p>Arahkan kamera ke kode QR untuk mulai scan.</p>

            <?php if (isset($pesan)): ?>
            <div class="mt-4 p-3 bg-red-100 text-red-700 rounded">
                <?php echo htmlspecialchars($pesan); ?>
            </div>
            <?php endif; ?>

            <div class="mt-6">
                <video id="preview" autoplay muted playsinline style="width: 100%; max-width: 400px;"></video>
                <canvas id="canvas" style="display: none;"></canvas>
                <div class="mt-4">
                    <p class="text-green-600 font-medium" id="status">Mencari QR...</p>
                </div>
            </div>
        </div>
    </main>
</div>

<script>
    const video = document.getElementById('preview');
    const canvas = document.getElementById('canvas');
    const ctx = canvas.getContext('2d');
    const status = document.getElementById('status');

    navigator.mediaDevices.getUserMedia({ video: { facingMode: "environment" } })
    .then(stream => {
        video.srcObject = stream;

        video.addEventListener('loadedmetadata', () => {
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;

            const scan = () => {
                ctx.drawImage(video, 0, 0, canvas.width, canvas.height);
                const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(imageData.data, imageData.width, imageData.height);

                if (code) {
                    status.textContent = 'QR Ditemukan! Redirect...';
                    // Kirim kode ke backend
                    const form = document.createElement('form');
                    form.method = 'POST';
                    form.style.display = 'none';
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = 'kode_qr';
                    input.value = code.data;
                    form.appendChild(input);
                    document.body.appendChild(form);
                    form.submit();
                } else {
                    requestAnimationFrame(scan);
                }
            };

            requestAnimationFrame(scan);
        });
    })
    .catch(err => {
        console.error("Error accessing camera: ", err);
        status.textContent = 'Gagal mengakses kamera.';
        status.className = 'text-red-600';
    });
</script>

</body>
</html>