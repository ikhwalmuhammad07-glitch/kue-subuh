
<?php
require "koneksi.php";
session_start();

$error = "";

if (isset($_POST['daftar'])) {

    $nama = trim($_POST['nama'] ?? "");
    $email = trim($_POST['email'] ?? "");
    $password = $_POST['password'] ?? "";

    if ($nama === "" || $email === "" || $password === "") {

        $error = "Semua kolom wajib diisi!";

    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {

        $error = "Format email tidak valid!";

    } elseif (strlen($password) < 6) {

        $error = "Password minimal 6 karakter!";

    } else {

        // CEK EMAIL SUDAH TERDAFTAR
        $cek = $conn->prepare("
            SELECT id FROM users WHERE email=? LIMIT 1
        ");

        $cek->bind_param("s", $email);
        $cek->execute();

        if ($cek->get_result()->num_rows > 0) {

            $error = "Email sudah terdaftar!";

        } else {

            // ENKRIPSI PASSWORD
            $pass = password_hash($password, PASSWORD_DEFAULT);

            $stmt = $conn->prepare("
                INSERT INTO users(nama,email,password,role)
                VALUES(?,?,?,'customer')
            ");

            $stmt->bind_param("sss", $nama, $email, $pass);

            if ($stmt->execute()) {

                header("Location: login.php");
                exit;

            } else {

                $error = "Pendaftaran gagal. Silakan coba lagi.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Daftar - Kue Subuh</title>

<!-- FAVICON KUE SUBUH -->
<link rel="icon" type="image/png" href="/assets/favicon-kue-subuh.png?v=6">
<link rel="shortcut icon" type="image/png" href="/assets/favicon-kue-subuh.png?v=6">

<link rel="stylesheet" href="assets/style.css">


<link rel="stylesheet" href="assets/style.css">

<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;600&family=Playfair+Display:wght@700&display=swap" rel="stylesheet">

<style>
/* INPUT PASSWORD DENGAN IKON MATA */
.password-wrapper {
    position: relative;
    width: 100%;
}

.password-wrapper input {
    width: 100%;
    padding-right: 48px !important;
    box-sizing: border-box;
}

.toggle-password {
    position: absolute;
    right: 14px;
    top: 50%;
    transform: translateY(-50%);
    border: none;
    background: transparent;
    padding: 5px;
    cursor: pointer;
    color: #777;
    display: flex;
    align-items: center;
    justify-content: center;
}

.toggle-password:hover {
    color: #25254A;
}

.toggle-password svg {
    width: 21px;
    height: 21px;
    stroke: currentColor;
    fill: none;
    stroke-width: 1.8;
    stroke-linecap: round;
    stroke-linejoin: round;
}
</style>

</head>

<body class="auth-body">

<div class="auth-layout">

    <div class="auth-left">

        <div class="overlay"></div>

        <div class="brand">
            Kue<span>Subuh</span>
        </div>

        <div class="hero-text">

            <small>—</small>

            <h1>
                Bergabung bersama
                <span>Kue</span> Subuh.
            </h1>

            <p>
                Daftar sekarang dan nikmati berbagai kue tradisional
                hangat setiap pagi.
            </p>

        </div>

    </div>

    <div class="auth-right">

        <img src="assets/Logo3.jpeg" class="logo-auth">

        <div class="tabs">

            <a href="login.php">MASUK</a>
            <a class="active">DAFTAR</a>

        </div>

        <h2>Buat Akun Baru</h2>

        <p>Daftar untuk menjadi bagian keluarga Kue Subuh.</p>

        <?php if ($error !== ""): ?>
            <div class="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="post" class="auth-form">

            <label>Nama Lengkap</label>

            <input
                type="text"
                name="nama"
                maxlength="100"
                placeholder="Masukkan nama lengkap"
                required
            >

            <label>Email</label>

            <input
                type="email"
                name="email"
                placeholder="Masukkan email"
                required
            >

            <label>Kata Sandi</label>

            <div class="password-wrapper">

                <input
                    type="password"
                    name="password"
                    id="passwordRegister"
                    placeholder="Minimal 6 karakter"
                    minlength="6"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('passwordRegister', this)"
                    aria-label="Lihat kata sandi"
                    title="Lihat kata sandi"
                >
                    <svg viewBox="0 0 24 24">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>

            </div>

            <button
                type="submit"
                name="daftar"
                class="btn-auth"
            >
                DAFTAR
            </button>

        </form>

        <div class="bottom-link">

            Sudah punya akun?

            <a href="login.php">Masuk</a>

        </div>

    </div>

</div>

<script>
function togglePassword(id, button) {

    const input = document.getElementById(id);

    if (input.type === "password") {

        input.type = "text";

        button.innerHTML = `
            <svg viewBox="0 0 24 24">
                <path d="M3 3l18 18"/>
                <path d="M10.6 10.6a2 2 0 0 0 2.8 2.8"/>
                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a14 14 0 0 1-3.1 3.8"/>
                <path d="M6.2 6.2C3.5 8 2 12 2 12s3.6 7 10 7c1.2 0 2.3-.2 3.3-.6"/>
            </svg>
        `;

        button.setAttribute("aria-label", "Sembunyikan kata sandi");
        button.title = "Sembunyikan kata sandi";

    } else {

        input.type = "password";

        button.innerHTML = `
            <svg viewBox="0 0 24 24">
                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                <circle cx="12" cy="12" r="3"/>
            </svg>
        `;

        button.setAttribute("aria-label", "Lihat kata sandi");
        button.title = "Lihat kata sandi";
    }
}

const images = [
    "assets/BG1.jpeg",
    "assets/BG2.jpeg",
    "assets/BG3.jpeg",
    "assets/BG4.jpeg"
];

const bg = document.querySelector(".auth-left");
let i = 0;

function changeBackground() {
    bg.style.backgroundImage = `url('${images[i]}')`;
    i = (i + 1) % images.length;
}

changeBackground();
setInterval(changeBackground, 3500);
</script>

</body>
</html>
