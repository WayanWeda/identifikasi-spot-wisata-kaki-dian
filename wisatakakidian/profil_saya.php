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

// Ambil data user
$stmt = $pdo->prepare("SELECT nama, email FROM users WHERE id = ?");
$stmt->execute([$id_user]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$user) {
    die("User tidak ditemukan.");
}

$pesan = '';

// Proses update profil
if (isset($_POST['update_profil'])) {
    $nama_baru = trim($_POST['nama']);
    $email_baru = trim($_POST['email']);

    // Cek apakah email sudah digunakan orang lain
    $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? AND id != ?");
    $stmt->execute([$email_baru, $id_user]);
    if ($stmt->rowCount() > 0) {
        $pesan = '<div class="p-2 bg-red-100 text-red-700 rounded">Email sudah digunakan oleh pengguna lain.</div>';
    } else {
        $stmt = $pdo->prepare("UPDATE users SET nama = ?, email = ? WHERE id = ?");
        $stmt->execute([$nama_baru, $email_baru, $id_user]);
        $_SESSION['nama'] = $nama_baru;
        $pesan = '<div class="p-2 bg-green-100 text-green-700 rounded">Profil berhasil diperbarui.</div>';
    }
}

// Proses ubah password
if (isset($_POST['ubah_password'])) {
    $pass_lama = $_POST['pass_lama'];
    $pass_baru = $_POST['pass_baru'];
    $konfirmasi_pass = $_POST['konfirmasi_pass'];

    // Ambil password lama dari db
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id = ?");
    $stmt->execute([$id_user]);
    $hash = $stmt->fetchColumn();

    if (!password_verify($pass_lama, $hash)) {
        $pesan = '<div class="p-2 bg-red-100 text-red-700 rounded">Password lama salah.</div>';
    } elseif ($pass_baru !== $konfirmasi_pass) {
        $pesan = '<div class="p-2 bg-red-100 text-red-700 rounded">Konfirmasi password tidak cocok.</div>';
    } else {
        $hash_baru = password_hash($pass_baru, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
        $stmt->execute([$hash_baru, $id_user]);
        $pesan = '<div class="p-2 bg-green-100 text-green-700 rounded">Password berhasil diubah.</div>';
    }
}

// Proses upload foto profil
if (isset($_FILES['foto'])) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0755, true);
    }

    $nama_file = $_FILES['foto']['name'];
    $tmp_file = $_FILES['foto']['tmp_name'];
    $file_ext = strtolower(pathinfo($nama_file, PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'gif'];

    if (in_array($file_ext, $allowed_ext)) {
        $file_baru = 'profil_' . $id_user . '_' . uniqid() . '.' . $file_ext;
        $target_file = $target_dir . $file_baru;

        if (move_uploaded_file($tmp_file, $target_file)) {
            // Hapus foto lama jika ada
            // Kita asumsikan kolom foto ada di tabel users
            // Jika tidak, anda bisa menambahkan kolom foto: ALTER TABLE users ADD COLUMN foto VARCHAR(255);
            // Untuk demo, kita skip hapus foto lama
            $stmt = $pdo->prepare("UPDATE users SET foto = ? WHERE id = ?");
            $stmt->execute([$file_baru, $id_user]);
            $pesan = '<div class="p-2 bg-green-100 text-green-700 rounded">Foto profil berhasil diupload.</div>';
        } else {
            $pesan = '<div class="p-2 bg-red-100 text-red-700 rounded">Gagal mengupload foto.</div>';
        }
    } else {
        $pesan = '<div class="p-2 bg-red-100 text-red-700 rounded">Format foto tidak didukung. Gunakan JPG, PNG, atau GIF.</div>';
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - Dashboard Wisatawan</title>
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
            <li><a href="profil_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg bg-blue-100 text-blue-600 font-medium"><span>👤</span> <span>Profil Saya</span></a></li>
            <li><a href="ulasan_saya.php" class="flex items-center space-x-3 px-3 py-2 rounded-lg hover:bg-gray-100 text-gray-700"><span>⭐</span> <span>Ulasan Saya</span></a></li>
        </ul>
    </aside>

    <!-- Main Content -->
    <main class="flex-1 p-6">
        <div class="bg-white rounded-lg shadow p-6">
            <h2 class="text-2xl font-bold mb-4">Profil Saya</h2>

            <?php if ($pesan): ?>
                <?php echo $pesan; ?>
            <?php endif; ?>

            <!-- Upload Foto Profil -->
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-3">Foto Profil</h3>
                <form method="POST" enctype="multipart/form-data" class="flex items-center space-x-4">
                    <img src="uploads/profil_<?php echo $id_user; ?>_*.*" onerror="this.src='https://via.placeholder.com/100x100';this.onerror=null;" alt="Foto Profil" class="w-16 h-16 rounded-full object-cover">
                    <div>
                        <input type="file" name="foto" accept="image/*" class="mb-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded hover:bg-blue-700">Upload</button>
                    </div>
                </form>
            </div>

            <!-- Form Edit Profil -->
            <div class="mb-8">
                <h3 class="text-lg font-semibold mb-3">Edit Profil</h3>
                <form method="POST">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700">Nama Lengkap</label>
                            <input type="text" name="nama" value="<?php echo htmlspecialchars($user['nama']); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded">
                        </div>
                        <div>
                            <label class="block text-gray-700">Email</label>
                            <input type="email" name="email" value="<?php echo htmlspecialchars($user['email']); ?>" required class="w-full px-3 py-2 border border-gray-300 rounded">
                        </div>
                    </div>
                    <button type="submit" name="update_profil" class="px-4 py-2 bg-green-600 text-white rounded hover:bg-green-700">Simpan Profil</button>
                </form>
            </div>

            <!-- Form Ubah Password -->
            <div>
                <h3 class="text-lg font-semibold mb-3">Ubah Password</h3>
                <form method="POST">
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                        <div>
                            <label class="block text-gray-700">Password Lama</label>
                            <input type="password" name="pass_lama" required class="w-full px-3 py-2 border border-gray-300 rounded">
                        </div>
                        <div>
                            <label class="block text-gray-700">Password Baru</label>
                            <input type="password" name="pass_baru" required minlength="6" class="w-full px-3 py-2 border border-gray-300 rounded">
                        </div>
                        <div>
                            <label class="block text-gray-700">Konfirmasi Password</label>
                            <input type="password" name="konfirmasi_pass" required class="w-full px-3 py-2 border border-gray-300 rounded">
                        </div>
                    </div>
                    <button type="submit" name="ubah_password" class="px-4 py-2 bg-yellow-600 text-white rounded hover:bg-yellow-700">Ganti Password</button>
                </form>
            </div>
        </div>
    </main>
</div>

</body>
</html>