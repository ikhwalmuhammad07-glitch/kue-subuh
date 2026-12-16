<?php
session_start();
require "../koneksi.php";

/* ===============================
   CEK ADMIN
================================ */
if (!isset($_SESSION["user"]) || $_SESSION["user"]["role"] != "admin") {
    header("Location: ../login.php");
    exit;
}


/* ===============================
   PROSES BALAS REVIEW
================================ */
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $review_id = (int)($_POST["review_id"] ?? 0);
    $balasan   = trim($_POST["balasan_admin"] ?? "");

    if ($review_id > 0 && $balasan !== "") {

        $stmt = $conn->prepare("
            UPDATE review
            SET balasan_admin = ?
            WHERE id = ?
        ");

        $stmt->bind_param("si", $balasan, $review_id);
        $stmt->execute();
        $stmt->close();
    }

    header("Location: review.php");
    exit;
}


/* ===============================
   AMBIL SEMUA REVIEW
================================ */
$review = $conn->query("
    SELECT
        r.*,
        p.nama AS nama_produk,
        p.gambar,
        u.nama AS nama_user
    FROM review r
    JOIN produk p ON r.produk_id = p.id
    JOIN users u ON r.user_id = u.id
    ORDER BY r.id DESC
");
?>

<!DOCTYPE html>
<html lang="id">

<head>

<meta charset="UTF-8">

<meta name="viewport" content="width=device-width, initial-scale=1.0">

<title>Review Pelanggan</title>

<link rel="stylesheet" href="../assets/style.css">

</head>

<body>

<div class="admin">


<?php include "sidebar.php"; ?>


<!-- ===============================
     CONTENT
================================ -->

<main class="content">

    <div class="page-header-admin">

        <div>

            <h1>⭐ Review Pelanggan</h1>

            <p>
                Lihat dan balas ulasan yang diberikan pelanggan
            </p>

        </div>

    </div>


<?php if ($review->num_rows == 0): ?>

    <div class="admin-card review-empty">

        <div class="empty-icon">⭐</div>

        <h3>Belum ada review</h3>

        <p>
            Review akan muncul setelah pelanggan memberikan ulasan.
        </p>

    </div>

<?php else: ?>


<?php while ($r = $review->fetch_assoc()): ?>

    <!-- ===============================
         REVIEW CARD
    ================================ -->

    <div class="admin-card review-card-admin">


        <!-- FOTO PRODUK -->

        <img
            src="../assets/<?= htmlspecialchars($r["gambar"]) ?>"
            class="review-img"
            alt="<?= htmlspecialchars($r["nama_produk"]) ?>"
        >


        <!-- ISI REVIEW -->

        <div class="review-content">


            <!-- JUDUL + TANGGAL -->

            <div class="review-top">

                <div>

                    <h3>
                        <?= htmlspecialchars($r["nama_produk"]) ?>
                    </h3>

                    <p class="review-user">
                        👤 <?= htmlspecialchars($r["nama_user"]) ?>
                    </p>

                </div>


                <span class="review-date">

                    <?= isset($r["created_at"])
                        ? date("d M Y", strtotime($r["created_at"]))
                        : "" ?>

                </span>

            </div>


            <!-- RATING -->

            <div class="review-stars">

                <?= str_repeat("⭐", (int)$r["rating"]) ?>

            </div>


            <!-- KOMENTAR PELANGGAN -->

            <div class="customer-review">

                <p class="review-label">
                    Review pelanggan
                </p>

                <p class="review-text">

                    <?= nl2br(htmlspecialchars($r["komentar"])) ?>

                </p>

            </div>


            <!-- ===============================
                 BALASAN ADMIN JIKA SUDAH ADA
            ================================ -->

            <?php if (!empty($r["balasan_admin"])): ?>

                <div class="admin-reply-box">

                    <div class="admin-reply-title">
                        💬 Balasan Admin
                    </div>

                    <p>
                        <?= nl2br(htmlspecialchars($r["balasan_admin"])) ?>
                    </p>

                </div>

            <?php endif; ?>


            <!-- ===============================
                 FORM BALAS
            ================================ -->

            <form
                method="POST"
                class="review-reply-form"
            >

                <input
                    type="hidden"
                    name="review_id"
                    value="<?= $r["id"] ?>"
                >


                <label>
                    <?= !empty($r["balasan_admin"])
                        ? "Edit Balasan"
                        : "Balas Review" ?>
                </label>


                <textarea
                    name="balasan_admin"
                    rows="3"
                    placeholder="Tulis balasan untuk pelanggan..."
                    required
                ><?= htmlspecialchars($r["balasan_admin"] ?? "") ?></textarea>


                <button
                    type="submit"
                    class="btn-reply"
                >

                    <?= !empty($r["balasan_admin"])
                        ? "✏️ Simpan Perubahan"
                        : "💬 Kirim Balasan" ?>

                </button>

            </form>


        </div>

    </div>


<?php endwhile; ?>

<?php endif; ?>


</main>

</div>

</body>

</html>