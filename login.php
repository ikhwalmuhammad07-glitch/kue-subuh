
<?php
require "koneksi.php";
session_start();

if (isset($_POST['login'])) {

    $email = trim($_POST['email'] ?? "");
    $pass = $_POST['password'] ?? "";

    $q = $conn->prepare("SELECT * FROM users WHERE email=? LIMIT 1");
    $q->bind_param("s", $email);
    $q->execute();

    $user = $q->get_result()->fetch_assoc();

    $valid = false;

    if ($user) {

        $passwordDatabase = $user["password"];

        // PASSWORD LAMA: MD5
        if (preg_match('/^[a-f0-9]{32}$/i', $passwordDatabase)) {

            if (hash_equals(strtolower($passwordDatabase), md5($pass))) {
                $valid = true;

                // OTOMATIS MIGRASI KE PASSWORD_HASH
                $hashBaru = password_hash($pass, PASSWORD_DEFAULT);

                $update = $conn->prepare("
                    UPDATE users SET password=? WHERE id=?
                ");

                $update->bind_param("si", $hashBaru, $user["id"]);
                $update->execute();

                $user["password"] = $hashBaru;
            }

        } else {

            // PASSWORD BARU: PASSWORD_HASH
            if (password_verify($pass, $passwordDatabase)) {
                $valid = true;
            }
        }
    }

    if ($valid) {

        $_SESSION["user"] = $user;

        header("Location: index.php");
        exit;

    } else {

        $error = "Email atau password salah!";
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Masuk - Kue Subuh</title>

<!-- FAVICON KUE SUBUH -->
<link rel="icon" type="image/png" href="/assets/favicon-kue-subuh.png?v=5">
<link rel="shortcut icon" type="image/png" href="/assets/favicon-kue-subuh.png?v=5">
<link rel="stylesheet" href="assets/style.css?v=20261111">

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
                Kehangatan yang menunggumu
                <span>setiap</span><br>
                fajar tiba.
            </h1>

            <p>
                Masuk untuk memesan kue subuh favoritmu,
                atau daftar sebagai bagian dari keluarga Kue Subuh.
            </p>
        </div>
    </div>

    <div class="auth-right">

        <img src="assets/Logo3.jpeg" class="logo-auth">

        <div class="tabs">
            <a class="active">MASUK</a>
            <a href="register.php">DAFTAR</a>
        </div>

        <h2>Selamat Datang Kembali</h2>

        <p>Masuk untuk memesan kue subuh favoritmu.</p>

        <?php if (isset($error)): ?>
            <div class="alert">
                <?= htmlspecialchars($error, ENT_QUOTES, "UTF-8") ?>
            </div>
        <?php endif; ?>

        <form method="post" class="auth-form">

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
                    id="passwordLogin"
                    placeholder="Masukkan kata sandi"
                    required
                >

                <button
                    type="button"
                    class="toggle-password"
                    onclick="togglePassword('passwordLogin', this)"
                    aria-label="Lihat kata sandi"
                    title="Lihat kata sandi"
                >
                    <svg viewBox="0 0 24 24">
                        <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>

            </div>

            <div class="forgot-wrap">
                <a href="lupa_password.php" class="forgot-link">
                    Lupa kata sandi?
                </a>
            </div>

            <button
                type="submit"
                name="login"
                class="btn-auth"
            >
                MASUK
            </button>

        </form>

        <div class="bottom-link">
            Belum punya akun?
            <a href="register.php">Daftar di sini</a>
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
let index = 0;

function gantiBackground() {
    bg.style.backgroundImage = `url('${images[index]}')`;
    index = (index + 1) % images.length;
}

gantiBackground();
setInterval(gantiBackground, 3500);
</script>

</body>
</html>
