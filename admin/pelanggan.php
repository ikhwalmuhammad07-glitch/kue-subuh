<?php
session_start();
require "../koneksi.php";

if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function rupiahPelanggan($angka) {
    return "Rp" . number_format((float)$angka, 0, ",", ".");
}

function tanggalPelanggan($tanggal) {
    return $tanggal ? date("d/m/Y", strtotime($tanggal)) : "-";
}

function h($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

$pesan = "";
$jenisPesan = "success";

/* =========================
   PROSES TAMBAH, EDIT, HAPUS
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $aksi = $_POST["aksi"] ?? "";

    try {
        if ($aksi === "tambah") {
            $nama = trim($_POST["nama"] ?? "");
            $email = strtolower(trim($_POST["email"] ?? ""));
            $no_hp = trim($_POST["no_hp"] ?? "");
            $alamat = trim($_POST["alamat"] ?? "");
            $password = $_POST["password"] ?? "";

            if ($nama === "" || $email === "" || $password === "") {
                throw new Exception("Nama, email, dan password wajib diisi.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }

            if (strlen($password) < 8) {
                throw new Exception("Password minimal 8 karakter.");
            }

            $cek = $conn->prepare("SELECT id FROM users WHERE email=? LIMIT 1");
            $cek->bind_param("s", $email);
            $cek->execute();

            if ($cek->get_result()->num_rows > 0) {
                throw new Exception("Email sudah digunakan.");
            }
            $cek->close();

            $hash = password_hash($password, PASSWORD_DEFAULT);
            $role = "customer";

            $stmt = $conn->prepare("
                INSERT INTO users (nama, email, password, role, no_hp, alamat)
                VALUES (?, ?, ?, ?, ?, ?)
            ");
            $stmt->bind_param("ssssss", $nama, $email, $hash, $role, $no_hp, $alamat);
            $stmt->execute();
            $stmt->close();

            $pesan = "Pelanggan berhasil ditambahkan.";

        } elseif ($aksi === "edit") {
            $id = (int)($_POST["id"] ?? 0);
            $nama = trim($_POST["nama"] ?? "");
            $email = strtolower(trim($_POST["email"] ?? ""));
            $no_hp = trim($_POST["no_hp"] ?? "");
            $alamat = trim($_POST["alamat"] ?? "");
            $password = $_POST["password"] ?? "";

            if ($id <= 0 || $nama === "" || $email === "") {
                throw new Exception("Data pelanggan belum lengkap.");
            }

            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }

            $cek = $conn->prepare("
                SELECT id FROM users
                WHERE email=? AND id<>? LIMIT 1
            ");
            $cek->bind_param("si", $email, $id);
            $cek->execute();

            if ($cek->get_result()->num_rows > 0) {
                throw new Exception("Email sudah digunakan pelanggan lain.");
            }
            $cek->close();

            if ($password !== "") {
                if (strlen($password) < 8) {
                    throw new Exception("Password baru minimal 8 karakter.");
                }

                $hash = password_hash($password, PASSWORD_DEFAULT);

                $stmt = $conn->prepare("
                    UPDATE users
                    SET nama=?, email=?, no_hp=?, alamat=?, password=?
                    WHERE id=? AND role='customer'
                ");
                $stmt->bind_param("sssssi", $nama, $email, $no_hp, $alamat, $hash, $id);

            } else {
                $stmt = $conn->prepare("
                    UPDATE users
                    SET nama=?, email=?, no_hp=?, alamat=?
                    WHERE id=? AND role='customer'
                ");
                $stmt->bind_param("ssssi", $nama, $email, $no_hp, $alamat, $id);
            }

            $stmt->execute();

            $cekAda = $conn->prepare("
                SELECT id FROM users WHERE id=? AND role='customer'
            ");
            $cekAda->bind_param("i", $id);
            $cekAda->execute();
            $ada = $cekAda->get_result()->num_rows > 0;
            $cekAda->close();
            $stmt->close();

            if (!$ada) {
                throw new Exception("Pelanggan tidak ditemukan.");
            }

            $pesan = "Data pelanggan berhasil diperbarui.";

        } elseif ($aksi === "hapus") {
            $id = (int)($_POST["id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("ID pelanggan tidak valid.");
            }

            $conn->begin_transaction();

            $cek = $conn->prepare("
                SELECT id FROM users
                WHERE id=? AND role='customer'
                FOR UPDATE
            ");
            $cek->bind_param("i", $id);
            $cek->execute();
            $ada = $cek->get_result()->num_rows > 0;
            $cek->close();

            if (!$ada) {
                throw new Exception("Pelanggan tidak ditemukan.");
            }

            $cekPesanan = $conn->prepare("
                SELECT COUNT(*) AS jumlah
                FROM pesanan WHERE user_id=?
            ");
            $cekPesanan->bind_param("i", $id);
            $cekPesanan->execute();
            $jumlah = (int)$cekPesanan->get_result()->fetch_assoc()["jumlah"];
            $cekPesanan->close();

            if ($jumlah > 0) {
                throw new Exception(
                    "Pelanggan memiliki $jumlah riwayat pesanan. Akun tidak dapat dihapus agar riwayat transaksi tetap aman."
                );
            }

            $hapus = $conn->prepare("
                DELETE FROM users
                WHERE id=? AND role='customer'
            ");
            $hapus->bind_param("i", $id);
            $hapus->execute();
            $hapus->close();

            $conn->commit();

            $pesan = "Pelanggan berhasil dihapus.";
        }

    } catch (Throwable $e) {
        try {
            $conn->rollback();
        } catch (Throwable $abaikan) {}

        $pesan = $e->getMessage();
        $jenisPesan = "error";
    }

    $_SESSION["pelanggan_flash"] = [
        "pesan" => $pesan,
        "jenis" => $jenisPesan
    ];

    header("Location: pelanggan.php");
    exit;
}

/* =========================
   PESAN NOTIFIKASI
========================= */
if (isset($_SESSION["pelanggan_flash"])) {
    $pesan = $_SESSION["pelanggan_flash"]["pesan"];
    $jenisPesan = $_SESSION["pelanggan_flash"]["jenis"];
    unset($_SESSION["pelanggan_flash"]);
}

/* =========================
   DATA EDIT
========================= */
$editData = null;

if (isset($_GET["edit"])) {
    $idEdit = (int)$_GET["edit"];

    $stmtEdit = $conn->prepare("
        SELECT id, nama, email, no_hp, alamat
        FROM users
        WHERE id=? AND role='customer'
        LIMIT 1
    ");
    $stmtEdit->bind_param("i", $idEdit);
    $stmtEdit->execute();
    $editData = $stmtEdit->get_result()->fetch_assoc();
    $stmtEdit->close();
}

/* =========================
   PENCARIAN DAN PAGINATION
========================= */
$cari = trim($_GET["cari"] ?? "");
$halaman = max(1, (int)($_GET["halaman"] ?? 1));
$perHalaman = 10;
$offset = ($halaman - 1) * $perHalaman;

$where = "WHERE u.role='customer'";

if ($cari !== "") {
    $where .= " AND (
        u.nama LIKE ? OR
        u.email LIKE ? OR
        u.no_hp LIKE ?
    )";
    $kataCari = "%" . $cari . "%";
}

/* TOTAL PELANGGAN */
$qTotal = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM users WHERE role='customer'
");
$qTotal->execute();
$totalPelanggan = (int)$qTotal->get_result()->fetch_assoc()["total"];
$qTotal->close();

/* TOTAL PESANAN */
$qPesanan = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM pesanan p
    INNER JOIN users u ON u.id=p.user_id
    WHERE u.role='customer'
");
$qPesanan->execute();
$totalPesanan = (int)$qPesanan->get_result()->fetch_assoc()["total"];
$qPesanan->close();

/* TOTAL TRANSAKSI SELESAI */
$qTransaksi = $conn->prepare("
    SELECT COALESCE(SUM(p.total),0) AS total
    FROM pesanan p
    INNER JOIN users u ON u.id=p.user_id
    WHERE u.role='customer' AND p.status='Selesai'
");
$qTransaksi->execute();
$totalTransaksi = (float)$qTransaksi->get_result()->fetch_assoc()["total"];
$qTransaksi->close();

/* HITUNG HASIL PENCARIAN */
$qHitung = $conn->prepare("
    SELECT COUNT(*) AS total FROM users u $where
");

if ($cari !== "") {
    $qHitung->bind_param("sss", $kataCari, $kataCari, $kataCari);
}

$qHitung->execute();
$totalHasil = (int)$qHitung->get_result()->fetch_assoc()["total"];
$qHitung->close();

$totalHalaman = max(1, (int)ceil($totalHasil / $perHalaman));

if ($halaman > $totalHalaman) {
    $halaman = $totalHalaman;
    $offset = ($halaman - 1) * $perHalaman;
}

/* AMBIL DATA PELANGGAN */
$sql = "
    SELECT
        u.id,
        u.nama,
        u.email,
        u.no_hp,
        u.alamat,
        u.created_at,
        COUNT(p.id) AS jumlah_pesanan,
        COALESCE(
            SUM(
                CASE
                    WHEN p.status='Selesai' THEN p.total
                    ELSE 0
                END
            ),0
        ) AS total_transaksi
    FROM users u
    LEFT JOIN pesanan p ON p.user_id=u.id
    $where
    GROUP BY
        u.id, u.nama, u.email, u.no_hp, u.alamat, u.created_at
    ORDER BY u.created_at DESC, u.id DESC
    LIMIT ? OFFSET ?
";

$q = $conn->prepare($sql);

if ($cari !== "") {
    $q->bind_param(
        "sssii",
        $kataCari,
        $kataCari,
        $kataCari,
        $perHalaman,
        $offset
    );
} else {
    $q->bind_param("ii", $perHalaman, $offset);
}

$q->execute();
$pelanggan = $q->get_result();
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Pelanggan - Kue Subuh</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box}
body{margin:0;background:#FAF8F5;color:#292943;font-family:'Poppins',sans-serif}
.admin-layout{display:flex;min-height:100vh}
.main-content{flex:1;min-width:0;padding:34px}
.page-header{margin-bottom:25px}
.page-header h1{margin:0;color:#25254A;font-size:27px}
.page-header p{margin:7px 0 0;color:#777;font-size:13px}

.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:17px;margin-bottom:24px}
.stat-card{background:#fff;border:1px solid #eee9df;border-radius:16px;padding:20px;box-shadow:0 5px 18px #25254a0a}
.stat-top{display:flex;justify-content:space-between;align-items:center;gap:12px}
.stat-icon{width:43px;height:43px;border-radius:13px;display:grid;place-items:center;background:#f5f0e7;font-size:21px}
.stat-label{font-size:12px;color:#85838d;margin-bottom:5px}
.stat-value{font-size:23px;font-weight:700;color:#25254A}

.panel{background:#fff;border:1px solid #eee9df;border-radius:16px;box-shadow:0 5px 18px #25254a0a;overflow:hidden;margin-bottom:22px}
.panel-head{padding:21px 22px;border-bottom:1px solid #f0edf0;display:flex;justify-content:space-between;align-items:center;gap:15px;flex-wrap:wrap}
.panel-head h2{font-size:17px;margin:0;color:#25254A}
.panel-body{padding:22px}

.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:15px}
.form-group label{display:block;font-size:12px;font-weight:600;color:#555;margin-bottom:7px}
.form-group input,.form-group textarea{width:100%;border:1px solid #dedce5;border-radius:10px;padding:11px 13px;font:inherit;font-size:12px;outline:none}
.form-group textarea{min-height:85px;resize:vertical}
.form-group input:focus,.form-group textarea:focus{border-color:#B58B45;box-shadow:0 0 0 3px #b58b4520}
.form-full{grid-column:1/-1}
.form-actions{display:flex;gap:9px;margin-top:17px;flex-wrap:wrap}

.btn{min-height:39px;border:0;border-radius:10px;padding:0 15px;font:inherit;font-size:12px;font-weight:600;cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center}
.btn-search{background:#25254A;color:#fff}
.btn-reset{background:#f0eff4;color:#45445b}
.btn-add{background:#25254A;color:#fff}
.btn-edit{background:#f5eddf;color:#80602d}
.btn-delete{background:#fbe9e7;color:#a33a32}
.btn-cancel{background:#eeeef2;color:#555}

.search-form{display:flex;gap:9px;flex-wrap:wrap}
.search-form input{width:260px;max-width:100%;height:41px;border:1px solid #dedce5;border-radius:10px;padding:0 13px;font:inherit;font-size:12px;outline:none}

.table-wrap{width:100%;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:950px}
th{background:#fbfaf8;color:#777;font-size:11px;text-align:left;font-weight:600;padding:14px 17px;white-space:nowrap}
td{padding:15px 17px;border-top:1px solid #f1eff1;font-size:12px;vertical-align:middle}
.customer{display:flex;align-items:center;gap:11px;min-width:180px}
.avatar{width:38px;height:38px;border-radius:50%;background:#f3ecdf;color:#80602d;display:grid;place-items:center;font-weight:700;font-size:14px;flex:none}
.customer-name{font-weight:600;color:#292943}
.customer-email{font-size:11px;color:#888;margin-top:3px}
.pill{display:inline-block;padding:5px 9px;border-radius:20px;background:#edf6ef;color:#34734a;font-size:10px;font-weight:600}
.money{font-weight:600;color:#25254A;white-space:nowrap}
.empty{text-align:center;padding:45px 15px;color:#888}
.actions{display:flex;gap:6px;align-items:center}
.actions form{margin:0}
.pagination{display:flex;justify-content:space-between;align-items:center;gap:12px;padding:17px 21px;flex-wrap:wrap}
.pagination small{color:#888;font-size:11px}
.pages{display:flex;gap:6px;align-items:center}
.pages a,.pages span{min-width:32px;height:32px;padding:0 9px;border-radius:8px;display:grid;place-items:center;text-decoration:none;font-size:11px;color:#555;background:#f3f2f5}
.pages .current{background:#25254A;color:#fff}

.notice{padding:13px 16px;border-radius:10px;margin-bottom:18px;font-size:12px}
.notice.success{background:#edf6ef;color:#34734a}
.notice.error{background:#fbe9e7;color:#a33a32}
.note{font-size:11px;color:#888;margin-top:8px}

@media(max-width:900px){.main-content{padding:24px}.stats{grid-template-columns:1fr 1fr}}
@media(max-width:600px){
.admin-layout{display:block}
.main-content{padding:20px 14px}
.page-header h1{font-size:22px}
.stats{grid-template-columns:1fr}
.stat-card{padding:16px}
.stat-value{font-size:21px}
.panel-head{align-items:stretch}
.search-form{width:100%}
.search-form input{flex:1;width:100%}
.pagination{align-items:flex-start;flex-direction:column}
.form-grid{grid-template-columns:1fr}
.form-full{grid-column:auto}
}
</style>
</head>

<body>
<div class="admin-layout">

<?php include "sidebar.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>Manajemen Pelanggan</h1>
        <p>Kelola dan pantau informasi pelanggan Kue Subuh.</p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="notice <?= h($jenisPesan) ?>">
            <?= h($pesan) ?>
        </div>
    <?php endif; ?>

    <section class="stats">
        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Total Pelanggan</div>
                    <div class="stat-value"><?= number_format($totalPelanggan,0,',','.') ?></div>
                </div>
                <div class="stat-icon">👥</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Total Pesanan Pelanggan</div>
                    <div class="stat-value"><?= number_format($totalPesanan,0,',','.') ?></div>
                </div>
                <div class="stat-icon">🛍️</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Nilai Transaksi Selesai</div>
                    <div class="stat-value" style="font-size:19px"><?= rupiahPelanggan($totalTransaksi) ?></div>
                </div>
                <div class="stat-icon">💰</div>
            </div>
        </div>
    </section>

    <!-- FORM TAMBAH / EDIT -->
    <section class="panel" id="form-pelanggan">
        <div class="panel-head">
            <h2><?= $editData ? "Edit Data Pelanggan" : "Tambah Pelanggan Baru" ?></h2>
        </div>

        <div class="panel-body">
            <form method="POST" action="pelanggan.php">
                <input type="hidden" name="aksi" value="<?= $editData ? "edit" : "tambah" ?>">

                <?php if ($editData): ?>
                    <input type="hidden" name="id" value="<?= (int)$editData["id"] ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama" maxlength="100" required value="<?= h($editData["nama"] ?? "") ?>" placeholder="Nama pelanggan">
                    </div>

                    <div class="form-group">
                        <label>Email *</label>
                        <input type="email" name="email" maxlength="100" required value="<?= h($editData["email"] ?? "") ?>" placeholder="email@contoh.com">
                    </div>

                    <div class="form-group">
                        <label>Nomor HP</label>
                        <input type="text" name="no_hp" maxlength="20" value="<?= h($editData["no_hp"] ?? "") ?>" placeholder="08xxxxxxxxxx">
                    </div>

                    <div class="form-group">
                        <label><?= $editData ? "Password Baru (Opsional)" : "Password *" ?></label>
                        <input type="password" name="password" minlength="8" <?= $editData ? "" : "required" ?> autocomplete="new-password" placeholder="<?= $editData ? "Kosongkan jika tidak diubah" : "Minimal 8 karakter" ?>">
                    </div>

                    <div class="form-group form-full">
                        <label>Alamat</label>
                        <textarea name="alamat" placeholder="Alamat lengkap pelanggan"><?= h($editData["alamat"] ?? "") ?></textarea>
                    </div>
                </div>

                <?php if ($editData): ?>
                    <p class="note">Password lama tidak ditampilkan. Kosongkan jika tidak ingin menggantinya.</p>
                <?php endif; ?>

                <div class="form-actions">
                    <button type="submit" class="btn btn-add">
                        <?= $editData ? "Simpan Perubahan" : "+ Tambah Pelanggan" ?>
                    </button>

                    <?php if ($editData): ?>
                        <a href="pelanggan.php" class="btn btn-cancel">Batal Edit</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    </section>

    <!-- DAFTAR PELANGGAN -->
    <section class="panel">
        <div class="panel-head">
            <h2>Daftar Pelanggan</h2>

            <form class="search-form" method="GET">
                <input type="search" name="cari" value="<?= h($cari) ?>" placeholder="Cari nama, email, atau nomor HP...">
                <button class="btn btn-search" type="submit">Cari</button>

                <?php if ($cari !== ""): ?>
                    <a class="btn btn-reset" href="pelanggan.php">Reset</a>
                <?php endif; ?>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>PELANGGAN</th>
                        <th>NOMOR HP</th>
                        <th>ALAMAT</th>
                        <th>TANGGAL BERGABUNG</th>
                        <th>JUMLAH PESANAN</th>
                        <th>TRANSAKSI SELESAI</th>
                        <th>STATUS AKUN</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($pelanggan->num_rows > 0): ?>

                    <?php while ($row = $pelanggan->fetch_assoc()): ?>
                        <?php
                            $nama = trim($row["nama"] ?? "");
                            $inisial = $nama !== "" ? strtoupper(substr($nama,0,1)) : "?";
                        ?>

                        <tr>
                            <td>
                                <div class="customer">
                                    <div class="avatar"><?= h($inisial) ?></div>
                                    <div>
                                        <div class="customer-name"><?= h($nama) ?></div>
                                        <div class="customer-email"><?= h($row["email"]) ?></div>
                                    </div>
                                </div>
                            </td>

                            <td><?= h($row["no_hp"] ?: "-") ?></td>
                            <td><?= h($row["alamat"] ?: "-") ?></td>
                            <td><?= tanggalPelanggan($row["created_at"]) ?></td>
                            <td><?= number_format((int)$row["jumlah_pesanan"],0,',','.') ?> pesanan</td>
                            <td class="money"><?= rupiahPelanggan($row["total_transaksi"]) ?></td>
                            <td><span class="pill">● Terdaftar</span></td>

                            <td>
                                <div class="actions">
                                    <a class="btn btn-edit" href="pelanggan.php?edit=<?= (int)$row["id"] ?>#form-pelanggan">Edit</a>

                                    <form method="POST" action="pelanggan.php" onsubmit="return confirm('Yakin ingin menghapus pelanggan ini? Pelanggan yang memiliki riwayat pesanan tidak dapat dihapus.');">
                                        <input type="hidden" name="aksi" value="hapus">
                                        <input type="hidden" name="id" value="<?= (int)$row["id"] ?>">
                                        <button type="submit" class="btn btn-delete">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="8" class="empty">Tidak ada pelanggan yang cocok dengan pencarian.</td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <small>
                Menampilkan <?= $totalHasil ? min($offset+1,$totalHasil) : 0 ?>–<?= min($offset+$perHalaman,$totalHasil) ?>
                dari <?= number_format($totalHasil,0,',','.') ?> pelanggan
            </small>

            <?php if ($totalHalaman > 1): ?>
                <div class="pages">

                    <?php if ($halaman > 1): ?>
                        <a href="?cari=<?= urlencode($cari) ?>&halaman=<?= $halaman-1 ?>">‹</a>
                    <?php endif; ?>

                    <?php for ($i=max(1,$halaman-2); $i<=min($totalHalaman,$halaman+2); $i++): ?>
                        <?php if ($i === $halaman): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="?cari=<?= urlencode($cari) ?>&halaman=<?= $i ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($halaman < $totalHalaman): ?>
                        <a href="?cari=<?= urlencode($cari) ?>&halaman=<?= $halaman+1 ?>">›</a>
                    <?php endif; ?>

                </div>
            <?php endif; ?>
        </div>

        <div style="padding:0 21px 17px;font-size:11px;color:#888">
            Catatan: pelanggan yang memiliki riwayat pesanan tidak dapat dihapus agar data transaksi tetap aman.
        </div>
    </section>

</main>
</div>
</body>
</html>

<?php $q->close(); ?>
