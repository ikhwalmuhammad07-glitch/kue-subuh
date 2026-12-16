
<?php
session_start();
require "../koneksi.php";

/* CEK ADMIN */
if (
    !isset($_SESSION['user']) ||
    ($_SESSION['user']['role'] ?? '') !== 'admin'
) {
    header("Location: ../login.php");
    exit;
}

$pesan = "";
$tipePesan = "success";

/* PROSES TAMBAH KATEGORI */
if (isset($_POST['tambah'])) {
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($nama === '') {
        $pesan = "Nama kategori wajib diisi.";
        $tipePesan = "error";
    } else {
        $stmt = $conn->prepare("
            INSERT INTO kategori_produk (nama_kategori, deskripsi)
            VALUES (?, ?)
        ");
        $stmt->bind_param("ss", $nama, $deskripsi);

        if ($stmt->execute()) {
            $_SESSION['pesan_kategori'] = "Kategori berhasil ditambahkan.";
        } else {
            $_SESSION['pesan_kategori'] = 
                $conn->errno == 1062
                ? "Nama kategori sudah tersedia."
                : "Gagal menambahkan kategori.";
            $_SESSION['tipe_kategori'] = "error";
        }

        if (!isset($_SESSION['tipe_kategori'])) {
            $_SESSION['tipe_kategori'] = "success";
        }

        header("Location: kategori.php");
        exit;
    }
}

/* PROSES EDIT KATEGORI */
if (isset($_POST['update'])) {
    $id = (int)($_POST['id'] ?? 0);
    $nama = trim($_POST['nama_kategori'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');

    if ($id <= 0 || $nama === '') {
        $pesan = "Data kategori tidak valid.";
        $tipePesan = "error";
    } else {
        $stmt = $conn->prepare("
            UPDATE kategori_produk
            SET nama_kategori = ?, deskripsi = ?
            WHERE id = ?
        ");
        $stmt->bind_param("ssi", $nama, $deskripsi, $id);

        if ($stmt->execute()) {
            $_SESSION['pesan_kategori'] = "Kategori berhasil diperbarui.";
            $_SESSION['tipe_kategori'] = "success";
        } else {
            $_SESSION['pesan_kategori'] =
                $conn->errno == 1062
                ? "Nama kategori sudah digunakan."
                : "Gagal memperbarui kategori.";
            $_SESSION['tipe_kategori'] = "error";
        }

        header("Location: kategori.php");
        exit;
    }
}

/* PROSES HAPUS KATEGORI */
if (isset($_POST['hapus'])) {
    $id = (int)($_POST['id'] ?? 0);

    if ($id <= 0) {
        $_SESSION['pesan_kategori'] = "ID kategori tidak valid.";
        $_SESSION['tipe_kategori'] = "error";
    } else {
        $stmt = $conn->prepare("
            SELECT COUNT(*) AS total
            FROM produk
            WHERE kategori = (
                SELECT nama_kategori
                FROM kategori_produk
                WHERE id = ?
            )
        ");
        $stmt->bind_param("i", $id);
        $stmt->execute();
        $jumlah = $stmt->get_result()->fetch_assoc()['total'];

        if ($jumlah > 0) {
            $_SESSION['pesan_kategori'] =
                "Kategori tidak bisa dihapus karena masih digunakan oleh $jumlah produk.";
            $_SESSION['tipe_kategori'] = "error";
        } else {
            $stmt = $conn->prepare("
                DELETE FROM kategori_produk WHERE id = ?
            ");
            $stmt->bind_param("i", $id);

            if ($stmt->execute() && $stmt->affected_rows > 0) {
                $_SESSION['pesan_kategori'] = "Kategori berhasil dihapus.";
                $_SESSION['tipe_kategori'] = "success";
            } else {
                $_SESSION['pesan_kategori'] = "Kategori tidak ditemukan atau gagal dihapus.";
                $_SESSION['tipe_kategori'] = "error";
            }
        }
    }

    header("Location: kategori.php");
    exit;
}

/* AMBIL PESAN */
if (isset($_SESSION['pesan_kategori'])) {
    $pesan = $_SESSION['pesan_kategori'];
    $tipePesan = $_SESSION['tipe_kategori'] ?? "success";

    unset($_SESSION['pesan_kategori']);
    unset($_SESSION['tipe_kategori']);
}

/* DATA EDIT */
$edit = null;

if (isset($_GET['edit'])) {
    $idEdit = (int)$_GET['edit'];

    if ($idEdit > 0) {
        $stmt = $conn->prepare("
            SELECT * FROM kategori_produk WHERE id = ?
        ");
        $stmt->bind_param("i", $idEdit);
        $stmt->execute();
        $edit = $stmt->get_result()->fetch_assoc();
    }
}

/* DAFTAR KATEGORI DAN JUMLAH PRODUK */
$data = $conn->query("
    SELECT
        k.id,
        k.nama_kategori,
        k.deskripsi,
        k.created_at,
        COUNT(p.id) AS jumlah_produk
    FROM kategori_produk k
    LEFT JOIN produk p ON p.kategori = k.nama_kategori
    GROUP BY k.id, k.nama_kategori, k.deskripsi, k.created_at
    ORDER BY k.id ASC
");

$totalKategori = $conn->query("
    SELECT COUNT(*) AS total FROM kategori_produk
")->fetch_assoc()['total'];

$totalProduk = $conn->query("
    SELECT COUNT(*) AS total FROM produk
")->fetch_assoc()['total'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Manajemen Kategori - Kue Subuh</title>
<link rel="stylesheet" href="../assets/style.css">

<style>
.kategori-stats {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 18px;
    margin-bottom: 22px;
}

.kategori-stat {
    background: #fff;
    padding: 22px;
    border-radius: 14px;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
}

.kategori-stat span {
    color: #777;
    font-size: 14px;
}

.kategori-stat h2 {
    color: #25254A;
    margin: 8px 0 0;
    font-size: 28px;
}

.kategori-form-card,
.kategori-table-card {
    background: #fff;
    padding: 25px;
    border-radius: 15px;
    box-shadow: 0 4px 15px rgba(0,0,0,.05);
    margin-bottom: 22px;
}

.kategori-form-card h3,
.kategori-table-card h3 {
    color: #25254A;
    margin-top: 0;
}

.kategori-form-card label {
    display: block;
    margin: 14px 0 7px;
    font-weight: 600;
    color: #25254A;
}

.kategori-form-card input,
.kategori-form-card textarea {
    width: 100%;
    box-sizing: border-box;
}

.kategori-actions {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}

.kategori-actions a,
.kategori-actions button {
    border: none;
    cursor: pointer;
    text-decoration: none;
    padding: 8px 12px;
    border-radius: 7px;
    font-size: 13px;
}

.kategori-edit {
    background: #eee9dc;
    color: #72551d;
}

.kategori-delete {
    background: #fce8e8;
    color: #b42318;
}

.kategori-badge {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #f1eee6;
    color: #72551d;
    font-size: 12px;
}

.kategori-alert {
    padding: 13px 16px;
    border-radius: 9px;
    margin-bottom: 18px;
}

.kategori-alert.success {
    background: #e8f6ec;
    color: #20733b;
}

.kategori-alert.error {
    background: #fdeaea;
    color: #b42318;
}

.kategori-empty {
    text-align: center;
    padding: 25px;
    color: #888;
}

@media(max-width: 650px) {
    .kategori-stats {
        grid-template-columns: 1fr;
    }

    .kategori-form-card,
    .kategori-table-card {
        padding: 16px;
        overflow-x: auto;
    }
}
</style>
</head>

<body>

<div class="admin">

<?php include "sidebar.php"; ?>

<main class="content">

    <div class="page-header-admin">
        <div>
            <h1>Manajemen Kategori</h1>
            <p>Kelola kategori produk Kue Subuh</p>
        </div>
    </div>

    <?php if ($pesan !== ''): ?>
        <div class="kategori-alert <?= htmlspecialchars($tipePesan) ?>">
            <?= htmlspecialchars($pesan) ?>
        </div>
    <?php endif; ?>

    <div class="kategori-stats">
        <div class="kategori-stat">
            <span>Total Kategori</span>
            <h2><?= (int)$totalKategori ?></h2>
        </div>

        <div class="kategori-stat">
            <span>Total Produk</span>
            <h2><?= (int)$totalProduk ?></h2>
        </div>
    </div>

    <div class="kategori-form-card">
        <h3><?= $edit ? 'Edit Kategori' : 'Tambah Kategori Baru' ?></h3>

        <form method="POST" class="admin-form">

            <?php if ($edit): ?>
                <input type="hidden" name="id" value="<?= (int)$edit['id'] ?>">
            <?php endif; ?>

            <label>Nama Kategori</label>
            <input
                type="text"
                name="nama_kategori"
                maxlength="50"
                placeholder="Contoh: Kue Kukus"
                value="<?= htmlspecialchars($edit['nama_kategori'] ?? '') ?>"
                required
            >

            <label>Deskripsi Kategori</label>
            <textarea
                name="deskripsi"
                rows="3"
                placeholder="Masukkan deskripsi kategori..."
            ><?= htmlspecialchars($edit['deskripsi'] ?? '') ?></textarea>

            <div style="display:flex;gap:10px;flex-wrap:wrap;margin-top:18px;">

                <?php if ($edit): ?>
                    <button type="submit" name="update" class="btn-save">
                        Simpan Perubahan
                    </button>

                    <a href="kategori.php" class="btn-outline">
                        Batal
                    </a>
                <?php else: ?>
                    <button type="submit" name="tambah" class="btn-save">
                        + Tambah Kategori
                    </button>
                <?php endif; ?>

            </div>
        </form>
    </div>

    <div class="kategori-table-card">
        <h3>Daftar Kategori</h3>

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama Kategori</th>
                    <th>Deskripsi</th>
                    <th>Jumlah Produk</th>
                    <th>Aksi</th>
                </tr>
            </thead>

            <tbody>
            <?php if ($data && $data->num_rows > 0): ?>

                <?php while ($k = $data->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$k['id'] ?></td>

                        <td>
                            <strong>
                                <?= htmlspecialchars($k['nama_kategori']) ?>
                            </strong>
                        </td>

                        <td>
                            <?= htmlspecialchars($k['deskripsi'] ?? '-') ?>
                        </td>

                        <td>
                            <span class="kategori-badge">
                                <?= (int)$k['jumlah_produk'] ?> Produk
                            </span>
                        </td>

                        <td>
                            <div class="kategori-actions">

                                <a
                                    class="kategori-edit"
                                    href="kategori.php?edit=<?= (int)$k['id'] ?>"
                                >
                                    ✏ Edit
                                </a>

                                <form method="POST"
                                    onsubmit="return confirm('Yakin ingin menghapus kategori ini?')">

                                    <input
                                        type="hidden"
                                        name="id"
                                        value="<?= (int)$k['id'] ?>"
                                    >

                                    <button
                                        type="submit"
                                        name="hapus"
                                        class="kategori-delete"
                                    >
                                        🗑 Hapus
                                    </button>
                                </form>

                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>

            <?php else: ?>
                <tr>
                    <td colspan="5" class="kategori-empty">
                        Belum ada kategori.
                    </td>
                </tr>
            <?php endif; ?>
            </tbody>
        </table>
    </div>

</main>
</div>

</body>
</html>
