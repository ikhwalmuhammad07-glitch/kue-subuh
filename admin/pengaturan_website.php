
<?php
ob_start();

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once "../koneksi.php";

/* =========================
   AKSES ADMIN
========================= */
if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

/* =========================
   FUNGSI BANTU
========================= */
function amanWebsite($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

function pesanWebsite($jenis, $isi) {
    $_SESSION["flash_website"] = [
        "jenis" => $jenis,
        "isi" => $isi
    ];
}

if (empty($_SESSION["csrf_website"])) {
    $_SESSION["csrf_website"] = bin2hex(random_bytes(32));
}

$folderUpload = "../assets/uploads/";
$folderDatabase = "assets/uploads/";

if (!is_dir($folderUpload)) {
    mkdir($folderUpload, 0755, true);
}

/* =========================
   AMBIL PENGATURAN
========================= */
function ambilPengaturanWebsite($conn) {
    $query = $conn->query("
        SELECT *
        FROM pengaturan_website
        ORDER BY id ASC
        LIMIT 1
    ");

    if (!$query) {
        throw new Exception("Gagal mengambil pengaturan: " . $conn->error);
    }

    $data = $query->fetch_assoc();

    if (!$data) {
        throw new Exception("Data pengaturan website belum tersedia.");
    }

    return $data;
}

/* =========================
   UPLOAD GAMBAR
========================= */
function uploadGambarWebsite($file, $prefix, $folderUpload, $folderDatabase) {
    if (!isset($file) || $file["error"] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    if ($file["error"] !== UPLOAD_ERR_OK) {
        throw new Exception("Upload gambar gagal. Periksa ukuran file.");
    }

    if ($file["size"] > 5 * 1024 * 1024) {
        throw new Exception("Ukuran setiap gambar maksimal 5 MB.");
    }

    $info = getimagesize($file["tmp_name"]);

    if ($info === false) {
        throw new Exception("File yang diunggah bukan gambar valid.");
    }

    $format = [
        "image/jpeg" => "jpg",
        "image/png" => "png",
        "image/webp" => "webp"
    ];

    $mime = $info["mime"] ?? "";

    if (!isset($format[$mime])) {
        throw new Exception("Format gambar harus JPG, PNG, atau WEBP.");
    }

    $namaFile = $prefix . "_" . bin2hex(random_bytes(10)) . "." . $format[$mime];
    $tujuan = $folderUpload . $namaFile;

    if (!move_uploaded_file($file["tmp_name"], $tujuan)) {
        throw new Exception("Gambar gagal disimpan ke folder uploads.");
    }

    return $folderDatabase . $namaFile;
}

/* =========================
   VALIDASI CSRF
========================= */
function validasiCSRF() {
    $token = $_POST["csrf_token"] ?? "";

    if (
        empty($_SESSION["csrf_website"]) ||
        !hash_equals($_SESSION["csrf_website"], $token)
    ) {
        throw new Exception("Permintaan tidak valid. Silakan muat ulang halaman.");
    }
}

/* =========================
   PROSES FORM
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        validasiCSRF();

        /* =========================
           HAPUS BANNER
        ========================= */
        if (isset($_POST["hapus_banner"])) {
            $idBanner = (int)$_POST["hapus_banner"];

            if ($idBanner <= 0) {
                throw new Exception("Banner tidak valid.");
            }

            $stmt = $conn->prepare("
                SELECT gambar
                FROM banner_website
                WHERE id = ?
            ");

            $stmt->bind_param("i", $idBanner);
            $stmt->execute();

            $banner = $stmt->get_result()->fetch_assoc();
            $stmt->close();

            if (!$banner) {
                throw new Exception("Banner tidak ditemukan.");
            }

            $stmt = $conn->prepare("
                DELETE FROM banner_website
                WHERE id = ?
            ");

            $stmt->bind_param("i", $idBanner);
            $stmt->execute();
            $stmt->close();

            // Hapus file hanya dari folder uploads website.
            $gambar = $banner["gambar"];

            if (
                strpos($gambar, "assets/uploads/") === 0 &&
                basename($gambar) === substr($gambar, strlen("assets/uploads/"))
            ) {
                $lokasiFile = "../" . $gambar;

                if (is_file($lokasiFile)) {
                    unlink($lokasiFile);
                }
            }

            pesanWebsite("success", "Banner berhasil dihapus.");
            header("Location: pengaturan_website.php");
            exit;
        }

        /* =========================
           UPLOAD BANYAK BANNER
        ========================= */
        if (isset($_POST["upload_banner"])) {
            if (
                !isset($_FILES["banner_gambar"]) ||
                !is_array($_FILES["banner_gambar"]["name"])
            ) {
                throw new Exception("Silakan pilih foto banner terlebih dahulu.");
            }

            $jumlahFile = count($_FILES["banner_gambar"]["name"]);

            if ($jumlahFile < 1) {
                throw new Exception("Silakan pilih foto banner terlebih dahulu.");
            }

            if ($jumlahFile > 10) {
                throw new Exception("Maksimal upload 10 banner sekaligus.");
            }

            $cekUrutan = $conn->query("
                SELECT COALESCE(MAX(urutan), 0) AS urutan
                FROM banner_website
            ");

            if (!$cekUrutan) {
                throw new Exception("Gagal memeriksa urutan banner.");
            }

            $dataUrutan = $cekUrutan->fetch_assoc();
            $urutan = (int)$dataUrutan["urutan"];
            $berhasilUpload = 0;

            for ($i = 0; $i < $jumlahFile; $i++) {
                if ($_FILES["banner_gambar"]["error"][$i] === UPLOAD_ERR_NO_FILE) {
                    continue;
                }

                $file = [
                    "name" => $_FILES["banner_gambar"]["name"][$i],
                    "type" => $_FILES["banner_gambar"]["type"][$i],
                    "tmp_name" => $_FILES["banner_gambar"]["tmp_name"][$i],
                    "error" => $_FILES["banner_gambar"]["error"][$i],
                    "size" => $_FILES["banner_gambar"]["size"][$i]
                ];

                $gambar = uploadGambarWebsite(
                    $file,
                    "banner",
                    $folderUpload,
                    $folderDatabase
                );

                if ($gambar !== null) {
                    $urutan++;

                    $stmt = $conn->prepare("
                        INSERT INTO banner_website (gambar, urutan, aktif)
                        VALUES (?, ?, 1)
                    ");

                    $stmt->bind_param("si", $gambar, $urutan);
                    $stmt->execute();
                    $stmt->close();

                    $berhasilUpload++;
                }
            }

            if ($berhasilUpload === 0) {
                throw new Exception("Tidak ada gambar yang berhasil diunggah.");
            }

            pesanWebsite(
                "success",
                $berhasilUpload . " banner berhasil diunggah."
            );

            header("Location: pengaturan_website.php");
            exit;
        }

        /* =========================
           SIMPAN PENGATURAN WEBSITE
        ========================= */
        if (isset($_POST["simpan_pengaturan"])) {
            $pengaturan = ambilPengaturanWebsite($conn);

            $namaToko = trim($_POST["nama_toko"] ?? "");
            $tagline = trim($_POST["tagline"] ?? "");
            $deskripsi = trim($_POST["deskripsi"] ?? "");

            $alamat = trim($_POST["alamat"] ?? "");
            $whatsapp = trim($_POST["whatsapp"] ?? "");
            $email = trim($_POST["email"] ?? "");

            $instagram = trim($_POST["instagram"] ?? "");
            $instagramUrl = trim($_POST["instagram_url"] ?? "");
            $jamOperasional = trim($_POST["jam_operasional"] ?? "");

            $bannerJudul = trim($_POST["banner_judul"] ?? "");
            $bannerDeskripsi = trim($_POST["banner_deskripsi"] ?? "");
            $bannerTombolTeks = trim($_POST["banner_tombol_teks"] ?? "");
            $bannerTombolUrl = trim($_POST["banner_tombol_url"] ?? "");

            if ($namaToko === "") {
                throw new Exception("Nama toko wajib diisi.");
            }

            if ($email !== "" && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }

            if (
                $instagramUrl !== "" &&
                !filter_var($instagramUrl, FILTER_VALIDATE_URL)
            ) {
                throw new Exception("Link Instagram tidak valid.");
            }

            if (
                $bannerTombolUrl !== "" &&
                !filter_var($bannerTombolUrl, FILTER_VALIDATE_URL) &&
                !preg_match('/^[a-zA-Z0-9_#\/.\-]+$/', $bannerTombolUrl)
            ) {
                throw new Exception("Link tombol banner tidak valid.");
            }

            $logo = $pengaturan["logo"] ?? "";
            $favicon = $pengaturan["favicon"] ?? "";

            $logoBaru = uploadGambarWebsite(
                $_FILES["logo"] ?? null,
                "logo",
                $folderUpload,
                $folderDatabase
            );

            if ($logoBaru !== null) {
                $logo = $logoBaru;
            }

            $faviconBaru = uploadGambarWebsite(
                $_FILES["favicon"] ?? null,
                "favicon",
                $folderUpload,
                $folderDatabase
            );

            if ($faviconBaru !== null) {
                $favicon = $faviconBaru;
            }

            $id = (int)$pengaturan["id"];

            $stmt = $conn->prepare("
                UPDATE pengaturan_website SET
                    nama_toko = ?,
                    tagline = ?,
                    deskripsi = ?,
                    logo = ?,
                    favicon = ?,
                    alamat = ?,
                    whatsapp = ?,
                    email = ?,
                    instagram = ?,
                    instagram_url = ?,
                    jam_operasional = ?,
                    banner_judul = ?,
                    banner_deskripsi = ?,
                    banner_tombol_teks = ?,
                    banner_tombol_url = ?
                WHERE id = ?
            ");

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan penyimpanan: " . $conn->error);
            }

            $stmt->bind_param(
                "sssssssssssssssi",
                $namaToko,
                $tagline,
                $deskripsi,
                $logo,
                $favicon,
                $alamat,
                $whatsapp,
                $email,
                $instagram,
                $instagramUrl,
                $jamOperasional,
                $bannerJudul,
                $bannerDeskripsi,
                $bannerTombolTeks,
                $bannerTombolUrl,
                $id
            );

            $stmt->execute();
            $stmt->close();

            pesanWebsite("success", "Pengaturan website berhasil disimpan.");
            header("Location: pengaturan_website.php");
            exit;
        }

        throw new Exception("Aksi tidak dikenali.");

    } catch (Throwable $e) {
        pesanWebsite("error", $e->getMessage());
        header("Location: pengaturan_website.php");
        exit;
    }
}

/* =========================
   DATA TERBARU
========================= */
$pengaturan = ambilPengaturanWebsite($conn);

$daftarBanner = $conn->query("
    SELECT *
    FROM banner_website
    ORDER BY urutan ASC, id ASC
");

if (!$daftarBanner) {
    die("Gagal mengambil daftar banner: " . amanWebsite($conn->error));
}

$flash = $_SESSION["flash_website"] ?? null;
unset($_SESSION["flash_website"]);
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Pengaturan Website | Kue Subuh</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
* {
    box-sizing: border-box;
}

html, body {
    margin: 0;
    min-height: 100%;
    font-family: 'Poppins', sans-serif;
    background: #FAF8F5;
    color: #292943;
}

.admin-layout {
    display: flex;
    align-items: stretch;
    min-height: 100vh;
    width: 100%;
}

.main-content {
    flex: 1;
    min-width: 0;
    padding: 30px 32px;
}

.page-heading {
    margin-bottom: 24px;
}

.page-heading h1 {
    margin: 0 0 6px;
    color: #25254A;
    font-size: 25px;
}

.page-heading p {
    margin: 0;
    color: #777;
    font-size: 13px;
}

.panel {
    background: #fff;
    border: 1px solid #eee9e1;
    border-radius: 15px;
    padding: 23px;
    margin-bottom: 22px;
    box-shadow: 0 5px 18px rgba(37,37,74,.035);
}

.panel h2 {
    margin: 0 0 6px;
    color: #25254A;
    font-size: 16px;
}

.panel-desc {
    color: #888;
    font-size: 11px;
    margin: 0 0 20px;
}

.alert {
    padding: 13px 16px;
    border-radius: 10px;
    font-size: 12px;
    margin-bottom: 18px;
}

.alert.success {
    background: #eaf7ef;
    color: #237044;
}

.alert.error {
    background: #fff0ee;
    color: #b33e32;
}

.form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 16px;
}

.field {
    display: flex;
    flex-direction: column;
    gap: 7px;
}

.field.full {
    grid-column: 1 / -1;
}

.field label {
    font-size: 11px;
    font-weight: 600;
    color: #55556a;
}

.field input,
.field textarea {
    width: 100%;
    border: 1px solid #e5e2dc;
    border-radius: 9px;
    padding: 11px 12px;
    font: 12px 'Poppins', sans-serif;
    outline: none;
    color: #333;
    background: #fff;
}

.field input:focus,
.field textarea:focus {
    border-color: #B58B45;
}

.field textarea {
    min-height: 90px;
    resize: vertical;
}

.hint {
    color: #999;
    font-size: 10px;
}

.image-preview {
    width: 130px;
    height: 100px;
    border: 1px dashed #ddd5c8;
    border-radius: 10px;
    padding: 8px;
    display: flex;
    align-items: center;
    justify-content: center;
    background: #fbfaf8;
    overflow: hidden;
}

.image-preview img {
    max-width: 100%;
    max-height: 100%;
    object-fit: contain;
}

.btn {
    border: 0;
    border-radius: 10px;
    padding: 12px 18px;
    font: 600 12px 'Poppins', sans-serif;
    cursor: pointer;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}

.btn-primary {
    background: #25254A;
    color: #fff;
}

.btn-primary:hover {
    background: #393963;
}

.btn-light {
    background: #f0eee9;
    color: #393952;
}

.btn-danger {
    background: #fff0ee;
    color: #b33e32;
    padding: 9px 12px;
}

.form-actions {
    display: flex;
    gap: 10px;
    margin-top: 22px;
    flex-wrap: wrap;
}

.section-label {
    display: inline-block;
    margin-bottom: 15px;
    padding: 6px 10px;
    border-radius: 20px;
    background: #f5f0e7;
    color: #99753c;
    font-size: 10px;
    font-weight: 600;
}

.banner-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 16px;
    margin-top: 20px;
}

.banner-card {
    border: 1px solid #eee9e1;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
}

.banner-card img {
    width: 100%;
    height: 155px;
    display: block;
    object-fit: cover;
    background: #f5f3ef;
}

.banner-info {
    padding: 12px;
}

.banner-info p {
    font-size: 11px;
    color: #777;
    margin: 0 0 10px;
    word-break: break-all;
}

.banner-empty {
    padding: 25px;
    background: #fbfaf8;
    border: 1px dashed #ddd5c8;
    border-radius: 12px;
    text-align: center;
    color: #999;
    font-size: 12px;
}

/* TOMBOL AKSI PALING BAWAH */
.bottom-actions {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 12px;
    margin-top: 25px;
    margin-bottom: 30px;
    padding: 20px;
    background: #ffffff;
    border: 1px solid #eee9e1;
    border-radius: 12px;
    box-shadow: 0 5px 18px rgba(37,37,74,.035);
}

@media(max-width: 1100px) {
    .banner-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media(max-width: 900px) {
    .admin-layout {
        display: block;
    }

    .main-content {
        padding: 22px 16px;
    }
}

@media(max-width: 600px) {
    .form-grid,
    .banner-grid {
        grid-template-columns: 1fr;
    }

    .field.full {
        grid-column: auto;
    }

    .panel {
        padding: 17px;
    }

    .bottom-actions {
        flex-direction: column;
        align-items: stretch;
    }

    .bottom-actions .btn {
        width: 100%;
    }
}
</style>
</head>

<body>

<div class="admin-layout">

    <?php include "sidebar.php"; ?>

    <main class="main-content">

        <div class="page-heading">
            <h1>Pengaturan Website</h1>
            <p>Kelola identitas, kontak, operasional, dan tampilan halaman utama Kue Subuh.</p>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?= amanWebsite($flash["jenis"]) ?>">
                <?= amanWebsite($flash["isi"]) ?>
            </div>
        <?php endif; ?>

        <!-- =========================
             FORM SIMPAN PENGATURAN
        ========================== -->
        <form id="formPengaturan" method="POST" enctype="multipart/form-data">

            <input type="hidden" name="csrf_token"
                   value="<?= amanWebsite($_SESSION["csrf_website"]) ?>">

            <!-- IDENTITAS -->
            <section class="panel">
                <span class="section-label">IDENTITAS TOKO</span>
                <h2>Informasi Utama</h2>
                <p class="panel-desc">Atur nama dan informasi dasar toko yang tampil di website.</p>

                <div class="form-grid">
                    <div class="field">
                        <label>Nama Toko *</label>
                        <input type="text" name="nama_toko" maxlength="150" required
                               value="<?= amanWebsite($pengaturan["nama_toko"]) ?>">
                    </div>

                    <div class="field">
                        <label>Tagline</label>
                        <input type="text" name="tagline" maxlength="255"
                               value="<?= amanWebsite($pengaturan["tagline"]) ?>">
                    </div>

                    <div class="field full">
                        <label>Deskripsi Toko</label>
                        <textarea name="deskripsi"><?= amanWebsite($pengaturan["deskripsi"]) ?></textarea>
                    </div>
                </div>
            </section>

            <!-- LOGO -->
            <section class="panel">
                <span class="section-label">LOGO & FAVICON</span>
                <h2>Identitas Visual</h2>
                <p class="panel-desc">Format JPG, PNG, atau WEBP. Maksimal 5 MB.</p>

                <div class="form-grid">
                    <div class="field">
                        <label>Logo Website</label>

                        <div class="image-preview">
                            <?php if (!empty($pengaturan["logo"])): ?>
                                <img src="../<?= amanWebsite($pengaturan["logo"]) ?>" alt="Logo">
                            <?php else: ?>
                                Belum ada logo
                            <?php endif; ?>
                        </div>

                        <input type="file" name="logo" accept=".jpg,.jpeg,.png,.webp">
                        <span class="hint">Kosongkan jika tidak ingin mengganti logo.</span>
                    </div>

                    <div class="field">
                        <label>Favicon Website</label>

                        <div class="image-preview">
                            <?php if (!empty($pengaturan["favicon"])): ?>
                                <img src="../<?= amanWebsite($pengaturan["favicon"]) ?>" alt="Favicon">
                            <?php else: ?>
                                Belum ada favicon
                            <?php endif; ?>
                        </div>

                        <input type="file" name="favicon" accept=".jpg,.jpeg,.png,.webp">
                        <span class="hint">Kosongkan jika tidak ingin mengganti favicon.</span>
                    </div>
                </div>
            </section>

            <!-- KONTAK -->
            <section class="panel">
                <span class="section-label">INFORMASI KONTAK</span>
                <h2>Kontak dan Media Sosial</h2>
                <p class="panel-desc">Informasi ini nantinya akan ditampilkan di bagian footer website.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label>Alamat Toko</label>
                        <textarea name="alamat"><?= amanWebsite($pengaturan["alamat"]) ?></textarea>
                    </div>

                    <div class="field">
                        <label>Nomor WhatsApp</label>
                        <input type="text" name="whatsapp" maxlength="30"
                               value="<?= amanWebsite($pengaturan["whatsapp"]) ?>">
                    </div>

                    <div class="field">
                        <label>Email</label>
                        <input type="email" name="email" maxlength="150"
                               value="<?= amanWebsite($pengaturan["email"]) ?>">
                    </div>

                    <div class="field">
                        <label>Username Instagram</label>
                        <input type="text" name="instagram" maxlength="150"
                               value="<?= amanWebsite($pengaturan["instagram"]) ?>">
                    </div>

                    <div class="field">
                        <label>Link Instagram</label>
                        <input type="url" name="instagram_url" maxlength="255"
                               value="<?= amanWebsite($pengaturan["instagram_url"]) ?>">
                    </div>
                </div>
            </section>

            <!-- OPERASIONAL -->
            <section class="panel">
                <span class="section-label">OPERASIONAL</span>
                <h2>Jam Operasional</h2>
                <p class="panel-desc">Atur informasi hari dan jam buka toko.</p>

                <div class="field">
                    <label>Jadwal Operasional</label>
                    <textarea name="jam_operasional"><?= amanWebsite($pengaturan["jam_operasional"]) ?></textarea>
                </div>
            </section>

            <!-- TEKS BANNER -->
            <section class="panel">
                <span class="section-label">HALAMAN BERANDA</span>
                <h2>Konten Banner Utama</h2>
                <p class="panel-desc">Judul, deskripsi, dan tombol ini digunakan bersama oleh semua gambar banner.</p>

                <div class="form-grid">
                    <div class="field full">
                        <label>Judul Banner</label>
                        <input type="text" name="banner_judul" maxlength="255"
                               value="<?= amanWebsite($pengaturan["banner_judul"]) ?>">
                    </div>

                    <div class="field full">
                        <label>Deskripsi Banner</label>
                        <textarea name="banner_deskripsi"><?= amanWebsite($pengaturan["banner_deskripsi"]) ?></textarea>
                    </div>

                    <div class="field">
                        <label>Teks Tombol</label>
                        <input type="text" name="banner_tombol_teks" maxlength="100"
                               value="<?= amanWebsite($pengaturan["banner_tombol_teks"]) ?>">
                    </div>

                    <div class="field">
                        <label>Link Tombol</label>
                        <input type="text" name="banner_tombol_url" maxlength="255"
                               value="<?= amanWebsite($pengaturan["banner_tombol_url"]) ?>"
                               placeholder="produk.php">
                    </div>
                </div>
            </section>

        </form>
        <!-- FORM PENGATURAN SELESAI -->


        <!-- =========================
             FORM UPLOAD BANNER TERPISAH
        ========================== -->
        <section class="panel">

            <span class="section-label">GALERI BANNER</span>
            <h2>Upload Banyak Banner</h2>

            <p class="panel-desc">
                Pilih beberapa foto sekaligus. Setiap gambar maksimal 5 MB,
                format JPG, PNG, atau WEBP. Maksimal 10 foto dalam satu kali upload.
            </p>

            <form method="POST" enctype="multipart/form-data">

                <input type="hidden" name="csrf_token"
                       value="<?= amanWebsite($_SESSION["csrf_website"]) ?>">

                <div class="field">
                    <label>Pilih Foto Banner</label>

                    <input
                        type="file"
                        name="banner_gambar[]"
                        accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp"
                        multiple
                        required
                    >

                    <span class="hint">
                        Kamu bisa memilih lebih dari satu gambar dengan menahan tombol Ctrl saat memilih file.
                    </span>
                </div>

                <div class="form-actions">
                    <button type="submit" name="upload_banner" value="1"
                            class="btn btn-primary">
                        ⬆️ Simpan dan Upload Banner
                    </button>
                </div>

            </form>

            <div style="margin-top:25px;">

                <h2>Banner Tersimpan (<?= (int)$daftarBanner->num_rows ?>)</h2>

                <p class="panel-desc">
                    Semua banner aktif akan digunakan sebagai slideshow di halaman Beranda.
                </p>

                <?php if ($daftarBanner->num_rows > 0): ?>

                    <div class="banner-grid">

                        <?php while ($banner = $daftarBanner->fetch_assoc()): ?>

                            <div class="banner-card">

                                <img
                                    src="../<?= amanWebsite($banner["gambar"]) ?>"
                                    alt="Banner Website"
                                >

                                <div class="banner-info">

                                    <p>Banner #<?= (int)$banner["id"] ?></p>

                                    <form method="POST"
                                          onsubmit="return confirm('Yakin ingin menghapus banner ini? Foto yang dipilih akan dihapus dari server.');">

                                        <input type="hidden" name="csrf_token"
                                               value="<?= amanWebsite($_SESSION["csrf_website"]) ?>">

                                        <button
                                            type="submit"
                                            name="hapus_banner"
                                            value="<?= (int)$banner["id"] ?>"
                                            class="btn btn-danger"
                                        >
                                            🗑️ Hapus Banner
                                        </button>

                                    </form>

                                </div>
                            </div>

                        <?php endwhile; ?>

                    </div>

                <?php else: ?>

                    <div class="banner-empty">
                        Belum ada banner. Silakan upload beberapa foto di atas.
                    </div>

                <?php endif; ?>

            </div>

        </section>


        <!-- =========================
             TOMBOL AKSI PALING BAWAH
        ========================== -->
        <div class="bottom-actions">

            <button
                type="submit"
                form="formPengaturan"
                name="simpan_pengaturan"
                value="1"
                class="btn btn-primary"
            >
                💾 Simpan Pengaturan Website
            </button>

            <a
                href="../index.php"
                target="_blank"
                class="btn btn-light"
            >
                🌐 Lihat Website
            </a>

        </div>

    </main>
</div>

</body>
</html>
