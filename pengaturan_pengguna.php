
<?php
require "koneksi.php";
require "functions.php";

if (!isset($_SESSION["user"])) {
    header("Location: login.php");
    exit;
}

$user_id = (int)$_SESSION["user"]["id"];

/* =========================
   FUNGSI BANTU
========================= */

function amanPengaturan($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

/* =========================
   AMBIL DATA USER
========================= */

$getUser = $conn->prepare("SELECT * FROM users WHERE id=?");
$getUser->bind_param("i", $user_id);
$getUser->execute();

$user = $getUser->get_result()->fetch_assoc();

if (!$user) {
    session_destroy();
    header("Location: login.php");
    exit;
}

/* =========================
   DETEKSI KOLOM TELEPON
========================= */

$kolomTelepon = null;

$hasilKolom = $conn->query("SHOW COLUMNS FROM users");

while ($kolom = $hasilKolom->fetch_assoc()) {

    if ($kolom["Field"] === "telepon") {
        $kolomTelepon = "telepon";
        break;
    }

    if ($kolom["Field"] === "no_hp") {
        $kolomTelepon = "no_hp";
    }
}

/* =========================
   TOKEN KEAMANAN
========================= */

if (empty($_SESSION["token_pengaturan"])) {
    $_SESSION["token_pengaturan"] = bin2hex(random_bytes(32));
}

$token = $_SESSION["token_pengaturan"];

$pesan = "";
$jenisPesan = "";

/* =========================
   SIMPAN PROFIL
========================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "simpan_profil"
) {

    if (!hash_equals($token, $_POST["token"] ?? "")) {

        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenisPesan = "error";

    } else {

        $nama = trim($_POST["nama"] ?? "");
        $telepon = trim($_POST["telepon"] ?? "");

        if ($nama === "") {

            $pesan = "Nama lengkap wajib diisi.";
            $jenisPesan = "error";

        } elseif (strlen($nama) > 100) {

            $pesan = "Nama maksimal 100 karakter.";
            $jenisPesan = "error";

        } elseif (strlen($telepon) > 20) {

            $pesan = "Nomor WhatsApp maksimal 20 karakter.";
            $jenisPesan = "error";

        } elseif ($kolomTelepon === null) {

            $pesan = "Kolom nomor WhatsApp tidak ditemukan di database.";
            $jenisPesan = "error";

        } else {

            $sql = "UPDATE users SET nama=?, `$kolomTelepon`=? WHERE id=?";

            $update = $conn->prepare($sql);
            $update->bind_param("ssi", $nama, $telepon, $user_id);

            if ($update->execute()) {

                $_SESSION["user"]["nama"] = $nama;
                $_SESSION["user"][$kolomTelepon] = $telepon;

                $pesan = "Informasi akun berhasil diperbarui!";
                $jenisPesan = "success";

            } else {

                $pesan = "Gagal menyimpan informasi akun.";
                $jenisPesan = "error";

            }
        }
    }
}

/* =========================
   GANTI PASSWORD
   SUPPORT MD5 LAMA DAN HASH BARU
========================= */

if (
    $_SERVER["REQUEST_METHOD"] === "POST" &&
    ($_POST["aksi"] ?? "") === "ganti_password"
) {

    if (!hash_equals($token, $_POST["token"] ?? "")) {

        $pesan = "Permintaan tidak valid. Silakan muat ulang halaman.";
        $jenisPesan = "error";

    } else {

        $passwordLama = $_POST["password_lama"] ?? "";
        $passwordBaru = $_POST["password_baru"] ?? "";
        $konfirmasi = $_POST["konfirmasi_password"] ?? "";

        if (
            $passwordLama === "" ||
            $passwordBaru === "" ||
            $konfirmasi === ""
        ) {

            $pesan = "Semua kolom password wajib diisi.";
            $jenisPesan = "error";

        } elseif (strlen($passwordBaru) < 6) {

            $pesan = "Password baru minimal 6 karakter.";
            $jenisPesan = "error";

        } elseif ($passwordBaru !== $konfirmasi) {

            $pesan = "Konfirmasi password baru tidak cocok.";
            $jenisPesan = "error";

        } elseif ($passwordLama === $passwordBaru) {

            $pesan = "Password baru harus berbeda dari password lama.";
            $jenisPesan = "error";

        } else {

            /* AMBIL PASSWORD DATABASE */

            $cekPassword = $conn->prepare("
                SELECT password FROM users WHERE id=?
            ");

            $cekPassword->bind_param("i", $user_id);
            $cekPassword->execute();

            $dataPassword = $cekPassword->get_result()->fetch_assoc();

            $passwordDatabase = $dataPassword["password"] ?? "";

            $passwordValid = false;

            /* CEK APAKAH PASSWORD MASIH MD5 */

            if (preg_match('/^[a-f0-9]{32}$/i', $passwordDatabase)) {

                $passwordValid = hash_equals(
                    strtolower($passwordDatabase),
                    md5($passwordLama)
                );

            } else {

                /* CEK PASSWORD HASH BARU */

                $passwordValid = password_verify(
                    $passwordLama,
                    $passwordDatabase
                );

            }

            if (!$passwordValid) {

                $pesan = "Password saat ini yang kamu masukkan salah.";
                $jenisPesan = "error";

            } else {

                /* HASH PASSWORD BARU */

                $hashPassword = password_hash(
                    $passwordBaru,
                    PASSWORD_DEFAULT
                );

                $updatePassword = $conn->prepare("
                    UPDATE users SET password=? WHERE id=?
                ");

                $updatePassword->bind_param(
                    "si",
                    $hashPassword,
                    $user_id
                );

                if ($updatePassword->execute()) {

                    $pesan = "Password berhasil diubah! Password baru sudah tersimpan dengan aman.";
                    $jenisPesan = "success";

                } else {

                    $pesan = "Gagal mengubah password. Silakan coba lagi.";
                    $jenisPesan = "error";

                }
            }
        }
    }
}

/* =========================
   AMBIL DATA TERBARU
========================= */

$getUser = $conn->prepare("SELECT * FROM users WHERE id=?");
$getUser->bind_param("i", $user_id);
$getUser->execute();

$user = $getUser->get_result()->fetch_assoc();

$_SESSION["user"] = array_merge($_SESSION["user"], $user);

/* =========================
   HITUNG WISHLIST
========================= */

$wishQuery = $conn->prepare("
    SELECT COUNT(*) AS total
    FROM wishlist
    WHERE user_id=?
");

$wishQuery->bind_param("i", $user_id);
$wishQuery->execute();

$totalWishlist = (int)$wishQuery->get_result()->fetch_assoc()["total"];

/* NOMOR TELEPON */

$nomorTelepon = $kolomTelepon
    ? ($user[$kolomTelepon] ?? "")
    : "";

$title = "Pengaturan Pengguna";

require "header.php";
?>

<style>
.pengaturan-page {
    background: #f8f7f4;
    padding: 35px 20px 60px;
}

.pengaturan-grid {
    max-width: 1400px;
    margin: auto;
    display: grid;
    grid-template-columns: 320px 1fr;
    gap: 30px;
    align-items: stretch;
}

/* SIDEBAR */

.pengaturan-sidebar {
    background: #fff;
    border-radius: 24px;
    padding: 35px 25px;
    box-shadow: 0 8px 30px rgba(0,0,0,.04);
    display: flex;
    flex-direction: column;
}

.pengaturan-sidebar .akun-photo {
    width: 125px;
    height: 125px;
    object-fit: cover;
    border-radius: 50%;
    border: 4px solid #eee9df;
    margin: 0 auto 20px;
}

.pengaturan-sidebar h3 {
    text-align: center;
    margin: 0 0 15px;
    color: #292929;
}

.pengaturan-sidebar .member-badge {
    background: #fff6e9;
    color: #94663f;
    padding: 9px 15px;
    border-radius: 30px;
    text-align: center;
    width: fit-content;
    margin: 0 auto 25px;
    font-size: 14px;
}

.pengaturan-sidebar .akun-menu {
    display: flex;
    flex-direction: column;
    gap: 8px;
}

.pengaturan-sidebar .akun-menu a {
    display: flex;
    align-items: center;
    gap: 10px;
    padding: 13px 14px;
    border-radius: 12px;
    color: #383838;
    text-decoration: none;
    transition: .2s;
}

.pengaturan-sidebar .akun-menu a:hover,
.pengaturan-sidebar .akun-menu a.active {
    background: #f7f2eb;
    color: #895b39;
}

.pengaturan-sidebar .wishlist-count {
    margin-left: auto;
}

.pengaturan-sidebar .logout-profile {
    display: block;
    text-align: center;
    padding: 14px;
    background: #c62828;
    color: white;
    border-radius: 12px;
    text-decoration: none;
    margin-top: auto;
    font-weight: 600;
}

/* KONTEN */

.pengaturan-content {
    background: #fff;
    border-radius: 24px;
    padding: 35px;
    box-shadow: 0 8px 30px rgba(0,0,0,.04);
}

.pengaturan-heading {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 30px;
}

.pengaturan-heading .heading-icon {
    width: 65px;
    height: 65px;
    border-radius: 50%;
    background: #f1f1f1;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 30px;
    flex-shrink: 0;
}

.pengaturan-heading h2 {
    margin: 0 0 6px;
    font-size: 25px;
    color: #25254a;
}

.pengaturan-heading p {
    margin: 0;
    color: #777;
}

/* PESAN */

.pengaturan-alert {
    padding: 14px 18px;
    border-radius: 12px;
    margin-bottom: 22px;
    font-size: 14px;
}

.pengaturan-alert.success {
    background: #eaf7ed;
    color: #24743a;
}

.pengaturan-alert.error {
    background: #fff0f0;
    color: #b42323;
}

/* FORM */

.pengaturan-forms {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 22px;
}

.pengaturan-card {
    border: 1px solid #e9e9e9;
    border-radius: 16px;
    padding: 22px;
}

.pengaturan-card h3 {
    margin: 0 0 8px;
    color: #292929;
    font-size: 19px;
}

.pengaturan-card .card-desc {
    color: #888;
    font-size: 14px;
    margin: 0 0 25px;
}

.pengaturan-field {
    margin-bottom: 17px;
}

.pengaturan-field label {
    display: block;
    font-size: 14px;
    font-weight: 600;
    margin-bottom: 9px;
    color: #333;
}

.pengaturan-field input {
    width: 100%;
    height: 45px;
    border: 1px solid #dedede;
    border-radius: 9px;
    padding: 0 13px;
    font-family: inherit;
    font-size: 14px;
    box-sizing: border-box;
    outline: none;
}

.pengaturan-field input:focus {
    border-color: #956342;
    box-shadow: 0 0 0 3px rgba(149,99,66,.09);
}

.pengaturan-field input[readonly] {
    background: #f7f7f7;
    color: #888;
}

.pengaturan-field small {
    display: block;
    color: #888;
    margin-top: 7px;
    font-size: 12px;
}

.password-wrap {
    position: relative;
}

.password-wrap input {
    padding-right: 45px;
}

.password-toggle {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    border: none;
    background: transparent;
    font-size: 17px;
    color: #777;
}

.pengaturan-btn {
    width: 100%;
    border: none;
    border-radius: 9px;
    padding: 14px;
    cursor: pointer;
    color: white;
    font-family: inherit;
    font-size: 14px;
    font-weight: 600;
    margin-top: 7px;
    transition: .2s;
}

.pengaturan-btn.profil {
    background: #956342;
}

.pengaturan-btn.password {
    background: #25254a;
}

.pengaturan-btn:hover {
    opacity: .88;
    transform: translateY(-1px);
}

/* TIPS */

.tips-keamanan {
    margin-top: 20px;
    padding: 18px;
    border: 1px solid #e9e9e9;
    border-radius: 13px;
    display: flex;
    gap: 18px;
    align-items: center;
}

.tips-keamanan .tips-icon {
    width: 50px;
    height: 50px;
    background: #e7f5e8;
    color: #41964b;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 25px;
    flex-shrink: 0;
}

.tips-keamanan h4 {
    margin: 0 0 5px;
}

.tips-keamanan p {
    margin: 0;
    font-size: 13px;
    color: #777;
}

/* RESPONSIVE */

@media(max-width: 950px) {
    .pengaturan-grid {
        grid-template-columns: 1fr;
    }

    .pengaturan-sidebar {
        padding: 25px;
    }

    .pengaturan-sidebar .logout-profile {
        margin-top: 25px;
    }
}

@media(max-width: 700px) {
    .pengaturan-content {
        padding: 20px;
    }

    .pengaturan-forms {
        grid-template-columns: 1fr;
    }

    .pengaturan-heading h2 {
        font-size: 20px;
    }

    .pengaturan-heading .heading-icon {
        width: 50px;
        height: 50px;
        font-size: 23px;
    }
}
</style>

<section class="pengaturan-page">

<div class="pengaturan-grid">

    <!-- SIDEBAR -->

    <aside class="pengaturan-sidebar">

        <img src="assets/profile2.jpg" class="akun-photo" alt="Profile">

        <h3><?= amanPengaturan($user["nama"]) ?></h3>

        <span class="member-badge">⭐ Pelanggan Setia</span>

        <div class="akun-menu">

            <a href="akun.php">
                <span>👤</span>
                <span>Akun Saya</span>
            </a>

            <a href="pesanan_saya.php">
                <span>🛵</span>
                <span>Pesanan Saya</span>
            </a>

            <a href="wishlist.php">
                <span>♡</span>
                <span>Wishlist</span>
                <span class="wishlist-count"><?= $totalWishlist ?></span>
            </a>

            <a href="reward.php">
                <span>🎁</span>
                <span>Reward</span>
            </a>

            <a href="pengembalian_saya.php">
                <span>🔄</span>
                <span>Riwayat Pengembalian</span>
            </a>

            <a href="pengaturan_pengguna.php" class="active">
                <span>⚙️</span>
                <span>Pengaturan Pengguna</span>
            </a>

            <a href="faq.php">
                <span>❓</span>
                <span>FAQ</span>
            </a>

        </div>

        <a href="logout.php" class="logout-profile">
            🚪 Logout
        </a>

    </aside>

    <!-- KONTEN -->

    <main class="pengaturan-content">

        <div class="pengaturan-heading">

            <div class="heading-icon">⚙️</div>

            <div>
                <h2>Pengaturan Pengguna</h2>
                <p>Kelola informasi akun dan keamanan akun Anda</p>
            </div>

        </div>

        <?php if ($pesan !== ""): ?>

            <div class="pengaturan-alert <?= $jenisPesan ?>">
                <?= amanPengaturan($pesan) ?>
            </div>

        <?php endif; ?>

        <div class="pengaturan-forms">

            <!-- INFORMASI AKUN -->

            <div class="pengaturan-card">

                <h3>👤 Informasi Akun</h3>

                <p class="card-desc">
                    Perbarui informasi akun Anda
                </p>

                <form method="POST">

                    <input type="hidden" name="aksi" value="simpan_profil">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= amanPengaturan($token) ?>"
                    >

                    <div class="pengaturan-field">

                        <label>Nama Lengkap</label>

                        <input
                            type="text"
                            name="nama"
                            maxlength="100"
                            value="<?= amanPengaturan($user["nama"]) ?>"
                            required
                        >

                    </div>

                    <div class="pengaturan-field">

                        <label>WhatsApp</label>

                        <input
                            type="tel"
                            name="telepon"
                            maxlength="20"
                            value="<?= amanPengaturan($nomorTelepon) ?>"
                            placeholder="Masukkan nomor WhatsApp"
                        >

                    </div>

                    <div class="pengaturan-field">

                        <label>Email</label>

                        <input
                            type="email"
                            value="<?= amanPengaturan($user["email"]) ?>"
                            readonly
                        >

                        <small>
                            Email tidak dapat diubah melalui halaman ini.
                        </small>

                    </div>

                    <div class="pengaturan-field">

                        <label>Tanggal Bergabung</label>

                        <input
                            type="text"
                            value="<?= !empty($user["created_at"]) ? amanPengaturan(date("d M Y", strtotime($user["created_at"]))) : "-" ?>"
                            readonly
                        >

                    </div>

                    <button type="submit" class="pengaturan-btn profil">
                        💾 Simpan Perubahan
                    </button>

                </form>

            </div>

            <!-- GANTI PASSWORD -->

            <div class="pengaturan-card">

                <h3>🔒 Ganti Password</h3>

                <p class="card-desc">
                    Perbarui password akun Anda secara berkala
                </p>

                <form method="POST" autocomplete="off">

                    <input type="hidden" name="aksi" value="ganti_password">

                    <input
                        type="hidden"
                        name="token"
                        value="<?= amanPengaturan($token) ?>"
                    >

                    <div class="pengaturan-field">

                        <label>Password Saat Ini</label>

                        <div class="password-wrap">

                            <input
                                type="password"
                                name="password_lama"
                                id="password_lama"
                                placeholder="Masukkan password saat ini"
                                required
                                autocomplete="current-password"
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword('password_lama', this)"
                            >👁</button>

                        </div>

                    </div>

                    <div class="pengaturan-field">

                        <label>Password Baru</label>

                        <div class="password-wrap">

                            <input
                                type="password"
                                name="password_baru"
                                id="password_baru"
                                placeholder="Masukkan password baru"
                                required
                                minlength="6"
                                autocomplete="new-password"
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword('password_baru', this)"
                            >👁</button>

                        </div>

                        <small>
                            Minimal 6 karakter. Kombinasi huruf dan angka disarankan.
                        </small>

                    </div>

                    <div class="pengaturan-field">

                        <label>Konfirmasi Password Baru</label>

                        <div class="password-wrap">

                            <input
                                type="password"
                                name="konfirmasi_password"
                                id="konfirmasi_password"
                                placeholder="Masukkan ulang password baru"
                                required
                                minlength="6"
                                autocomplete="new-password"
                            >

                            <button
                                type="button"
                                class="password-toggle"
                                onclick="togglePassword('konfirmasi_password', this)"
                            >👁</button>

                        </div>

                    </div>

                    <button type="submit" class="pengaturan-btn password">
                        🔒 Ubah Password
                    </button>

                </form>

            </div>

        </div>

        <!-- TIPS KEAMANAN -->

        <div class="tips-keamanan">

            <div class="tips-icon">🛡️</div>

            <div>

                <h4>Tips Keamanan</h4>

                <p>
                    Jangan bagikan password Anda kepada siapa pun.
                    Gunakan password yang kuat dan unik untuk melindungi akun Anda.
                </p>

            </div>

        </div>

    </main>

</div>
</section>

<script>
function togglePassword(id, tombol) {

    const input = document.getElementById(id);

    if (input.type === "password") {

        input.type = "text";
        tombol.textContent = "🙈";

    } else {

        input.type = "password";
        tombol.textContent = "👁";

    }
}
</script>

<?php require "footer.php"; ?>
