-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 23 Sep 2026 pada 12.39
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `kue_subuh`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `detail_pesanan`
--

CREATE TABLE `detail_pesanan` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `qty` int(11) NOT NULL,
  `harga` int(11) NOT NULL,
  `subtotal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `detail_pesanan`
--

INSERT INTO `detail_pesanan` (`id`, `pesanan_id`, `produk_id`, `qty`, `harga`, `subtotal`) VALUES
(1, 1, 11, 5, 2500, 12500),
(2, 1, 12, 4, 2500, 10000),
(3, 1, 13, 4, 2000, 8000),
(4, 2, 1, 45, 2000, 90000),
(5, 3, 12, 40, 2500, 100000),
(6, 4, 11, 7, 2500, 17500),
(7, 4, 12, 7, 2500, 17500),
(8, 5, 13, 10, 2000, 20000),
(9, 6, 13, 22, 2000, 44000),
(10, 7, 11, 14, 2500, 35000),
(11, 8, 10, 40, 2500, 100000),
(16, 10, 7, 20, 2000, 40000),
(17, 11, 1, 12, 2000, 24000),
(18, 11, 13, 10, 2000, 20000),
(19, 12, 10, 5, 2500, 12500),
(20, 12, 11, 9, 2500, 22500),
(21, 13, 2, 37, 3000, 111000),
(22, 13, 5, 45, 3000, 135000),
(23, 14, 4, 35, 2500, 87500),
(24, 15, 12, 8, 2500, 20000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `kontak`
--

CREATE TABLE `kontak` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `pesan` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifikasi`
--

CREATE TABLE `notifikasi` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `judul` varchar(100) NOT NULL,
  `pesan` text NOT NULL,
  `icon` varchar(20) DEFAULT '?',
  `dibaca` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `notifikasi`
--

INSERT INTO `notifikasi` (`id`, `user_id`, `judul`, `pesan`, `icon`, `dibaca`, `created_at`) VALUES
(15, 5, 'Pesanan dikonfirmasi', 'Kue Subuh Anda sedang dipanggang oleh tim kami.', '🥐', 1, '2026-09-20 05:35:14'),
(16, 5, 'Pesanan dalam perjalanan', 'Kurir sedang menuju alamat Anda.', '🚚', 1, '2026-09-20 05:35:17'),
(17, 5, 'Pesanan selesai', 'Terima kasih telah berbelanja di Kue Subuh ❤️', '✅', 1, '2026-09-20 05:35:19'),
(18, 3, 'Pesanan dikonfirmasi', 'Kue Subuh Anda sedang dipanggang oleh tim kami.', '🥐', 1, '2026-09-20 05:57:34'),
(19, 6, 'Pesanan dikonfirmasi', 'Kue Subuh Anda sedang dipanggang oleh tim kami.', '🥐', 1, '2026-09-20 05:57:38'),
(20, 6, 'Pesanan dikonfirmasi', 'Kue Subuh Anda sedang dipanggang oleh tim kami.', '🥐', 1, '2026-09-20 05:57:41'),
(21, 3, 'Pesanan siap diambil', 'Silakan datang ke toko untuk mengambil pesanan Anda.', '🏪', 1, '2026-09-20 05:57:48'),
(22, 6, 'Pesanan dalam perjalanan', 'Kurir sedang menuju alamat Anda.', '🚚', 1, '2026-09-20 05:57:52'),
(23, 6, 'Pesanan dalam perjalanan', 'Kurir sedang menuju alamat Anda.', '🚚', 1, '2026-09-20 05:57:55'),
(24, 3, 'Pesanan selesai', 'Terima kasih telah berbelanja di Kue Subuh ❤️', '✅', 1, '2026-09-20 05:58:04'),
(25, 6, 'Pesanan selesai', 'Terima kasih telah berbelanja di Kue Subuh ❤️', '✅', 1, '2026-09-20 05:58:09'),
(26, 6, 'Pesanan selesai', 'Terima kasih telah berbelanja di Kue Subuh ❤️', '✅', 1, '2026-09-20 05:58:12'),
(27, 7, 'Pesanan dikonfirmasi', 'Kue Subuh Anda sedang dipanggang oleh tim kami.', '🥐', 0, '2026-09-21 12:22:48'),
(28, 7, 'Pesanan dalam perjalanan', 'Kurir sedang menuju alamat Anda.', '🚚', 0, '2026-09-21 12:22:51'),
(29, 7, 'Pesanan selesai', 'Terima kasih telah berbelanja di Kue Subuh ❤️', '✅', 0, '2026-09-21 12:22:53');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemasukan`
--

CREATE TABLE `pemasukan` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) NOT NULL,
  `nominal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pemasukan`
--

INSERT INTO `pemasukan` (`id`, `tanggal`, `keterangan`, `nominal`) VALUES
(1, '2026-09-19', 'Pesanan #002', 85000),
(2, '2026-09-19', 'Pesanan #003', 95000),
(3, '2026-09-19', 'Pesanan #004', 33000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pemasukan_bulanan`
--

CREATE TABLE `pemasukan_bulanan` (
  `id` int(11) NOT NULL,
  `nomor_pesanan` varchar(20) DEFAULT NULL,
  `nama_penerima` varchar(100) DEFAULT NULL,
  `total` int(11) DEFAULT NULL,
  `tanggal` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pemasukan_bulanan`
--

INSERT INTO `pemasukan_bulanan` (`id`, `nomor_pesanan`, `nama_penerima`, `total`, `tanggal`) VALUES
(1, '002', 'abdul', 85000, '2026-09-19'),
(2, '003', 'abdul', 95000, '2026-09-19'),
(3, '004', 'abdul', 33000, '2026-09-19'),
(4, '007', 'abdul', 33000, '2026-09-19'),
(5, '008', 'abdul', 110000, '2026-09-19'),
(6, '010', 'jule', 40000, '2026-09-20'),
(7, '011', 'abdul', 39000, '2026-09-20'),
(8, '012', 'bahlil', 45000, '2026-09-20'),
(9, '013', 'bahlil', 261000, '2026-09-20'),
(10, '014', 'Nurmagomedov', 102500, '2026-09-21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pembayaran`
--

CREATE TABLE `pembayaran` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) DEFAULT NULL,
  `metode` enum('Transfer','COD') DEFAULT NULL,
  `status` enum('Belum Bayar','Sudah Bayar') DEFAULT 'Belum Bayar'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengeluaran`
--

CREATE TABLE `pengeluaran` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `keterangan` varchar(100) NOT NULL,
  `nominal` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengeluaran`
--

INSERT INTO `pengeluaran` (`id`, `tanggal`, `keterangan`, `nominal`) VALUES
(1, '2026-09-19', 'beli bahan\"', 400000);

-- --------------------------------------------------------

--
-- Struktur dari tabel `pengeluaran_bulanan`
--

CREATE TABLE `pengeluaran_bulanan` (
  `id` int(11) NOT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `nominal` int(11) DEFAULT NULL,
  `tanggal` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pengeluaran_bulanan`
--

INSERT INTO `pengeluaran_bulanan` (`id`, `keterangan`, `nominal`, `tanggal`) VALUES
(1, 'beli bahan\"', 400000, '2026-09-19'),
(2, 'beli bahan\"', 300000, '2026-09-20'),
(3, 'beli tepung', 50000, '2026-09-21');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pesanan`
--

CREATE TABLE `pesanan` (
  `id` int(11) NOT NULL,
  `nomor_pesanan` varchar(20) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `nama_penerima` varchar(100) DEFAULT NULL,
  `no_hp` varchar(20) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `tanggal_ambil` date DEFAULT NULL,
  `metode_bayar` varchar(50) NOT NULL,
  `total` int(11) NOT NULL,
  `status` enum('Menunggu','Diproses','Siap Diambil','Diantar','Selesai','Dibatalkan') NOT NULL DEFAULT 'Menunggu',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `kurir` varchar(50) NOT NULL DEFAULT 'ShopeeFood',
  `jarak` int(11) DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `pesanan`
--

INSERT INTO `pesanan` (`id`, `nomor_pesanan`, `user_id`, `nama_penerima`, `no_hp`, `alamat`, `tanggal_ambil`, `metode_bayar`, `total`, `status`, `created_at`, `kurir`, `jarak`) VALUES
(1, '001', 3, 'abdul', '08123456789', 'JL. SNJNSJ', NULL, 'Transfer Bank', 28500, 'Dibatalkan', '2026-09-19 04:41:36', 'ShopeeFood', 0),
(2, '002', 3, 'abdul', '1234567890', 'jl', NULL, 'Transfer Bank', 85000, 'Selesai', '2026-09-19 04:55:58', 'Ambil di Tempat', 0),
(3, '003', 3, 'abdul', '1234567890', 'jl', NULL, 'Transfer Bank', 95000, 'Selesai', '2026-09-19 06:17:01', 'ShopeeFood', 0),
(4, '004', 3, 'abdul', '1234567890', 'jl.', NULL, 'Transfer Bank', 33000, 'Selesai', '2026-09-19 07:04:55', 'ShopeeFood', 0),
(5, '005', 3, 'abdul', '08123456789', 'jl. tengah', NULL, 'Transfer Bank', 23000, 'Selesai', '2026-09-19 07:33:31', 'Delivery', 0),
(6, '006', 3, 'abdul', '08123456789', 'jl. kesiangan', NULL, 'Transfer Bank', 42000, 'Selesai', '2026-09-19 08:01:56', 'Delivery', 0),
(7, '007', 3, 'abdul', '08123456789', 'jl. keadilan', NULL, 'Transfer Bank', 33000, 'Selesai', '2026-09-19 08:51:56', 'Delivery', 0),
(8, '008', 3, 'abdul', '08123456789', 'jl. keadilan', NULL, 'Transfer Bank', 110000, 'Diproses', '2026-09-19 15:28:26', 'SPX Express', 0),
(10, '010', 5, 'jule', '098764321', 'jl. sapri', NULL, 'Transfer Bank', 40000, 'Selesai', '2026-09-20 05:33:21', 'Delivery', 0),
(11, '011', 3, 'abdul', '1234567890', 'jl. kemanusiaan', NULL, 'Transfer Bank', 39000, 'Selesai', '2026-09-20 05:51:20', 'Ambil di Tempat', 0),
(12, '012', 6, 'bahlil', '087887657890', 'Jl. ESDM', NULL, 'QRIS', 45000, 'Selesai', '2026-09-20 05:55:11', 'SPX Express', 0),
(13, '013', 6, 'bahlil', '087887657890', 'Jl. ESDM', NULL, 'Transfer Bank', 261000, 'Selesai', '2026-09-20 05:57:04', 'SPX Express', 0),
(14, '014', 7, 'Nurmagomedov', '09533463690', 'jl. dagestan', NULL, 'Transfer Bank', 102500, 'Selesai', '2026-09-21 12:22:16', 'SPX Express', 0),
(15, '015', 3, 'abdul', '08123456789', 'jl. kan', NULL, 'Transfer Bank', 20000, 'Menunggu', '2026-09-23 07:59:24', 'Ambil di Tempat', 0);

-- --------------------------------------------------------

--
-- Struktur dari tabel `produk`
--

CREATE TABLE `produk` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `deskripsi` text DEFAULT NULL,
  `harga` int(11) NOT NULL,
  `stok` int(11) DEFAULT 0,
  `gambar` varchar(255) DEFAULT NULL,
  `kategori` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `terjual` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `produk`
--

INSERT INTO `produk` (`id`, `nama`, `deskripsi`, `harga`, `stok`, `gambar`, `kategori`, `created_at`, `terjual`) VALUES
(1, 'Putu Ayu', 'Kue kukus lembut bertekstur bolu rasa pandan hijau, diberi toping kelapa parut kukus yang sedikit asin gurih di bagian atasnya.', 2000, 30, 'Putu Ayu.jpeg', NULL, '2026-09-18 12:54:39', 117),
(2, 'Nagasari', 'Kue kukus kenyal dari adonan tepung beras dan santan dengan isian potongan pisang manis di tengahnya, dibungkus rapi daun pisang.', 3000, 8, 'Nagasari.jpeg', NULL, '2026-09-18 13:08:40', 37),
(3, 'Pastel ', 'Pastry goreng renyah berbentuk ulir dengan isian tumis kentang, wortel, bihun, dan telur rebus. Cocok dimakan dengan cabai rawit.', 3000, 32, 'Pastel.jpeg', NULL, '2026-09-18 13:09:29', 0),
(4, 'Onde-Onde', 'Bola ketan kenyal berlapis biji wijen renyah di luar, dengan isian pasta kacang hijau halus yang manis dan padat.', 2500, 0, 'Onde.jpeg', NULL, '2026-09-18 14:34:07', 35),
(5, 'Lemper Ayam', 'Olahan beras ketan gurih berbumbu santan dengan isian ayam suwir manis-gurih, dibungkus daun pisang lalu dibakar aromatis.', 3000, 0, 'Lemper Ayam.jpeg', NULL, '2026-09-18 14:34:48', 45),
(6, 'Klepon', 'Bola-bola tepung ketan hijau beraroma pandan dengan isian gula merah cair yang meletus di mulut, dilapisi parutan kelapa gurih.\r\n', 1500, 50, 'Klepon.jpeg', NULL, '2026-09-18 14:35:44', 0),
(7, 'cucur', 'Kue goreng khas berserat dengan bagian tengah tebal empuk dan pinggiran renyah (grendel), manis legit dari gula jawa.', 2000, 26, 'cucur.jpeg', NULL, '2026-09-18 14:38:38', 20),
(8, 'Kue Barongko ', 'Olahan adonan tepung dan santan rasa pandan hijau yang lembut dengan irisan pisang manis di atasnya, dibungkus plastik mika rapi.', 2500, 45, 'WhatsApp Image 2026-09-18 at 11.32.58.jpeg', NULL, '2026-09-18 14:39:42', 15),
(9, 'Donat Kampung Gula Halus', 'Donat goreng klasik bertekstur empuk dan mengembang sempurna dengan taburan gula halus yang manis dan segar.', 2000, 45, 'WhatsApp Image 2026-09-18 at 11.32.59.jpeg', NULL, '2026-09-18 14:40:36', 15),
(10, 'Ketan Serundeng', 'Olahan beras ketan putih gurih berbentuk bulat yang ditaburi serundeng kelapa sangrai berbumbu manis pedas gurih.\r\n', 2500, 5, 'WhatsApp Image 2026-09-18 at 11.32.59 (1).jpeg', NULL, '2026-09-18 14:41:38', 45),
(11, 'Kue Lumpur', 'Kue panggang bertekstur sangat lembut dan lumer berbahan kentang dan santan, diberi taburan keju parut serta kismis di atasnya.\r\n', 2500, 20, 'WhatsApp Image 2026-09-18 at 11.33.00.jpeg', NULL, '2026-09-18 14:42:44', 30),
(12, 'Kue Lapis Pelangi', 'Kue kukus manis bertekstur sangat kenyal dan lembut dengan lapisan warna-warni pelangi yang dibuat selapis demi selapis dari adonan tepung beras dan santan.', 2500, 39, 'WhatsApp Image 2026-09-18 at 12.00.20.jpeg', NULL, '2026-09-18 14:43:42', 106),
(13, 'Getuk Lindri', 'Jajanan tradisional olahan singkong kukus yang dihaluskan bersama gula dan pewarna makanan, dicetak bergaris-garis manis, lalu disajikan dengan taburan kelapa parut gurih.', 2000, 8, 'WhatsApp Image 2026-09-18 at 12.00.20 (1).jpeg', NULL, '2026-09-18 14:44:26', 42);

-- --------------------------------------------------------

--
-- Struktur dari tabel `reset_harian`
--

CREATE TABLE `reset_harian` (
  `id` int(11) NOT NULL,
  `tanggal` date NOT NULL,
  `pemasukan` int(11) NOT NULL,
  `pengeluaran` int(11) NOT NULL,
  `laba` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `reset_harian`
--

INSERT INTO `reset_harian` (`id`, `tanggal`, `pemasukan`, `pengeluaran`, `laba`) VALUES
(1, '2026-09-20', 385000, 300000, 85000),
(2, '2026-09-19', 356000, 400000, -44000),
(3, '2026-09-21', 102500, 50000, 52500);

-- --------------------------------------------------------

--
-- Struktur dari tabel `review`
--

CREATE TABLE `review` (
  `id` int(11) NOT NULL,
  `pesanan_id` int(11) NOT NULL,
  `produk_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `komentar` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `review`
--

INSERT INTO `review` (`id`, `pesanan_id`, `produk_id`, `user_id`, `rating`, `komentar`, `created_at`) VALUES
(1, 4, 11, 3, 5, 'kue sangat enak', '2026-09-19 07:06:43'),
(2, 9, 1, 5, 5, 'putu ayu ini sangat lezat dan bergizi', '2026-09-20 05:32:41'),
(3, 10, 7, 5, 5, 'cucur di kue subuh ini sangat enak lezat dan bergizi', '2026-09-20 05:37:31'),
(4, 12, 10, 6, 5, 'hmm cocok si ketan serundeng dijadikan untuk menu MBG', '2026-09-21 11:47:27'),
(5, 13, 2, 6, 5, 'beuh pisangnya kaya pake pisang varigata ajib bangetttt', '2026-09-21 12:03:20'),
(6, 14, 4, 7, 5, 'Очень вкусно! Мне очень понравился этот онде-онде. Тесто мягкое, а начинка сладкая и ароматная. Кунжут сверху добавляет приятный вкус. Обязательно попробую ещё раз!', '2026-09-21 12:29:43');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','customer') DEFAULT 'customer',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `nama`, `email`, `password`, `role`, `created_at`) VALUES
(1, '', 'admin@gmail.com', 'e10adc3949ba59abbe56e057f20f883e', 'admin', '2026-09-18 12:36:41'),
(2, 'saiful', 'saiful@gmail.com', 'a152e841783914146e4bcd4f39100686', 'customer', '2026-09-18 15:40:47'),
(3, 'abdul', 'abdul@gmail.com', '02c75fb22c75b23dc963c7eb91a062cc', 'customer', '2026-09-18 16:33:11'),
(5, 'jule', 'jule@gmail.com', 'a152e841783914146e4bcd4f39100686', 'customer', '2026-09-20 05:00:22'),
(6, 'bahlil', 'bahlil@gmail.com', '570e6efc1224b78ad964d1003e725f25', 'customer', '2026-09-20 05:53:28'),
(7, 'Nurmagomedov', 'nurmagomedov@gmail.com', 'd58db2cdb7b0edbfdef9df7928ddf82f', 'customer', '2026-09-21 12:19:47');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pesanan_id` (`pesanan_id`),
  ADD KEY `produk_id` (`produk_id`);

--
-- Indeks untuk tabel `kontak`
--
ALTER TABLE `kontak`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pemasukan`
--
ALTER TABLE `pemasukan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pemasukan_bulanan`
--
ALTER TABLE `pemasukan_bulanan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pengeluaran`
--
ALTER TABLE `pengeluaran`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pengeluaran_bulanan`
--
ALTER TABLE `pengeluaran_bulanan`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nomor_pesanan` (`nomor_pesanan`),
  ADD KEY `user_id` (`user_id`);

--
-- Indeks untuk tabel `produk`
--
ALTER TABLE `produk`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `reset_harian`
--
ALTER TABLE `reset_harian`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `review`
--
ALTER TABLE `review`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT untuk tabel `kontak`
--
ALTER TABLE `kontak`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `notifikasi`
--
ALTER TABLE `notifikasi`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT untuk tabel `pemasukan`
--
ALTER TABLE `pemasukan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT untuk tabel `pemasukan_bulanan`
--
ALTER TABLE `pemasukan_bulanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT untuk tabel `pembayaran`
--
ALTER TABLE `pembayaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pengeluaran`
--
ALTER TABLE `pengeluaran`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT untuk tabel `pengeluaran_bulanan`
--
ALTER TABLE `pengeluaran_bulanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT untuk tabel `produk`
--
ALTER TABLE `produk`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT untuk tabel `reset_harian`
--
ALTER TABLE `reset_harian`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `review`
--
ALTER TABLE `review`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `detail_pesanan`
--
ALTER TABLE `detail_pesanan`
  ADD CONSTRAINT `detail_pesanan_ibfk_1` FOREIGN KEY (`pesanan_id`) REFERENCES `pesanan` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `detail_pesanan_ibfk_2` FOREIGN KEY (`produk_id`) REFERENCES `produk` (`id`);

--
-- Ketidakleluasaan untuk tabel `pesanan`
--
ALTER TABLE `pesanan`
  ADD CONSTRAINT `pesanan_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
