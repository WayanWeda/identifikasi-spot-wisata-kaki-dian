-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 13 Apr 2026 pada 14.29
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `db_wisata`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `fasilitas`
--

CREATE TABLE `fasilitas` (
  `id_fasilitas` int(11) NOT NULL,
  `id_wisata` int(11) DEFAULT NULL,
  `nama_fasilitas` varchar(100) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `fasilitas`
--

INSERT INTO `fasilitas` (`id_fasilitas`, `id_wisata`, `nama_fasilitas`, `keterangan`) VALUES
(2, 2, 'Tempat Makan', 'loremipsum'),
(3, 4, 'WC', 'lorem');

-- --------------------------------------------------------

--
-- Struktur dari tabel `galeri`
--

CREATE TABLE `galeri` (
  `id_galeri` int(11) NOT NULL,
  `id_wisata` int(11) DEFAULT NULL,
  `id_spot` int(11) DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `galeri`
--

INSERT INTO `galeri` (`id_galeri`, `id_wisata`, `id_spot`, `foto`, `keterangan`) VALUES
(2, 2, 2, '69dccaf702208_1776077559.jpg', 'lorem ipsum'),
(3, 3, 4, '69dccb02d5b25_1776077570.jpg', 'lorem ipsum'),
(4, 4, NULL, '69dccb0e67b46_1776077582.jpg', 'lorem ipsum'),
(5, 2, 3, '69dcd1adea0fb_1776079277.jpg', 'lorem'),
(6, 3, NULL, '69dcd1bbc0cfe_1776079291.png', 'lorem'),
(8, 2, 2, '69dcd1eed6a45_1776079342.jpg', 'lorem'),
(9, 3, 4, '69dcd1fba6cdb_1776079355.jpg', 'lorem'),
(10, 4, 5, '69dcd34f6b38a_1776079695.jpg', 'lorem');

-- --------------------------------------------------------

--
-- Struktur dari tabel `log_scan_qr`
--

CREATE TABLE `log_scan_qr` (
  `id_log` int(11) NOT NULL,
  `id_qr` int(11) DEFAULT NULL,
  `id_user` int(11) DEFAULT NULL,
  `waktu_scan` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `log_scan_qr`
--

INSERT INTO `log_scan_qr` (`id_log`, `id_qr`, `id_user`, `waktu_scan`) VALUES
(1, 4, 1, '2026-04-13 11:42:55');

-- --------------------------------------------------------

--
-- Struktur dari tabel `qr_code`
--

CREATE TABLE `qr_code` (
  `id_qr` int(11) NOT NULL,
  `id_spot` int(11) DEFAULT NULL,
  `kode_qr` text NOT NULL,
  `url_redirect` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `qr_code`
--

INSERT INTO `qr_code` (`id_qr`, `id_spot`, `kode_qr`, `url_redirect`, `created_at`) VALUES
(2, 2, '5025675a23b494709ad120e1a734860c', 'https://ksdae.kehutanan.go.id/kawasan-konservasi/100245038/', '2026-04-13 10:29:10'),
(3, 3, '30dfe38adf6190992dfbfde610761e9a', 'https://indonesiakaya.com/pustaka-indonesia/pulau-bunaken-pesona-laut-sulawesi-utara-yang-mendunia/', '2026-04-13 10:34:43'),
(4, 4, 'b85d66e95290584dd600e6a9567f034d', 'https://www.traveloka.com/id-id/explore/activities/bagaimana-cara-menuju-pulau-bunaken-dari-manado-ta/570867', '2026-04-13 10:37:45');

-- --------------------------------------------------------

--
-- Struktur dari tabel `spot_wisata`
--

CREATE TABLE `spot_wisata` (
  `id_spot` int(11) NOT NULL,
  `id_wisata` int(11) DEFAULT NULL,
  `nama_spot` varchar(150) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `foto` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `spot_wisata`
--

INSERT INTO `spot_wisata` (`id_spot`, `id_wisata`, `nama_spot`, `deskripsi`, `foto`) VALUES
(2, 2, 'Taman Kupu-Kupu', 'lorem ipsum', NULL),
(3, 2, 'Camping Ground', 'lorem ipsum', NULL),
(4, 3, 'Mata Air Tambun', 'lorem ipsum', NULL),
(5, 4, 'Sports Hall', 'lorem', NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `ulasan`
--

CREATE TABLE `ulasan` (
  `id_ulasan` int(11) NOT NULL,
  `id_user` int(11) DEFAULT NULL,
  `id_wisata` int(11) DEFAULT NULL,
  `rating` int(11) DEFAULT NULL CHECK (`rating` between 1 and 5),
  `komentar` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `ulasan`
--

INSERT INTO `ulasan` (`id_ulasan`, `id_user`, `id_wisata`, `rating`, `komentar`, `created_at`) VALUES
(1, 1, 2, 5, 'Lorem ipsum dolor', '2026-04-13 11:54:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `foto` varchar(255) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','wisatawan') DEFAULT 'wisatawan',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `foto`, `password`, `role`, `created_at`) VALUES
(1, 'Wayan Weda', 'wayanweda@gmail.com', 'profil_1_69dcd87115d4a.jpg', '$2y$10$tNiHd8hfDaHZmSkoKn71.OSGMu3p/PP4TUjx9Iobql1xHfSAxl5xC', 'wisatawan', '2026-04-13 09:28:16'),
(3, 'Kadek', 'jeremy@gmail.com', NULL, '$2y$10$EhH1jTIMrwe3WhgI3XJRKOZzN3am0aCLGvsd/3ooTpalx5l/dr7/W', 'admin', '2026-04-13 11:15:46');

-- --------------------------------------------------------

--
-- Struktur dari tabel `wisata`
--

CREATE TABLE `wisata` (
  `id_wisata` int(11) NOT NULL,
  `nama_wisata` varchar(150) NOT NULL,
  `lokasi` varchar(255) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `latitude` decimal(10,6) DEFAULT NULL,
  `longitude` decimal(10,6) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `wisata`
--

INSERT INTO `wisata` (`id_wisata`, `nama_wisata`, `lokasi`, `deskripsi`, `latitude`, `longitude`, `created_at`) VALUES
(2, 'Kaki Dian', 'Minahasa Utara', 'lorem ipsum', 1.437000, 124.993050, '2026-04-13 10:20:19'),
(3, 'Tambun', 'Minahasa Utara', 'lorem ipsum', 1555.000000, 9999.999999, '2026-04-13 10:37:08'),
(4, 'UNKLAB', 'Minahasa Utara', 'lorem ipsum', 1000.000000, 1100.000000, '2026-04-13 10:52:12');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `fasilitas`
--
ALTER TABLE `fasilitas`
  ADD PRIMARY KEY (`id_fasilitas`),
  ADD KEY `id_wisata` (`id_wisata`);

--
-- Indeks untuk tabel `galeri`
--
ALTER TABLE `galeri`
  ADD PRIMARY KEY (`id_galeri`),
  ADD KEY `id_wisata` (`id_wisata`),
  ADD KEY `fk_galeri_spot` (`id_spot`);

--
-- Indeks untuk tabel `log_scan_qr`
--
ALTER TABLE `log_scan_qr`
  ADD PRIMARY KEY (`id_log`),
  ADD KEY `id_qr` (`id_qr`),
  ADD KEY `id_user` (`id_user`);

--
-- Indeks untuk tabel `qr_code`
--
ALTER TABLE `qr_code`
  ADD PRIMARY KEY (`id_qr`),
  ADD KEY `id_spot` (`id_spot`);

--
-- Indeks untuk tabel `spot_wisata`
--
ALTER TABLE `spot_wisata`
  ADD PRIMARY KEY (`id_spot`),
  ADD KEY `id_wisata` (`id_wisata`);

--
-- Indeks untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD PRIMARY KEY (`id_ulasan`),
  ADD KEY `id_user` (`id_user`),
  ADD KEY `id_wisata` (`id_wisata`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indeks untuk tabel `wisata`
--
ALTER TABLE `wisata`
  ADD PRIMARY KEY (`id_wisata`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `fasilitas`
--
ALTER TABLE `fasilitas`
  MODIFY `id_fasilitas` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `galeri`
--
ALTER TABLE `galeri`
  MODIFY `id_galeri` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `log_scan_qr`
--
ALTER TABLE `log_scan_qr`
  MODIFY `id_log` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `qr_code`
--
ALTER TABLE `qr_code`
  MODIFY `id_qr` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `spot_wisata`
--
ALTER TABLE `spot_wisata`
  MODIFY `id_spot` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  MODIFY `id_ulasan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `wisata`
--
ALTER TABLE `wisata`
  MODIFY `id_wisata` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `fasilitas`
--
ALTER TABLE `fasilitas`
  ADD CONSTRAINT `fasilitas_ibfk_1` FOREIGN KEY (`id_wisata`) REFERENCES `wisata` (`id_wisata`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `galeri`
--
ALTER TABLE `galeri`
  ADD CONSTRAINT `fk_galeri_spot` FOREIGN KEY (`id_spot`) REFERENCES `spot_wisata` (`id_spot`) ON DELETE CASCADE,
  ADD CONSTRAINT `galeri_ibfk_1` FOREIGN KEY (`id_wisata`) REFERENCES `wisata` (`id_wisata`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `log_scan_qr`
--
ALTER TABLE `log_scan_qr`
  ADD CONSTRAINT `log_scan_qr_ibfk_1` FOREIGN KEY (`id_qr`) REFERENCES `qr_code` (`id_qr`),
  ADD CONSTRAINT `log_scan_qr_ibfk_2` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `qr_code`
--
ALTER TABLE `qr_code`
  ADD CONSTRAINT `qr_code_ibfk_1` FOREIGN KEY (`id_spot`) REFERENCES `spot_wisata` (`id_spot`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `spot_wisata`
--
ALTER TABLE `spot_wisata`
  ADD CONSTRAINT `spot_wisata_ibfk_1` FOREIGN KEY (`id_wisata`) REFERENCES `wisata` (`id_wisata`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `ulasan`
--
ALTER TABLE `ulasan`
  ADD CONSTRAINT `ulasan_ibfk_1` FOREIGN KEY (`id_user`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `ulasan_ibfk_2` FOREIGN KEY (`id_wisata`) REFERENCES `wisata` (`id_wisata`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
