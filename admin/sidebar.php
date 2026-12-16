
<?php
$halamanAktif = basename($_SERVER['PHP_SELF']);

/* =========================
   KELOMPOK HALAMAN
========================= */
$kelompokHalaman = [

    // PRODUK
    'edit_produk.php' => 'produk.php',
    'tambah_produk.php' => 'produk.php',
    'hapus_produk.php' => 'produk.php',

    // PESANAN
    'detail_pesanan.php' => 'pesanan.php',
    'update_status.php' => 'pesanan.php',

    // LAPORAN KEUANGAN
    'keuangan_harian.php' => 'laporan_keuangan.php',
    'keuangan_bulanan.php' => 'laporan_keuangan.php',
    'reset_harian.php' => 'laporan_keuangan.php',

    // PELANGGAN
    'detail_pelanggan.php' => 'pelanggan.php',
    'edit_pelanggan.php' => 'pelanggan.php',

    // PEMBAYARAN
    'detail_pembayaran.php' => 'pembayaran.php',
    'verifikasi_pembayaran.php' => 'pembayaran.php',

    // METODE PEMBAYARAN
    'tambah_metode.php' => 'metode_pembayaran.php',
    'edit_metode.php' => 'metode_pembayaran.php',
    'hapus_metode.php' => 'metode_pembayaran.php'
];

if (isset($kelompokHalaman[$halamanAktif])) {
    $halamanAktif = $kelompokHalaman[$halamanAktif];
}

function menuAktif($namaFile) {
    global $halamanAktif;
    return $halamanAktif === $namaFile ? 'active' : '';
}
?>

<style>
.sidebar {
    box-sizing: border-box;
    flex: 0 0 270px;
    width: 270px;
    min-width: 270px;
    min-height: 100vh;
    padding: 26px 20px;
    background: #25254A;
    color: #fff;
    overflow-y: auto;
}

.sidebar h2 {
    margin: 0 0 30px;
    padding-left: 10px;
    color: #fff;
    font-family: Georgia, serif;
    font-size: 27px;
    font-weight: bold;
}

.sidebar .menu-title {
    margin: 27px 10px 12px;
    color: #c0b8d9;
    font-size: 10px;
    font-weight: 700;
    letter-spacing: 1.3px;
}

.sidebar a {
    display: block;
    box-sizing: border-box;
    margin-bottom: 6px;
    padding: 11px 12px;
    border-radius: 9px;
    color: #f5f3fb;
    text-decoration: none;
    font-size: 13px;
    line-height: 1.5;
    transition: .2s ease;
}

.sidebar a:hover {
    background: rgba(255,255,255,.10);
    color: #fff;
    transform: translateX(2px);
}

.sidebar a.active {
    background: #B58B45;
    color: #fff;
    box-shadow: 0 3px 10px rgba(0,0,0,.12);
}

.sidebar .menu-description {
    display: block;
    margin-top: 2px;
    font-size: 9px;
    color: #c7c4d9;
    font-weight: 400;
    line-height: 1.4;
}

.sidebar a.active .menu-description {
    color: #fff0d5;
}

@media(max-width:768px) {
    .sidebar {
        flex: none;
        width: 100%;
        min-width: 0;
        min-height: auto;
        padding: 22px 20px;
    }

    .sidebar h2 {
        margin-bottom: 22px;
        font-size: 26px;
    }

    .sidebar .menu-title {
        margin-top: 20px;
    }
}
</style>

<aside class="sidebar">

    <h2>Kue Subuh</h2>

    <!-- DASHBOARD -->
    <p class="menu-title">RINGKASAN BISNIS</p>

    <a href="dashboard.php" class="<?= menuAktif('dashboard.php') ?>">
        📊 Dashboard
        <span class="menu-description">Ringkasan aktivitas toko</span>
    </a>


    <!-- OPERASIONAL TOKO -->
    <p class="menu-title">OPERASIONAL TOKO</p>

    <a href="produk.php" class="<?= menuAktif('produk.php') ?>">
        📦 Manajemen Produk
        <span class="menu-description">Tambah, edit, dan kelola produk</span>
    </a>

    <a href="kategori.php" class="<?= menuAktif('kategori.php') ?>">
        🗂️ Manajemen Kategori
        <span class="menu-description">Pengelompokan kategori produk</span>
    </a>

    <a href="pesanan.php" class="<?= menuAktif('pesanan.php') ?>">
        🛍️ Manajemen Pesanan
        <span class="menu-description">Kelola pesanan pelanggan</span>
    </a>

    <a href="pengiriman.php" class="<?= menuAktif('pengiriman.php') ?>">
        🚚 Manajemen Pengiriman
        <span class="menu-description">Pantau proses pengiriman</span>
    </a>

    <a href="pengembalian.php" class="<?= menuAktif('pengembalian.php') ?>">
        ↩️ Pengembalian & Penukaran
        <span class="menu-description">Kelola retur dan penukaran</span>
    </a>


    <!-- PELANGGAN -->
    <p class="menu-title">MANAJEMEN PELANGGAN</p>

    <a href="pelanggan.php" class="<?= menuAktif('pelanggan.php') ?>">
        👥 Manajemen Pelanggan
        <span class="menu-description">Data dan akun pelanggan</span>
    </a>

    <a href="crm.php" class="<?= menuAktif('crm.php') ?>">
        💬 CRM Pelanggan
        <span class="menu-description">Segmentasi dan riwayat interaksi</span>
    </a>

    <a href="reward.php" class="<?= menuAktif('reward.php') ?>">
        🎁 Persetujuan Reward
        <span class="menu-description">Kelola hadiah dan loyalitas</span>
    </a>

    <a href="review.php" class="<?= menuAktif('review.php') ?>">
        ⭐ Review Pelanggan
        <span class="menu-description">Ulasan dan penilaian pelanggan</span>
    </a>


    <!-- INVENTORI -->
    <p class="menu-title">INVENTORI & PRODUKSI</p>

    <a href="manajemen_stok.php" class="<?= menuAktif('manajemen_stok.php') ?>">
        🥣 Manajemen Stok
        <span class="menu-description">Persediaan bahan baku</span>
    </a>

    <a href="resep_produk.php" class="<?= menuAktif('resep_produk.php') ?>">
        🧁 Resep Produk
        <span class="menu-description">Komposisi dan kebutuhan bahan</span>
    </a>


    <!-- KEUANGAN -->
    <p class="menu-title">KEUANGAN & PEMBAYARAN</p>

    <a href="pembayaran.php" class="<?= menuAktif('pembayaran.php') ?>">
        💳 Manajemen Pembayaran
        <span class="menu-description">Verifikasi dan transaksi pembayaran</span>
    </a>

    <a href="laporan_keuangan.php" class="<?= menuAktif('laporan_keuangan.php') ?>">
        💰 Laporan Keuangan
        <span class="menu-description">Pemasukan, pengeluaran, dan laba</span>
    </a>


    <!-- PENGATURAN -->
    <p class="menu-title">PENGATURAN SISTEM</p>

    <a href="analitik.php" class="<?= menuAktif('analitik.php') ?>">
    📊 Analitik Lanjutan
    <span class="menu-description">Analisis performa dan perkembangan bisnis</span>
    </a>

    <a href="pengguna.php" class="<?= menuAktif('pengguna.php') ?>">
        👤 Manajemen User & Admin
        <span class="menu-description">Kelola akun pengguna sistem</span>
    </a>

    <a href="pengaturan_website.php" class="<?= menuAktif('pengaturan_website.php') ?>">
        ⚙️ Pengaturan Website
        <span class="menu-description">Identitas dan tampilan website</span>
    </a>


    <!-- LAINNYA -->
    <p class="menu-title">LAINNYA</p>

    <a href="../index.php" target="_blank">
        🌐 Lihat Website
        <span class="menu-description">Buka halaman toko pelanggan</span>
    </a>

    <a href="../logout.php">
        🚪 Logout
        <span class="menu-description">Keluar dari panel admin</span>
    </a>

</aside>

