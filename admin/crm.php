
<?php
session_start();
require "../koneksi.php";

if (!isset($_SESSION["user"]) || ($_SESSION["user"]["role"] ?? "") !== "admin") {
    header("Location: ../login.php");
    exit;
}

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

function crmH($nilai) {
    return htmlspecialchars((string)($nilai ?? ""), ENT_QUOTES, "UTF-8");
}

function crmRupiah($nilai) {
    return "Rp" . number_format((float)$nilai, 0, ",", ".");
}

function crmTanggal($tanggal, $waktu = false) {
    if (!$tanggal) return "-";
    return date($waktu ? "d/m/Y H:i" : "d/m/Y", strtotime($tanggal));
}

function crmRedirect($url) {
    header("Location: " . $url);
    exit;
}

/* =========================
   TOKEN KEAMANAN FORM
========================= */
if (empty($_SESSION["token_crm"])) {
    $_SESSION["token_crm"] = bin2hex(random_bytes(32));
}

$tokenCRM = $_SESSION["token_crm"];
$pesan = "";
$jenisPesan = "success";

/* =========================
   PROSES TAMBAH INTERAKSI
========================= */
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        if (!hash_equals($tokenCRM, $_POST["token"] ?? "")) {
            throw new Exception("Sesi formulir tidak valid. Silakan muat ulang halaman.");
        }

        $aksi = $_POST["aksi"] ?? "";

        if ($aksi === "tambah_interaksi") {
            $userId = (int)($_POST["user_id"] ?? 0);
            $jenis = trim($_POST["jenis_interaksi"] ?? "");
            $catatan = trim($_POST["catatan"] ?? "");

            $jenisValid = [
                "Catatan",
                "Follow-up",
                "Komplain",
                "Penawaran Promo",
                "Pelayanan",
                "Lainnya"
            ];

            if ($userId <= 0 || $catatan === "") {
                throw new Exception("Pelanggan dan catatan wajib diisi.");
            }

            if (!in_array($jenis, $jenisValid, true)) {
                throw new Exception("Jenis interaksi tidak valid.");
            }

            $cek = $conn->prepare("
                SELECT id FROM users
                WHERE id=? AND role='customer'
                LIMIT 1
            ");
            $cek->bind_param("i", $userId);
            $cek->execute();
            $ada = $cek->get_result()->num_rows > 0;
            $cek->close();

            if (!$ada) {
                throw new Exception("Pelanggan tidak ditemukan.");
            }

            $adminId = (int)($_SESSION["user"]["id"] ?? 0);
            $adminIdDB = $adminId > 0 ? $adminId : null;

            $stmt = $conn->prepare("
                INSERT INTO crm_interaksi
                (user_id, admin_id, jenis_interaksi, catatan)
                VALUES (?, ?, ?, ?)
            ");
            $stmt->bind_param(
                "iiss",
                $userId,
                $adminIdDB,
                $jenis,
                $catatan
            );
            $stmt->execute();
            $stmt->close();

            $_SESSION["crm_flash"] = [
                "pesan" => "Catatan interaksi berhasil disimpan.",
                "jenis" => "success"
            ];

            crmRedirect("crm.php?detail=" . $userId . "#detail");
        }

    } catch (Throwable $e) {
        $_SESSION["crm_flash"] = [
            "pesan" => $e->getMessage(),
            "jenis" => "error"
        ];

        $kembali = (int)($_POST["user_id"] ?? 0);

        crmRedirect(
            $kembali > 0
                ? "crm.php?detail=" . $kembali . "#detail"
                : "crm.php"
        );
    }
}

/* =========================
   NOTIFIKASI
========================= */
if (isset($_SESSION["crm_flash"])) {
    $pesan = $_SESSION["crm_flash"]["pesan"];
    $jenisPesan = $_SESSION["crm_flash"]["jenis"];
    unset($_SESSION["crm_flash"]);
}

/* =========================
   QUERY DASAR ANALISIS CRM
========================= */
$subQuery = "
    SELECT
        u.id,
        u.nama,
        u.email,
        u.no_hp,
        u.alamat,
        u.created_at,

        COALESCE(p.total_pesanan, 0) AS total_pesanan,
        COALESCE(p.pesanan_selesai, 0) AS pesanan_selesai,
        COALESCE(p.total_belanja, 0) AS total_belanja,
        p.transaksi_terakhir

    FROM users u

    LEFT JOIN (
        SELECT
            user_id,
            COUNT(*) AS total_pesanan,

            SUM(
                CASE
                    WHEN status='Selesai' THEN 1
                    ELSE 0
                END
            ) AS pesanan_selesai,

            SUM(
                CASE
                    WHEN status='Selesai' THEN total
                    ELSE 0
                END
            ) AS total_belanja,

            MAX(
                CASE
                    WHEN status='Selesai' THEN created_at
                    ELSE NULL
                END
            ) AS transaksi_terakhir

        FROM pesanan
        GROUP BY user_id
    ) p ON p.user_id=u.id

    WHERE u.role='customer'
";

$crmQuery = "
    SELECT data.*,

        CASE
            WHEN data.pesanan_selesai >= 5
                THEN 'Pelanggan Loyal'

            WHEN data.pesanan_selesai = 0
                 AND data.created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                THEN 'Pelanggan Baru'

            WHEN data.transaksi_terakhir >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
                THEN 'Pelanggan Aktif'

            WHEN data.transaksi_terakhir >= DATE_SUB(CURDATE(), INTERVAL 60 DAY)
                THEN 'Perlu Follow-up'

            ELSE 'Tidak Aktif'
        END AS segmen

    FROM ($subQuery) data
";

/* =========================
   RINGKASAN DASHBOARD CRM
========================= */
$qStat = $conn->query("
    SELECT
        COUNT(*) AS total,

        SUM(segmen='Pelanggan Loyal') AS loyal,
        SUM(segmen='Pelanggan Aktif') AS aktif,
        SUM(segmen='Pelanggan Baru') AS baru,
        SUM(segmen='Perlu Follow-up') AS followup,
        SUM(segmen='Tidak Aktif') AS tidak_aktif,

        COALESCE(SUM(total_belanja), 0) AS omzet

    FROM ($crmQuery) hasil
");

$stat = $qStat->fetch_assoc();

$totalPelanggan = (int)$stat["total"];
$totalLoyal = (int)$stat["loyal"];
$totalAktif = (int)$stat["aktif"];
$totalBaru = (int)$stat["baru"];
$totalFollowup = (int)$stat["followup"];
$totalTidakAktif = (int)$stat["tidak_aktif"];
$totalOmzet = (float)$stat["omzet"];

/* =========================
   PENCARIAN DAN FILTER
========================= */
$cari = trim($_GET["cari"] ?? "");
$filter = trim($_GET["segmen"] ?? "");

$daftarSegmen = [
    "Pelanggan Loyal",
    "Pelanggan Aktif",
    "Pelanggan Baru",
    "Perlu Follow-up",
    "Tidak Aktif"
];

if (!in_array($filter, $daftarSegmen, true)) {
    $filter = "";
}

$halaman = max(1, (int)($_GET["halaman"] ?? 1));
$perHalaman = 10;

$where = [];
$param = [];
$tipe = "";

if ($cari !== "") {
    $where[] = "(
        nama LIKE ?
        OR email LIKE ?
        OR no_hp LIKE ?
    )";

    $kata = "%" . $cari . "%";

    $param[] = $kata;
    $param[] = $kata;
    $param[] = $kata;
    $tipe .= "sss";
}

if ($filter !== "") {
    $where[] = "segmen = ?";
    $param[] = $filter;
    $tipe .= "s";
}

$whereSQL = count($where) > 0
    ? "WHERE " . implode(" AND ", $where)
    : "";

/* =========================
   HITUNG TOTAL HASIL
========================= */
$sqlHitung = "
    SELECT COUNT(*) AS total
    FROM ($crmQuery) hasil
    $whereSQL
";

$stmtHitung = $conn->prepare($sqlHitung);

if ($tipe !== "") {
    $stmtHitung->bind_param($tipe, ...$param);
}

$stmtHitung->execute();
$totalHasil = (int)$stmtHitung->get_result()->fetch_assoc()["total"];
$stmtHitung->close();

$totalHalaman = max(1, (int)ceil($totalHasil / $perHalaman));

if ($halaman > $totalHalaman) {
    $halaman = $totalHalaman;
}

$offset = ($halaman - 1) * $perHalaman;

/* =========================
   AMBIL DATA PELANGGAN
========================= */
$sqlData = "
    SELECT *
    FROM ($crmQuery) hasil
    $whereSQL
    ORDER BY
        CASE segmen
            WHEN 'Pelanggan Loyal' THEN 1
            WHEN 'Pelanggan Aktif' THEN 2
            WHEN 'Pelanggan Baru' THEN 3
            WHEN 'Perlu Follow-up' THEN 4
            ELSE 5
        END,
        total_belanja DESC,
        created_at DESC
    LIMIT ? OFFSET ?
";

$stmtData = $conn->prepare($sqlData);

$paramData = $param;
$paramData[] = $perHalaman;
$paramData[] = $offset;

$tipeData = $tipe . "ii";

$stmtData->bind_param($tipeData, ...$paramData);
$stmtData->execute();

$pelanggan = $stmtData->get_result();

/* =========================
   DETAIL PELANGGAN
========================= */
$detailId = (int)($_GET["detail"] ?? 0);
$detail = null;
$interaksi = null;

if ($detailId > 0) {
    $stmtDetail = $conn->prepare("
        SELECT *
        FROM ($crmQuery) hasil
        WHERE id=?
        LIMIT 1
    ");
    $stmtDetail->bind_param("i", $detailId);
    $stmtDetail->execute();
    $detail = $stmtDetail->get_result()->fetch_assoc();
    $stmtDetail->close();

    if ($detail) {
        $stmtInteraksi = $conn->prepare("
            SELECT
                c.*,
                a.nama AS nama_admin
            FROM crm_interaksi c
            LEFT JOIN users a ON a.id=c.admin_id
            WHERE c.user_id=?
            ORDER BY c.tanggal_interaksi DESC, c.id DESC
            LIMIT 30
        ");

        $stmtInteraksi->bind_param("i", $detailId);
        $stmtInteraksi->execute();
        $interaksi = $stmtInteraksi->get_result();
    }
}

function crmBadgeClass($segmen) {
    switch ($segmen) {
        case "Pelanggan Loyal":
            return "loyal";
        case "Pelanggan Aktif":
            return "aktif";
        case "Pelanggan Baru":
            return "baru";
        case "Perlu Follow-up":
            return "followup";
        default:
            return "nonaktif";
    }
}

function crmUrlHalaman($halaman, $cari, $filter) {
    return "crm.php?" . http_build_query([
        "cari" => $cari,
        "segmen" => $filter,
        "halaman" => $halaman
    ]);
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>CRM Pelanggan - Kue Subuh</title>

<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
*{box-sizing:border-box}

body{
    margin:0;
    background:#FAF8F5;
    color:#292943;
    font-family:'Poppins',sans-serif
}

.admin-layout{display:flex;min-height:100vh}
.main-content{flex:1;min-width:0;padding:34px}

.page-header{margin-bottom:24px}
.page-header h1{margin:0;color:#25254A;font-size:27px}
.page-header p{margin:7px 0 0;color:#85838d;font-size:13px}

.stats{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:16px;
    margin-bottom:22px
}

.stat-card{
    background:#fff;
    border:1px solid #eee9df;
    border-radius:15px;
    padding:19px;
    box-shadow:0 5px 18px #25254a0a
}

.stat-label{font-size:12px;color:#85838d;margin-bottom:7px}
.stat-value{font-size:25px;font-weight:700;color:#25254A}
.stat-icon{
    width:40px;height:40px;border-radius:12px;
    display:grid;place-items:center;
    background:#f5f0e7;font-size:20px
}
.stat-top{display:flex;justify-content:space-between;align-items:center;gap:10px}

.segment-grid{
    display:grid;
    grid-template-columns:repeat(5,minmax(0,1fr));
    gap:11px;
    margin-bottom:23px
}

.segment-card{
    display:block;
    text-decoration:none;
    background:#fff;
    border:1px solid #eee9df;
    border-radius:13px;
    padding:15px;
    transition:.2s
}

.segment-card:hover{border-color:#B58B45;transform:translateY(-2px)}
.segment-card.selected{border:2px solid #B58B45;background:#fffdf9}
.segment-name{font-size:11px;color:#777;min-height:32px}
.segment-number{font-size:23px;font-weight:700;color:#25254A}

.panel{
    background:#fff;
    border:1px solid #eee9df;
    border-radius:16px;
    box-shadow:0 5px 18px #25254a0a;
    overflow:hidden;
    margin-bottom:22px
}

.panel-head{
    padding:20px 22px;
    border-bottom:1px solid #f0edf0;
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:13px;
    flex-wrap:wrap
}

.panel-head h2{font-size:16px;margin:0;color:#25254A}
.panel-body{padding:22px}

.notice{padding:13px 16px;border-radius:10px;margin-bottom:18px;font-size:12px}
.notice.success{background:#edf6ef;color:#34734a}
.notice.error{background:#fbe9e7;color:#a33a32}

.search-form{display:flex;gap:8px;flex-wrap:wrap}
.search-form input,.search-form select{
    height:40px;
    border:1px solid #dedce5;
    border-radius:9px;
    padding:0 11px;
    font:inherit;
    font-size:11px;
    outline:none;
    background:#fff
}
.search-form input{width:230px}
.search-form select{min-width:155px}

.btn{
    min-height:38px;
    border:0;
    border-radius:9px;
    padding:0 14px;
    font:inherit;
    font-size:11px;
    font-weight:600;
    cursor:pointer;
    text-decoration:none;
    display:inline-flex;
    align-items:center;
    justify-content:center
}

.btn-primary{background:#25254A;color:#fff}
.btn-light{background:#f0eff4;color:#555}
.btn-detail{background:#f5eddf;color:#80602d}

.table-wrap{width:100%;overflow-x:auto}
table{width:100%;border-collapse:collapse;min-width:980px}
th{
    background:#fbfaf8;
    color:#777;
    font-size:10px;
    text-align:left;
    font-weight:600;
    padding:14px 15px;
    white-space:nowrap
}
td{
    padding:14px 15px;
    border-top:1px solid #f1eff1;
    font-size:11px;
    vertical-align:middle
}

.customer{display:flex;align-items:center;gap:10px;min-width:180px}
.avatar{
    width:37px;height:37px;border-radius:50%;
    background:#f3ecdf;color:#80602d;
    display:grid;place-items:center;
    font-weight:700;flex:none
}
.customer-name{font-weight:600;color:#292943}
.customer-email{font-size:10px;color:#888;margin-top:3px}

.money{font-weight:600;color:#25254A;white-space:nowrap}

.badge{
    display:inline-block;
    padding:5px 9px;
    border-radius:20px;
    font-size:9px;
    font-weight:600;
    white-space:nowrap
}
.badge.loyal{background:#f5eddf;color:#80602d}
.badge.aktif{background:#e9f4ec;color:#34734a}
.badge.baru{background:#eaf0fa;color:#41689b}
.badge.followup{background:#fff3df;color:#9b7028}
.badge.nonaktif{background:#f2eeee;color:#777}

.empty{text-align:center;padding:38px 15px;color:#888}

.pagination{
    display:flex;
    justify-content:space-between;
    align-items:center;
    gap:12px;
    padding:17px 21px;
    flex-wrap:wrap
}
.pagination small{color:#888;font-size:10px}
.pages{display:flex;gap:5px}
.pages a,.pages span{
    min-width:31px;height:31px;padding:0 8px;
    border-radius:8px;display:grid;place-items:center;
    text-decoration:none;font-size:10px;
    color:#555;background:#f3f2f5
}
.pages .current{background:#25254A;color:#fff}

.detail-grid{
    display:grid;
    grid-template-columns:repeat(3,minmax(0,1fr));
    gap:13px;
    margin-bottom:20px
}

.detail-item{
    background:#fbfaf8;
    border:1px solid #f0edf0;
    border-radius:11px;
    padding:14px
}
.detail-item small{display:block;color:#888;font-size:10px;margin-bottom:5px}
.detail-item strong{font-size:14px;color:#25254A;overflow-wrap:anywhere}

.profile-head{display:flex;align-items:center;gap:13px}
.profile-avatar{
    width:52px;height:52px;border-radius:50%;
    background:#f3ecdf;color:#80602d;
    display:grid;place-items:center;
    font-size:20px;font-weight:700
}
.profile-head h3{font-size:16px;margin:0 0 4px}
.profile-head p{font-size:11px;color:#888;margin:0}

.form-grid{display:grid;grid-template-columns:1fr 2fr;gap:12px}
.form-group label{display:block;font-size:11px;font-weight:600;margin-bottom:7px}
.form-group select,.form-group textarea{
    width:100%;border:1px solid #dedce5;border-radius:9px;
    padding:11px;font:inherit;font-size:11px;outline:none
}
.form-group textarea{min-height:100px;resize:vertical}
.form-group select:focus,.form-group textarea:focus{border-color:#B58B45}

.interaction-list{display:flex;flex-direction:column;gap:11px}
.interaction-item{
    border:1px solid #eee9df;
    border-radius:11px;
    padding:14px
}
.interaction-top{
    display:flex;justify-content:space-between;
    gap:10px;flex-wrap:wrap;margin-bottom:8px
}
.interaction-top strong{font-size:11px;color:#25254A}
.interaction-top small{font-size:10px;color:#888}
.interaction-item p{
    font-size:11px;color:#555;line-height:1.7;
    white-space:pre-wrap;margin:0
}
.interaction-admin{font-size:10px;color:#888;margin-top:9px}

.back-link{color:#80602d;text-decoration:none;font-size:11px;font-weight:600}

@media(max-width:1100px){
    .segment-grid{grid-template-columns:repeat(3,minmax(0,1fr))}
}
@media(max-width:900px){
    .main-content{padding:24px}
    .stats{grid-template-columns:repeat(2,minmax(0,1fr))}
}
@media(max-width:600px){
    .admin-layout{display:block}
    .main-content{padding:20px 14px}
    .page-header h1{font-size:22px}
    .stats{grid-template-columns:1fr 1fr}
    .stat-card{padding:14px}
    .stat-value{font-size:21px}
    .segment-grid{grid-template-columns:repeat(2,minmax(0,1fr))}
    .detail-grid{grid-template-columns:1fr 1fr}
    .form-grid{grid-template-columns:1fr}
    .search-form{width:100%}
    .search-form input{flex:1;width:100%}
    .pagination{align-items:flex-start;flex-direction:column}
}
</style>
</head>

<body>
<div class="admin-layout">

<?php include "sidebar.php"; ?>

<main class="main-content">

    <div class="page-header">
        <h1>CRM Pelanggan</h1>
        <p>Analisis pelanggan, segmentasi, dan riwayat interaksi Kue Subuh.</p>
    </div>

    <?php if ($pesan !== ""): ?>
        <div class="notice <?= crmH($jenisPesan) ?>">
            <?= crmH($pesan) ?>
        </div>
    <?php endif; ?>

    <!-- RINGKASAN CRM -->
    <section class="stats">

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Total Pelanggan</div>
                    <div class="stat-value"><?= number_format($totalPelanggan,0,",",".") ?></div>
                </div>
                <div class="stat-icon">👥</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Pelanggan Loyal</div>
                    <div class="stat-value"><?= number_format($totalLoyal,0,",",".") ?></div>
                </div>
                <div class="stat-icon">⭐</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Pelanggan Aktif</div>
                    <div class="stat-value"><?= number_format($totalAktif,0,",",".") ?></div>
                </div>
                <div class="stat-icon">🟢</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Pelanggan Baru</div>
                    <div class="stat-value"><?= number_format($totalBaru,0,",",".") ?></div>
                </div>
                <div class="stat-icon">🆕</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Perlu Follow-up</div>
                    <div class="stat-value"><?= number_format($totalFollowup,0,",",".") ?></div>
                </div>
                <div class="stat-icon">📞</div>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-top">
                <div>
                    <div class="stat-label">Total Belanja Selesai</div>
                    <div class="stat-value" style="font-size:18px"><?= crmRupiah($totalOmzet) ?></div>
                </div>
                <div class="stat-icon">💰</div>
            </div>
        </div>

    </section>

    <!-- FILTER SEGMEN -->
    <div class="segment-grid">

        <a class="segment-card <?= $filter === "" ? "selected" : "" ?>" href="crm.php">
            <div class="segment-name">Semua Pelanggan</div>
            <div class="segment-number"><?= number_format($totalPelanggan,0,",",".") ?></div>
        </a>

        <a class="segment-card <?= $filter === "Pelanggan Loyal" ? "selected" : "" ?>" href="crm.php?segmen=<?= urlencode("Pelanggan Loyal") ?>">
            <div class="segment-name">⭐ Pelanggan Loyal</div>
            <div class="segment-number"><?= number_format($totalLoyal,0,",",".") ?></div>
        </a>

        <a class="segment-card <?= $filter === "Pelanggan Aktif" ? "selected" : "" ?>" href="crm.php?segmen=<?= urlencode("Pelanggan Aktif") ?>">
            <div class="segment-name">🟢 Pelanggan Aktif</div>
            <div class="segment-number"><?= number_format($totalAktif,0,",",".") ?></div>
        </a>

        <a class="segment-card <?= $filter === "Pelanggan Baru" ? "selected" : "" ?>" href="crm.php?segmen=<?= urlencode("Pelanggan Baru") ?>">
            <div class="segment-name">🆕 Pelanggan Baru</div>
            <div class="segment-number"><?= number_format($totalBaru,0,",",".") ?></div>
        </a>

        <a class="segment-card <?= $filter === "Perlu Follow-up" ? "selected" : "" ?>" href="crm.php?segmen=<?= urlencode("Perlu Follow-up") ?>">
            <div class="segment-name">📞 Perlu Follow-up</div>
            <div class="segment-number"><?= number_format($totalFollowup,0,",",".") ?></div>
        </a>

    </div>

    <!-- DAFTAR PELANGGAN -->
    <section class="panel">

        <div class="panel-head">
            <h2>Analisis dan Segmentasi Pelanggan</h2>

            <form method="GET" class="search-form">
                <input
                    type="search"
                    name="cari"
                    value="<?= crmH($cari) ?>"
                    placeholder="Nama, email, nomor HP..."
                >

                <select name="segmen">
                    <option value="">Semua Segmen</option>
                    <?php foreach ($daftarSegmen as $namaSegmen): ?>
                        <option value="<?= crmH($namaSegmen) ?>" <?= $filter === $namaSegmen ? "selected" : "" ?>>
                            <?= crmH($namaSegmen) ?>
                        </option>
                    <?php endforeach; ?>
                </select>

                <button type="submit" class="btn btn-primary">Filter</button>
                <a href="crm.php" class="btn btn-light">Reset</a>
            </form>
        </div>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>PELANGGAN</th>
                        <th>SEGMEN</th>
                        <th>JUMLAH PESANAN</th>
                        <th>TOTAL BELANJA</th>
                        <th>RATA-RATA TRANSAKSI</th>
                        <th>TRANSAKSI TERAKHIR</th>
                        <th>AKSI</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($pelanggan->num_rows > 0): ?>

                    <?php while ($row = $pelanggan->fetch_assoc()): ?>
                        <?php
                            $nama = trim($row["nama"] ?? "");
                            $inisial = $nama !== "" ? strtoupper(substr($nama,0,1)) : "?";

                            $rataRata = (int)$row["pesanan_selesai"] > 0
                                ? (float)$row["total_belanja"] / (int)$row["pesanan_selesai"]
                                : 0;
                        ?>

                        <tr>
                            <td>
                                <div class="customer">
                                    <div class="avatar"><?= crmH($inisial) ?></div>
                                    <div>
                                        <div class="customer-name"><?= crmH($nama) ?></div>
                                        <div class="customer-email"><?= crmH($row["email"]) ?></div>
                                    </div>
                                </div>
                            </td>

                            <td>
                                <span class="badge <?= crmBadgeClass($row["segmen"]) ?>">
                                    <?= crmH($row["segmen"]) ?>
                                </span>
                            </td>

                            <td>
                                <?= number_format((int)$row["pesanan_selesai"],0,",",".") ?> selesai
                                <div style="font-size:9px;color:#888;margin-top:3px">
                                    <?= number_format((int)$row["total_pesanan"],0,",",".") ?> total pesanan
                                </div>
                            </td>

                            <td class="money"><?= crmRupiah($row["total_belanja"]) ?></td>

                            <td><?= crmRupiah($rataRata) ?></td>

                            <td><?= crmTanggal($row["transaksi_terakhir"]) ?></td>

                            <td>
                                <a
                                    class="btn btn-detail"
                                    href="crm.php?detail=<?= (int)$row["id"] ?>#detail"
                                >Detail CRM</a>
                            </td>
                        </tr>

                    <?php endwhile; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty">
                            Tidak ada pelanggan yang cocok dengan pencarian.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="pagination">
            <small>
                Menampilkan <?= $totalHasil ? $offset + 1 : 0 ?>
                –<?= min($offset + $perHalaman, $totalHasil) ?>
                dari <?= number_format($totalHasil,0,",",".") ?> pelanggan
            </small>

            <?php if ($totalHalaman > 1): ?>
                <div class="pages">
                    <?php if ($halaman > 1): ?>
                        <a href="<?= crmH(crmUrlHalaman($halaman-1,$cari,$filter)) ?>">‹</a>
                    <?php endif; ?>

                    <?php for ($i=max(1,$halaman-2); $i<=min($totalHalaman,$halaman+2); $i++): ?>
                        <?php if ($i === $halaman): ?>
                            <span class="current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="<?= crmH(crmUrlHalaman($i,$cari,$filter)) ?>"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($halaman < $totalHalaman): ?>
                        <a href="<?= crmH(crmUrlHalaman($halaman+1,$cari,$filter)) ?>">›</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

    </section>

    <!-- DETAIL DAN RIWAYAT INTERAKSI -->
    <?php if ($detailId > 0): ?>

        <?php if ($detail): ?>

            <section class="panel" id="detail">

                <div class="panel-head">
                    <div>
                        <h2>Detail CRM Pelanggan</h2>
                        <div style="font-size:10px;color:#888;margin-top:5px">
                            Informasi dan analisis pelanggan
                        </div>
                    </div>

                    <a href="crm.php" class="back-link">← Kembali ke CRM</a>
                </div>

                <div class="panel-body">

                    <div class="profile-head" style="margin-bottom:20px">
                        <div class="profile-avatar">
                            <?= crmH(strtoupper(substr(trim($detail["nama"]),0,1))) ?>
                        </div>
                        <div>
                            <h3><?= crmH($detail["nama"]) ?></h3>
                            <p><?= crmH($detail["email"]) ?></p>
                            <span class="badge <?= crmBadgeClass($detail["segmen"]) ?>">
                                <?= crmH($detail["segmen"]) ?>
                            </span>
                        </div>
                    </div>

                    <div class="detail-grid">

                        <div class="detail-item">
                            <small>Nomor HP</small>
                            <strong><?= crmH($detail["no_hp"] ?: "-") ?></strong>
                        </div>

                        <div class="detail-item">
                            <small>Tanggal Bergabung</small>
                            <strong><?= crmTanggal($detail["created_at"]) ?></strong>
                        </div>

                        <div class="detail-item">
                            <small>Total Pesanan</small>
                            <strong><?= number_format((int)$detail["total_pesanan"],0,",",".") ?></strong>
                        </div>

                        <div class="detail-item">
                            <small>Pesanan Selesai</small>
                            <strong><?= number_format((int)$detail["pesanan_selesai"],0,",",".") ?></strong>
                        </div>

                        <div class="detail-item">
                            <small>Total Belanja Selesai</small>
                            <strong><?= crmRupiah($detail["total_belanja"]) ?></strong>
                        </div>

                        <div class="detail-item">
                            <small>Rata-rata Transaksi</small>
                            <strong>
                                <?= crmRupiah(
                                    (int)$detail["pesanan_selesai"] > 0
                                        ? $detail["total_belanja"] / $detail["pesanan_selesai"]
                                        : 0
                                ) ?>
                            </strong>
                        </div>

                        <div class="detail-item" style="grid-column:1/-1">
                            <small>Alamat Pelanggan</small>
                            <strong><?= nl2br(crmH($detail["alamat"] ?: "-")) ?></strong>
                        </div>

                        <div class="detail-item" style="grid-column:1/-1">
                            <small>Transaksi Terakhir</small>
                            <strong><?= crmTanggal($detail["transaksi_terakhir"],true) ?></strong>
                        </div>

                    </div>

                </div>
            </section>

            <!-- FORM CATATAN -->
            <section class="panel">

                <div class="panel-head">
                    <h2>Tambah Riwayat Interaksi</h2>
                </div>

                <div class="panel-body">

                    <form method="POST" action="crm.php?detail=<?= (int)$detailId ?>#detail">

                        <input type="hidden" name="token" value="<?= crmH($tokenCRM) ?>">
                        <input type="hidden" name="aksi" value="tambah_interaksi">
                        <input type="hidden" name="user_id" value="<?= (int)$detailId ?>">

                        <div class="form-grid">

                            <div class="form-group">
                                <label>Jenis Interaksi</label>
                                <select name="jenis_interaksi" required>
                                    <option value="Catatan">Catatan</option>
                                    <option value="Follow-up">Follow-up</option>
                                    <option value="Komplain">Komplain</option>
                                    <option value="Penawaran Promo">Penawaran Promo</option>
                                    <option value="Pelayanan">Pelayanan</option>
                                    <option value="Lainnya">Lainnya</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label>Catatan Interaksi</label>
                                <textarea
                                    name="catatan"
                                    required
                                    maxlength="5000"
                                    placeholder="Contoh: Pelanggan menghubungi admin untuk menanyakan promo produk..."
                                ></textarea>
                            </div>

                        </div>

                        <div style="margin-top:13px">
                            <button type="submit" class="btn btn-primary">
                                + Simpan Catatan
                            </button>
                        </div>

                    </form>

                </div>
            </section>

            <!-- RIWAYAT INTERAKSI -->
            <section class="panel">

                <div class="panel-head">
                    <h2>Riwayat Interaksi Pelanggan</h2>
                    <span style="font-size:10px;color:#888">Maksimal 30 catatan terbaru</span>
                </div>

                <div class="panel-body">

                    <?php if ($interaksi && $interaksi->num_rows > 0): ?>

                        <div class="interaction-list">

                            <?php while ($catatan = $interaksi->fetch_assoc()): ?>

                                <div class="interaction-item">

                                    <div class="interaction-top">
                                        <strong><?= crmH($catatan["jenis_interaksi"]) ?></strong>
                                        <small><?= crmTanggal($catatan["tanggal_interaksi"],true) ?></small>
                                    </div>

                                    <p><?= crmH($catatan["catatan"]) ?></p>

                                    <div class="interaction-admin">
                                        Dicatat oleh:
                                        <?= crmH($catatan["nama_admin"] ?: "Admin") ?>
                                    </div>

                                </div>

                            <?php endwhile; ?>

                        </div>

                    <?php else: ?>

                        <div class="empty">
                            Belum ada riwayat interaksi untuk pelanggan ini.
                        </div>

                    <?php endif; ?>

                </div>
            </section>

        <?php else: ?>

            <div class="notice error" id="detail">
                Data pelanggan tidak ditemukan.
                <a href="crm.php" class="back-link">Kembali ke CRM</a>
            </div>

        <?php endif; ?>

    <?php endif; ?>

    <div style="font-size:10px;color:#999;margin-top:5px;line-height:1.8">
        Catatan segmentasi: Loyal = minimal 5 pesanan selesai.
        Aktif = transaksi selesai dalam 30 hari terakhir.
        Baru = bergabung dalam 30 hari terakhir dan belum memiliki transaksi selesai.
        Perlu Follow-up = transaksi terakhir 31–60 hari lalu.
        Tidak Aktif = tidak memenuhi kriteria di atas.
    </div>

</main>
</div>
</body>
</html>

<?php
$stmtData->close();
?>
