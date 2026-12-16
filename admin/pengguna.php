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

function amanPengguna($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

function pesanPengguna($jenis, $isi) {
    $_SESSION["flash_pengguna"] = ["jenis" => $jenis, "isi" => $isi];
}

if (empty($_SESSION["csrf_pengguna"])) {
    $_SESSION["csrf_pengguna"] = bin2hex(random_bytes(32));
}

/* =========================
   PROSES FORM
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $token = $_POST["csrf_token"] ?? "";

    if (!hash_equals($_SESSION["csrf_pengguna"], $token)) {
        pesanPengguna("error", "Permintaan tidak valid. Silakan muat ulang halaman.");
        header("Location: pengguna.php");
        exit;
    }

    $aksi = $_POST["aksi"] ?? "";

    try {
        if ($aksi === "tambah") {
            $nama = trim($_POST["nama"] ?? "");
            $email = strtolower(trim($_POST["email"] ?? ""));
            $password = (string)($_POST["password"] ?? "");
            $role = $_POST["role"] ?? "customer";
            $no_hp = trim($_POST["no_hp"] ?? "");
            $alamat = trim($_POST["alamat"] ?? "");

            if ($nama === "" || $email === "" || $password === "") {
                throw new Exception("Nama, email, dan password wajib diisi.");
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }
            if (strlen($password) < 8) {
                throw new Exception("Password minimal 8 karakter.");
            }
            if (!in_array($role, ["admin", "customer"], true)) {
                throw new Exception("Role akun tidak valid.");
            }

            $cek = $conn->prepare("SELECT id FROM users WHERE email = ? LIMIT 1");
            $cek->bind_param("s", $email);
            $cek->execute();
            $sudahAda = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($sudahAda) {
                throw new Exception("Email tersebut sudah digunakan.");
            }

            // Login lama Kue Subuh masih menggunakan MD5.
            // Password disimpan dengan format yang kompatibel agar akun dapat login.
            $passwordHash = md5($password);

            $stmt = $conn->prepare(
                "INSERT INTO users (nama, email, password, role, no_hp, alamat)
                 VALUES (?, ?, ?, ?, ?, ?)"
            );
            $stmt->bind_param("ssssss", $nama, $email, $passwordHash, $role, $no_hp, $alamat);
            $stmt->execute();
            $stmt->close();

            pesanPengguna("success", "Akun baru berhasil ditambahkan.");
        } elseif ($aksi === "edit") {
            $id = (int)($_POST["id"] ?? 0);
            $nama = trim($_POST["nama"] ?? "");
            $email = strtolower(trim($_POST["email"] ?? ""));
            $role = $_POST["role"] ?? "customer";
            $no_hp = trim($_POST["no_hp"] ?? "");
            $alamat = trim($_POST["alamat"] ?? "");
            $passwordBaru = (string)($_POST["password_baru"] ?? "");

            if ($id <= 0 || $nama === "" || $email === "") {
                throw new Exception("Data akun belum lengkap.");
            }
            if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
                throw new Exception("Format email tidak valid.");
            }
            if (!in_array($role, ["admin", "customer"], true)) {
                throw new Exception("Role akun tidak valid.");
            }
            if ($passwordBaru !== "" && strlen($passwordBaru) < 8) {
                throw new Exception("Password baru minimal 8 karakter.");
            }

            $cek = $conn->prepare("SELECT id FROM users WHERE email = ? AND id <> ? LIMIT 1");
            $cek->bind_param("si", $email, $id);
            $cek->execute();
            $emailDipakai = $cek->get_result()->num_rows > 0;
            $cek->close();

            if ($emailDipakai) {
                throw new Exception("Email sudah digunakan akun lain.");
            }

            // Mencegah admin mengubah akun sendiri menjadi customer.
            $idLogin = (int)($_SESSION["user"]["id"] ?? 0);
            if ($id === $idLogin && $role !== "admin") {
                throw new Exception("Role akun yang sedang kamu gunakan tidak dapat diubah.");
            }

            if ($passwordBaru !== "") {
                $passwordHash = md5($passwordBaru);
                $stmt = $conn->prepare(
                    "UPDATE users SET nama=?, email=?, password=?, role=?, no_hp=?, alamat=? WHERE id=?"
                );
                $stmt->bind_param("ssssssi", $nama, $email, $passwordHash, $role, $no_hp, $alamat, $id);
            } else {
                $stmt = $conn->prepare(
                    "UPDATE users SET nama=?, email=?, role=?, no_hp=?, alamat=? WHERE id=?"
                );
                $stmt->bind_param("sssssi", $nama, $email, $role, $no_hp, $alamat, $id);
            }
            $stmt->execute();
            if ($stmt->affected_rows < 0) {
                throw new Exception("Data akun gagal diperbarui.");
            }
            $stmt->close();

            // Perbarui identitas sesi jika admin mengedit akunnya sendiri.
            if ($id === $idLogin) {
                $_SESSION["user"]["nama"] = $nama;
                $_SESSION["user"]["email"] = $email;
            }

            pesanPengguna("success", "Data akun berhasil diperbarui.");
        } elseif ($aksi === "hapus") {
            $id = (int)($_POST["id"] ?? 0);
            $idLogin = (int)($_SESSION["user"]["id"] ?? 0);

            if ($id <= 0) {
                throw new Exception("Akun yang dipilih tidak valid.");
            }
            if ($id === $idLogin) {
                throw new Exception("Akun yang sedang kamu gunakan tidak dapat dihapus.");
            }

            $cekUser = $conn->prepare("SELECT role FROM users WHERE id=? LIMIT 1");
            $cekUser->bind_param("i", $id);
            $cekUser->execute();
            $dataUser = $cekUser->get_result()->fetch_assoc();
            $cekUser->close();

            if (!$dataUser) {
                throw new Exception("Akun tidak ditemukan.");
            }

            if (($dataUser["role"] ?? "") === "admin") {
                $hasilAdmin = $conn->query("SELECT COUNT(*) AS total FROM users WHERE role='admin'");
                $jumlahAdmin = (int)($hasilAdmin->fetch_assoc()["total"] ?? 0);
                if ($jumlahAdmin <= 1) {
                    throw new Exception("Admin terakhir tidak boleh dihapus.");
                }
            }

            $cekPesanan = $conn->prepare("SELECT COUNT(*) AS total FROM pesanan WHERE user_id=?");
            $cekPesanan->bind_param("i", $id);
            $cekPesanan->execute();
            $jumlahPesanan = (int)($cekPesanan->get_result()->fetch_assoc()["total"] ?? 0);
            $cekPesanan->close();

            if ($jumlahPesanan > 0) {
                throw new Exception("Akun memiliki riwayat pesanan. Akun tidak dihapus agar riwayat transaksi tetap aman.");
            }

            $hapus = $conn->prepare("DELETE FROM users WHERE id=?");
            $hapus->bind_param("i", $id);
            $hapus->execute();
            $hapus->close();

            pesanPengguna("success", "Akun berhasil dihapus.");
        }
    } catch (Throwable $e) {
        pesanPengguna("error", $e->getMessage());
    }

    header("Location: pengguna.php");
    exit;
}

/* =========================
   DATA EDIT
========================= */
$dataEdit = null;
if (isset($_GET["edit"])) {
    $idEdit = (int)$_GET["edit"];
    if ($idEdit > 0) {
        $stmtEdit = $conn->prepare(
            "SELECT id, nama, email, role, no_hp, alamat FROM users WHERE id=? LIMIT 1"
        );
        $stmtEdit->bind_param("i", $idEdit);
        $stmtEdit->execute();
        $dataEdit = $stmtEdit->get_result()->fetch_assoc();
        $stmtEdit->close();
    }
}

/* =========================
   PENCARIAN & DATA USER
========================= */
$cari = trim($_GET["cari"] ?? "");
$filterRole = $_GET["role"] ?? "";
$where = [];
$types = "";
$params = [];

if ($cari !== "") {
    $where[] = "(nama LIKE ? OR email LIKE ? OR no_hp LIKE ?)";
    $keyword = "%" . $cari . "%";
    $types .= "sss";
    $params[] = $keyword;
    $params[] = $keyword;
    $params[] = $keyword;
}
if (in_array($filterRole, ["admin", "customer"], true)) {
    $where[] = "role = ?";
    $types .= "s";
    $params[] = $filterRole;
}

$sqlWhere = count($where) ? " WHERE " . implode(" AND ", $where) : "";

$stat = $conn->query(
    "SELECT
        COUNT(*) AS total,
        SUM(role='admin') AS total_admin,
        SUM(role='customer') AS total_customer
     FROM users"
)->fetch_assoc();

$sql = "SELECT id, nama, email, role, no_hp, alamat, created_at
        FROM users $sqlWhere
        ORDER BY created_at DESC, id DESC";

$stmt = $conn->prepare($sql);
if ($types !== "") {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();

$flash = $_SESSION["flash_pengguna"] ?? null;
unset($_SESSION["flash_pengguna"]);
?>
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen User & Admin | Kue Subuh</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
<style>
*{box-sizing:border-box}
html,body{margin:0;min-height:100%;font-family:'Poppins',sans-serif;background:#FAF8F5;color:#292943}
.admin-layout{display:flex;align-items:stretch;min-height:100vh;width:100%}
.main-content{flex:1;min-width:0;padding:30px 32px;margin:0}
.page-heading{display:flex;justify-content:space-between;align-items:flex-start;gap:18px;margin-bottom:24px}
.page-heading h1{font-size:25px;margin:0 0 6px;color:#25254A}
.page-heading p{margin:0;color:#777;font-size:13px}
.btn{border:0;border-radius:10px;padding:11px 16px;font:600 12px 'Poppins';cursor:pointer;text-decoration:none;display:inline-flex;align-items:center;justify-content:center;gap:7px}
.btn-primary{background:#25254A;color:#fff}
.btn-light{background:#f0eee9;color:#393952}
.btn-edit{background:#eeeaf8;color:#51427b;padding:8px 11px}
.btn-delete{background:#fff0ee;color:#b33e32;padding:8px 11px}
.stats{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:16px;margin-bottom:22px}
.stat-card{background:#fff;border:1px solid #eee9e1;border-radius:15px;padding:19px 20px;box-shadow:0 5px 18px rgba(37,37,74,.035)}
.stat-card span{font-size:12px;color:#777}
.stat-card strong{display:block;font-size:25px;color:#25254A;margin-top:5px}
.panel{background:#fff;border:1px solid #eee9e1;border-radius:15px;padding:21px;margin-bottom:22px;box-shadow:0 5px 18px rgba(37,37,74,.035)}
.panel h2{font-size:16px;margin:0 0 17px;color:#25254A}
.alert{padding:12px 15px;border-radius:10px;font-size:12px;margin-bottom:18px}
.alert.success{background:#eaf7ef;color:#237044}
.alert.error{background:#fff0ee;color:#b33e32}
.form-grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
.field{display:flex;flex-direction:column;gap:6px}
.field.full{grid-column:1/-1}
.field label{font-size:11px;font-weight:600;color:#55556a}
.field input,.field select,.field textarea,.filter input,.filter select{width:100%;border:1px solid #e5e2dc;border-radius:9px;padding:11px 12px;font:12px 'Poppins';outline:none;background:#fff;color:#333}
.field input:focus,.field select:focus,.field textarea:focus,.filter input:focus,.filter select:focus{border-color:#b58b45}
.field textarea{min-height:75px;resize:vertical}
.form-actions{display:flex;gap:9px;margin-top:16px}
.hint{font-size:10px;color:#888;margin-top:2px}
.filter{display:flex;gap:10px;flex-wrap:wrap;margin-bottom:16px}
.filter input{flex:1;min-width:190px}
.filter select{width:170px}
.table-wrap{overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:760px}
th,td{padding:13px 12px;text-align:left;border-bottom:1px solid #f0eee9;font-size:11px;vertical-align:middle}
th{font-size:10px;color:#777;font-weight:600;background:#fbfaf8}
td strong{font-size:11px;color:#292943}
.subtext{display:block;color:#888;font-size:10px;margin-top:3px}
.role{display:inline-block;padding:5px 9px;border-radius:20px;font-size:10px;font-weight:600}
.role.admin{background:#eeeaf8;color:#5b4a91}
.role.customer{background:#eaf5ef;color:#34734d}
.actions{display:flex;gap:6px;align-items:center}
.inline-form{display:inline}
.empty{text-align:center;padding:35px;color:#888;font-size:12px}
@media(max-width:900px){
 .admin-layout{display:block}
 .main-content{padding:22px 16px}
 .stats{gap:10px}
}
@media(max-width:600px){
 .page-heading{flex-direction:column}
 .stats{grid-template-columns:1fr}
 .form-grid{grid-template-columns:1fr}
 .field.full{grid-column:auto}
 .filter select{width:100%}
}
</style>
</head>
<body>
<div class="admin-layout">
    <?php include "sidebar.php"; ?>

    <main class="main-content">
        <div class="page-heading">
            <div>
                <h1>Manajemen User & Admin</h1>
                <p>Kelola akun pelanggan dan admin Kue Subuh.</p>
            </div>
            <a href="#form-akun" class="btn btn-primary">＋ Tambah Akun</a>
        </div>

        <?php if ($flash): ?>
            <div class="alert <?= amanPengguna($flash["jenis"]) ?>">
                <?= amanPengguna($flash["isi"]) ?>
            </div>
        <?php endif; ?>

        <section class="stats">
            <div class="stat-card"><span>Total Akun</span><strong><?= number_format((int)($stat["total"] ?? 0), 0, ",", ".") ?></strong></div>
            <div class="stat-card"><span>Admin</span><strong><?= number_format((int)($stat["total_admin"] ?? 0), 0, ",", ".") ?></strong></div>
            <div class="stat-card"><span>Pelanggan</span><strong><?= number_format((int)($stat["total_customer"] ?? 0), 0, ",", ".") ?></strong></div>
        </section>

        <section class="panel" id="form-akun">
            <h2><?= $dataEdit ? "Edit Akun" : "Tambah Akun Baru" ?></h2>
            <form method="POST" action="pengguna.php">
                <input type="hidden" name="csrf_token" value="<?= amanPengguna($_SESSION["csrf_pengguna"]) ?>">
                <input type="hidden" name="aksi" value="<?= $dataEdit ? "edit" : "tambah" ?>">
                <?php if ($dataEdit): ?>
                    <input type="hidden" name="id" value="<?= (int)$dataEdit["id"] ?>">
                <?php endif; ?>

                <div class="form-grid">
                    <div class="field">
                        <label>Nama Lengkap *</label>
                        <input type="text" name="nama" maxlength="100" required value="<?= amanPengguna($dataEdit["nama"] ?? "") ?>" placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="field">
                        <label>Email *</label>
                        <input type="email" name="email" maxlength="100" required value="<?= amanPengguna($dataEdit["email"] ?? "") ?>" placeholder="nama@email.com">
                    </div>
                    <div class="field">
                        <label>Nomor HP</label>
                        <input type="text" name="no_hp" maxlength="20" value="<?= amanPengguna($dataEdit["no_hp"] ?? "") ?>" placeholder="08xxxxxxxxxx">
                    </div>
                    <div class="field">
                        <label>Role Akun *</label>
                        <select name="role" required>
                            <option value="customer" <?= (($dataEdit["role"] ?? "customer") === "customer") ? "selected" : "" ?>>Customer / Pelanggan</option>
                            <option value="admin" <?= (($dataEdit["role"] ?? "") === "admin") ? "selected" : "" ?>>Admin</option>
                        </select>
                    </div>
                    <div class="field full">
                        <label>Alamat</label>
                        <textarea name="alamat" placeholder="Masukkan alamat"><?= amanPengguna($dataEdit["alamat"] ?? "") ?></textarea>
                    </div>
                    <?php if ($dataEdit): ?>
                        <div class="field full">
                            <label>Password Baru</label>
                            <input type="password" name="password_baru" minlength="8" autocomplete="new-password" placeholder="Kosongkan jika tidak ingin mengubah password">
                            <span class="hint">Minimal 8 karakter jika ingin mengganti password.</span>
                        </div>
                    <?php else: ?>
                        <div class="field full">
                            <label>Password *</label>
                            <input type="password" name="password" minlength="8" required autocomplete="new-password" placeholder="Minimal 8 karakter">
                        </div>
                    <?php endif; ?>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary"><?= $dataEdit ? "Simpan Perubahan" : "Tambah Akun" ?></button>
                    <?php if ($dataEdit): ?>
                        <a href="pengguna.php" class="btn btn-light">Batal</a>
                    <?php endif; ?>
                </div>
            </form>
        </section>

        <section class="panel">
            <h2>Daftar Akun</h2>
            <form method="GET" class="filter">
                <input type="text" name="cari" value="<?= amanPengguna($cari) ?>" placeholder="Cari nama, email, atau nomor HP...">
                <select name="role">
                    <option value="">Semua Role</option>
                    <option value="admin" <?= $filterRole === "admin" ? "selected" : "" ?>>Admin</option>
                    <option value="customer" <?= $filterRole === "customer" ? "selected" : "" ?>>Customer</option>
                </select>
                <button class="btn btn-primary" type="submit">Cari</button>
                <a href="pengguna.php" class="btn btn-light">Reset</a>
            </form>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th>No.</th>
                            <th>Nama Akun</th>
                            <th>Kontak</th>
                            <th>Role</th>
                            <th>Tanggal Daftar</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                    <?php if ($result->num_rows > 0): ?>
                        <?php $no = 1; while ($user = $result->fetch_assoc()): ?>
                            <tr>
                                <td><?= $no++ ?></td>
                                <td>
                                    <strong><?= amanPengguna($user["nama"]) ?></strong>
                                    <span class="subtext">ID: #<?= (int)$user["id"] ?></span>
                                </td>
                                <td>
                                    <?= amanPengguna($user["email"]) ?>
                                    <span class="subtext"><?= amanPengguna($user["no_hp"] ?: "Nomor HP belum diisi") ?></span>
                                </td>
                                <td><span class="role <?= amanPengguna($user["role"]) ?>"><?= $user["role"] === "admin" ? "Admin" : "Customer" ?></span></td>
                                <td><?= $user["created_at"] ? date("d-m-Y", strtotime($user["created_at"])) : "-" ?></td>
                                <td>
                                    <div class="actions">
                                        <a class="btn btn-edit" href="pengguna.php?edit=<?= (int)$user["id"] ?>">Edit</a>
                                        <form method="POST" class="inline-form" onsubmit="return confirm('Yakin ingin menghapus akun ini? Akun dengan riwayat pesanan tidak dapat dihapus.');">
                                            <input type="hidden" name="csrf_token" value="<?= amanPengguna($_SESSION["csrf_pengguna"]) ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="id" value="<?= (int)$user["id"] ?>">
                                            <button type="submit" class="btn btn-delete">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <tr><td colspan="6" class="empty">Belum ada akun yang cocok dengan pencarian.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>
<?php
$stmt->close();
?>
