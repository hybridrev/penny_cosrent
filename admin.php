<?php
require_once "includes/admin_access.php";
if (!rentalAdminClientAllowed()) {
    http_response_code(403);
    exit("Admin report hanya dapat dibuka dari jaringan lokal.");
}

session_start();
require_once "config/database.php";

if (empty($_SESSION["admin_csrf_token"])) {
    $_SESSION["admin_csrf_token"] = bin2hex(random_bytes(32));
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
};

$tabInput = $_GET["tab"] ?? "report";
$activeTab = is_string($tabInput) && in_array($tabInput, ["report", "costumes", "users", "feedback"], true)
    ? $tabInput
    : "report";
$searchInput = $_GET["q"] ?? "";
$search = is_string($searchInput) ? trim($searchInput) : "";
$searchPattern = "%" . $search . "%";
$loadError = false;
$costumeLoadError = false;
$userLoadError = false;
$editError = false;
$summary = [
    "total_rentals" => 0,
    "pending_count" => 0,
    "total_value" => 0,
];
$rentals = [];
$itemsByRental = [];
$editRental = null;
$costumes = [];
$editCostume = null;
$users = [];
$rentalHistoryByUser = [];
$feedbackLoadError = false;
$feedbacks = [];

$noticeMessages = [
    "updated" => "Transaksi berhasil diperbarui.",
    "deleted" => "Transaksi beserta detail dan pembayarannya berhasil dihapus.",
    "costume_created" => "Kostum berhasil ditambahkan.",
    "costume_updated" => "Detail kostum berhasil diperbarui.",
    "costume_deleted" => "Varian kostum berhasil dihapus.",
    "feedback_deleted" => "Kritik atau saran berhasil dihapus.",
];
$errorMessages = [
    "invalid" => "Data perubahan tidak valid. Periksa kembali isian Anda.",
    "not_found" => "Transaksi rental tidak ditemukan.",
    "costume_not_found" => "Kostum tidak ditemukan.",
    "stock" => "Stok kostum tidak mencukupi untuk perubahan jumlah tersebut.",
    "duplicate" => "Nama kostum dan ukuran tersebut sudah terdaftar.",
    "costume_in_use" => "Kostum ini digunakan pada transaksi rental, jadi tidak dapat dihapus.",
    "image_required" => "Unggah gambar JPG untuk kostum baru yang belum memiliki preview.",
    "image_invalid" => "Gambar harus berupa JPG/JPEG yang valid dan berukuran maksimal 5 MB.",
    "image_exists" => "Preview gambar untuk nama kostum ini sudah ada; file tidak ditimpa.",
    "email_exists" => "Email tersebut sudah digunakan akun lain.",
    "user_not_found" => "Akun tidak ditemukan.",
    "failed" => "Operasi gagal diproses. Silakan coba kembali.",
    "feedback_not_found" => "Kritik atau saran tidak ditemukan.",
    "not_found" => "Kritik atau saran tidak ditemukan.",
];
$noticeKey = $_GET["notice"] ?? "";
$errorKey = $_GET["error"] ?? "";
$noticeMessage = is_string($noticeKey) ? ($noticeMessages[$noticeKey] ?? "") : "";
$errorMessage = is_string($errorKey) ? ($errorMessages[$errorKey] ?? "") : "";

$editInput = $activeTab === "report" ? ($_GET["edit"] ?? "") : "";
$editId = is_string($editInput) ? filter_var($editInput, FILTER_VALIDATE_INT) : false;
if ($editInput !== "" && ($editId === false || $editId < 1)) {
    $editError = true;
}

$editCostumeInput = $activeTab === "costumes" ? ($_GET["edit_costume"] ?? "") : "";
$editCostumeId = is_string($editCostumeInput)
    ? filter_var($editCostumeInput, FILTER_VALIDATE_INT)
    : false;
if ($editCostumeInput !== "" && ($editCostumeId === false || $editCostumeId < 1)) {
    $editError = true;
}

if ($activeTab === "report") {
try {
    $summaryStmt = $conn->query(
        "SELECT
            COUNT(*) AS total_rentals,
            COALESCE(SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END), 0) AS pending_count,
            COALESCE(SUM(total_price), 0) AS total_value
         FROM rentals"
    );
    $summary = $summaryStmt->fetch(PDO::FETCH_ASSOC);

    $rentalSql =
        "SELECT
            r.rental_id,
            r.user_id,
            COALESCE(NULLIF(cp.full_name, ''), NULLIF(r.renter_name, ''), u.username, 'Tidak diketahui') AS customer_name,
            COALESCE(NULLIF(u.username, ''), 'Perental tamu') AS username,
            COALESCE(NULLIF(u.email, ''), NULLIF(r.renter_email, ''), '—') AS customer_email,
            COALESCE(NULLIF(cp.phone, ''), NULLIF(r.renter_phone, ''), '—') AS customer_phone,
            COALESCE(NULLIF(cp.address, ''), NULLIF(r.renter_address, ''), '—') AS customer_address,
            r.start_date,
            r.return_date,
            r.duration_days,
            r.total_price,
            r.status,
            r.created_at
         FROM rentals r
         LEFT JOIN users u ON u.user_id = r.user_id
         LEFT JOIN customer_profiles cp ON cp.user_id = r.user_id";

    $rentalParams = [];
    if ($search !== "") {
        $rentalSql .=
            " WHERE (
                cp.full_name LIKE :profile_name
                OR r.renter_name LIKE :renter_name
                OR u.username LIKE :username
                OR u.email LIKE :user_email
                OR r.renter_email LIKE :renter_email
                OR cp.phone LIKE :profile_phone
                OR r.renter_phone LIKE :renter_phone
                OR EXISTS (
                    SELECT 1
                    FROM rental_details rd_search
                    INNER JOIN costumes c_search ON c_search.costume_id = rd_search.costume_id
                    WHERE rd_search.rental_id = r.rental_id
                        AND c_search.costume_name LIKE :costume_name
                )
            )";

        $rentalParams = [
            ":profile_name" => $searchPattern,
            ":renter_name" => $searchPattern,
            ":username" => $searchPattern,
            ":user_email" => $searchPattern,
            ":renter_email" => $searchPattern,
            ":profile_phone" => $searchPattern,
            ":renter_phone" => $searchPattern,
            ":costume_name" => $searchPattern,
        ];
    }

    $rentalSql .= " ORDER BY r.created_at DESC, r.rental_id DESC";
    $rentalsStmt = $conn->prepare($rentalSql);
    $rentalsStmt->execute($rentalParams);
    $rentals = $rentalsStmt->fetchAll(PDO::FETCH_ASSOC);

    if ($rentals) {
        $rentalPlaceholders = [];
        $rentalIdParams = [];
        foreach ($rentals as $index => $rental) {
            $placeholder = ":rental_" . $index;
            $rentalPlaceholders[] = $placeholder;
            $rentalIdParams[$placeholder] = (int) $rental["rental_id"];
        }

        $itemsSql =
            "SELECT
                rd.rental_id,
                rd.detail_id,
                c.costume_name,
                c.size,
                rd.quantity,
                rd.subtotal
             FROM rental_details rd
             LEFT JOIN costumes c ON c.costume_id = rd.costume_id
             WHERE rd.rental_id IN (" . implode(", ", $rentalPlaceholders) . ")
             ORDER BY rd.rental_id DESC, rd.detail_id";
        $itemsStmt = $conn->prepare($itemsSql);
        $itemsStmt->execute($rentalIdParams);

        foreach ($itemsStmt->fetchAll(PDO::FETCH_ASSOC) as $item) {
            $itemsByRental[(int) $item["rental_id"]][] = $item;
        }
    }

    if ($editInput !== "" && !$editError) {
        $editStmt = $conn->prepare(
            "SELECT
                r.rental_id,
                r.user_id,
                r.renter_name,
                r.renter_email,
                r.renter_phone,
                r.renter_address,
                r.start_date,
                r.return_date,
                r.duration_days,
                r.total_price,
                r.status,
                u.username,
                u.email AS user_email,
                cp.full_name AS profile_name,
                cp.phone AS profile_phone,
                cp.address AS profile_address
             FROM rentals r
             LEFT JOIN users u ON u.user_id = r.user_id
             LEFT JOIN customer_profiles cp ON cp.user_id = r.user_id
             WHERE r.rental_id = :rental_id"
        );
        $editStmt->execute([":rental_id" => $editId]);
        $editRental = $editStmt->fetch(PDO::FETCH_ASSOC);

        if (!$editRental) {
            $editError = true;
        }
    }
} catch (PDOException $e) {
    error_log("Admin rental report failed: " . $e->getMessage());
    $loadError = true;
}
} elseif ($activeTab === "costumes") {
    try {
        $costumeSql =
            "SELECT costume_id, costume_name, description, size, price_per_3_days, stock
             FROM costumes";
        $costumeParams = [];
        if ($search !== "") {
            $costumeSql .=
                " WHERE costume_name LIKE :costume_name
                    OR description LIKE :description
                    OR size LIKE :size";
            $costumeParams = [
                ":costume_name" => $searchPattern,
                ":description" => $searchPattern,
                ":size" => $searchPattern,
            ];
        }
        $costumeSql .= " ORDER BY costume_name, size, costume_id";
        $costumesStmt = $conn->prepare($costumeSql);
        $costumesStmt->execute($costumeParams);
        $costumes = $costumesStmt->fetchAll(PDO::FETCH_ASSOC);

        if ($editCostumeInput !== "" && !$editError) {
            $editCostumeStmt = $conn->prepare(
                "SELECT costume_id, costume_name, description, size, price_per_3_days, stock
                 FROM costumes
                 WHERE costume_id = :costume_id"
            );
            $editCostumeStmt->execute([":costume_id" => $editCostumeId]);
            $editCostume = $editCostumeStmt->fetch(PDO::FETCH_ASSOC);
            if (!$editCostume) {
                $editError = true;
            }
        }
    } catch (PDOException $e) {
        error_log("Admin costume report failed: " . $e->getMessage());
        $costumeLoadError = true;
    }
} elseif ($activeTab === "users") {
    try {
        $userSql =
            "SELECT
                u.user_id,
                u.username,
                u.email,
                u.created_at,
                cp.full_name,
                cp.phone,
                cp.address,
                COALESCE(rh.costume_names, '—') AS rental_costumes,
                COALESCE(rh.rental_count, 0) AS rental_count
             FROM users u
             LEFT JOIN customer_profiles cp ON cp.user_id = u.user_id
             LEFT JOIN (
                SELECT
                    r.user_id,
                    COUNT(DISTINCT r.rental_id) AS rental_count,
                    GROUP_CONCAT(
                        DISTINCT c.costume_name
                        ORDER BY c.costume_name
                        SEPARATOR ', '
                    ) AS costume_names
                FROM rentals r
                LEFT JOIN rental_details rd ON rd.rental_id = r.rental_id
                LEFT JOIN costumes c ON c.costume_id = rd.costume_id
                WHERE r.user_id IS NOT NULL
                GROUP BY r.user_id
             ) rh ON rh.user_id = u.user_id";
        $userParams = [];
        if ($search !== "") {
            $userSql .=
                " WHERE u.username LIKE :username
                    OR u.email LIKE :email
                    OR cp.full_name LIKE :full_name
                    OR cp.phone LIKE :phone
                    OR cp.address LIKE :address";
            $userParams = [
                ":username" => $searchPattern,
                ":email" => $searchPattern,
                ":full_name" => $searchPattern,
                ":phone" => $searchPattern,
                ":address" => $searchPattern,
            ];
        }
        $userSql .= " ORDER BY u.created_at DESC, u.user_id DESC";
        $usersStmt = $conn->prepare($userSql);
        $usersStmt->execute($userParams);
        $users = $usersStmt->fetchAll(PDO::FETCH_ASSOC);

        if ($users) {
            $historyPlaceholders = [];
            $historyParams = [];
            foreach ($users as $index => $user) {
                $placeholder = ":history_user_" . $index;
                $historyPlaceholders[] = $placeholder;
                $historyParams[$placeholder] = (int) $user["user_id"];
            }

            $historyStmt = $conn->prepare(
                "SELECT
                    r.user_id,
                    r.rental_id,
                    c.costume_name,
                    r.start_date,
                    r.return_date
                 FROM rentals r
                 INNER JOIN rental_details rd ON rd.rental_id = r.rental_id
                 LEFT JOIN costumes c ON c.costume_id = rd.costume_id
                 WHERE r.user_id IN (" . implode(", ", $historyPlaceholders) . ")
                 ORDER BY r.start_date DESC, r.rental_id DESC, rd.detail_id ASC"
            );
            $historyStmt->execute($historyParams);
            foreach ($historyStmt->fetchAll(PDO::FETCH_ASSOC) as $history) {
                $rentalHistoryByUser[(int) $history["user_id"]][] = $history;
            }
        }
    } catch (PDOException $e) {
        error_log("Admin user report failed: " . $e->getMessage());
        $userLoadError = true;
    }
} else {
    try {
        $conn->exec(
            "CREATE TABLE IF NOT EXISTS feedbacks (
                feedback_id int(11) NOT NULL AUTO_INCREMENT,
                user_id int(11) DEFAULT NULL,
                name varchar(100) DEFAULT NULL,
                email varchar(100) DEFAULT NULL,
                message text NOT NULL,
                created_at timestamp NOT NULL DEFAULT current_timestamp(),
                PRIMARY KEY (feedback_id),
                KEY user_id (user_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci"
        );
        $feedbacksStmt = $conn->query(
            "SELECT
                f.feedback_id,
                f.user_id,
                COALESCE(NULLIF(f.name, ''), NULLIF(u.username, ''), 'Anonim') AS name,
                f.message,
                f.created_at
             FROM feedbacks f
             LEFT JOIN users u ON u.user_id = f.user_id
             ORDER BY f.created_at DESC, f.feedback_id DESC"
        );
        $feedbacks = $feedbacksStmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Admin feedback report failed: " . $e->getMessage());
        $feedbackLoadError = true;
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $activeTab === "costumes"
        ? "Kelola Kostum"
        : ($activeTab === "users"
            ? "Kelola Akun"
            : ($activeTab === "feedback" ? "Kritik dan Saran" : "Laporan Rental")) ?> | Penny Cosrent</title>
    <link rel="stylesheet" href="assets/css/homepage.css">
    <link rel="stylesheet" href="assets/css/admin.css">
</head>

<body class="home-page">
    <header class="admin-header">
        <a class="admin-brand" href="index.php">
            <img src="assets/images/logo.png" alt="Logo Penny Cosrent">
            <span>Penny Cosrent</span>
        </a>
        <a class="admin-home-link" href="index.php">Kembali ke beranda</a>
    </header>

    <main class="admin-content">
        <section class="admin-heading">
            <p class="eyebrow">ADMIN · PENNY COSRENT</p>
            <h1><?= $activeTab === "costumes"
                ? "Kelola Kostum"
                : ($activeTab === "users"
                    ? "Kelola Akun"
                    : ($activeTab === "feedback" ? "Kritik dan Saran" : "Laporan Data Rental")) ?></h1>
            <p>
                <?= $activeTab === "costumes"
                    ? "Tambah kostum baru atau perbarui deskripsi dan harga rental."
                    : ($activeTab === "users"
                        ? "Lihat data diri akun dan riwayat rental berdasarkan transaksi."
                        : ($activeTab === "feedback"
                            ? "Masukan dari pengunjung untuk pengembangan Penny Cosrent."
                            : "Data transaksi rental, penyewa, kostum, dan harga paket.")) ?>
            </p>
        </section>

        <nav class="admin-tabs" aria-label="Menu admin">
            <a class="<?= $activeTab === "report" ? "is-active" : "" ?>" href="admin.php?tab=report">Report Rental</a>
            <a class="<?= $activeTab === "costumes" ? "is-active" : "" ?>" href="admin.php?tab=costumes">Kelola Kostum</a>
            <a class="<?= $activeTab === "users" ? "is-active" : "" ?>" href="admin.php?tab=users">Kelola Akun</a>
            <a class="<?= $activeTab === "feedback" ? "is-active" : "" ?>" href="admin.php?tab=feedback">Kritik dan Saran</a>
        </nav>

        <?php if ($noticeMessage !== ""): ?>
            <p class="admin-notice"><?= $escape($noticeMessage) ?></p>
        <?php endif; ?>
        <?php if ($errorMessage !== "" || $editError): ?>
            <p class="admin-error">
                <?= $escape(
                    $errorMessage !== ""
                        ? $errorMessage
                        : ($activeTab === "costumes"
                            ? "Kostum tidak ditemukan."
                            : ($activeTab === "users" ? "Akun tidak ditemukan." : "Transaksi rental tidak ditemukan."))
                ) ?>
            </p>
        <?php endif; ?>

        <?php if ($activeTab === "report"): ?>
        <?php if ($loadError): ?>
            <p class="admin-error">
                Laporan tidak dapat dimuat. Pastikan migrasi kolom data rental sudah dijalankan.
            </p>
        <?php else: ?>
            <section class="report-summary" aria-label="Ringkasan rental">
                <article class="summary-card">
                    <span>Total pesanan</span>
                    <strong><?= (int) $summary["total_rentals"] ?></strong>
                </article>
                <article class="summary-card">
                    <span>Menunggu konfirmasi</span>
                    <strong><?= (int) $summary["pending_count"] ?></strong>
                </article>
                <article class="summary-card">
                    <span>Total nilai pesanan</span>
                    <strong>Rp <?= number_format((float) $summary["total_value"], 0, ",", ".") ?></strong>
                </article>
            </section>

            <?php if ($editRental): ?>
                <section class="report-table-section edit-rental-section" id="edit-rental">
                    <div class="report-title">
                        <h2>Edit Rental #<?= (int) $editRental["rental_id"] ?></h2>
                        <a class="admin-home-link" href="admin.php">Batal</a>
                    </div>

                    <form class="rental-edit-form" action="process/admin_rental_process.php" method="POST">
                        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["admin_csrf_token"]) ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="rental_id" value="<?= (int) $editRental["rental_id"] ?>">

                        <div class="edit-customer-summary">
                            <strong>
                                <?= $escape(
                                    $editRental["profile_name"]
                                        ?: ($editRental["renter_name"] ?: ($editRental["username"] ?: "Perental tamu"))
                                ) ?>
                            </strong>
                            <span><?= $escape($editRental["user_email"] ?: $editRental["renter_email"] ?: "Email tidak tersedia") ?></span>
                        </div>

                        <div class="edit-form-field">
                            <label for="rental_status">Status rental</label>
                            <select id="rental_status" name="rental_status" required>
                                <?php foreach (["pending", "confirmed", "ongoing", "completed", "cancelled"] as $status): ?>
                                    <option
                                        value="<?= $escape($status) ?>"
                                        <?= $editRental["status"] === $status ? "selected" : "" ?>
                                    ><?= $escape(ucfirst($status)) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <button class="admin-action-button" type="submit">
                            Simpan Perubahan
                        </button>
                    </form>
                </section>
            <?php endif; ?>

            <section class="report-table-section" aria-labelledby="rentals-heading">
                <div class="report-title">
                    <h2 id="rentals-heading">Data Perental</h2>
                    <span><?= count($rentals) ?> transaksi<?= $search !== "" ? " ditemukan" : "" ?></span>
                </div>

                <form class="report-search" action="admin.php" method="GET">
                    <label for="report-search-input">Cari nama, email, telepon, username, atau kostum</label>
                    <div>
                        <input
                            id="report-search-input"
                            type="search"
                            name="q"
                            value="<?= $escape($search) ?>"
                            placeholder="Masukkan kata pencarian"
                        >
                        <button class="admin-action-button" type="submit">Cari</button>
                        <?php if ($search !== ""): ?>
                            <a class="admin-cancel-link" href="admin.php">Reset</a>
                        <?php endif; ?>
                    </div>
                </form>

                <?php if ($rentals): ?>
                    <div class="report-table-wrap">
                        <table class="report-table">
                            <thead>
                                <tr>
                                    <th>No.</th>
                                    <th>Nama Penyewa</th>
                                    <th>Email</th>
                                    <th>Telepon</th>
                                    <th class="rental-address-column">Alamat</th>
                                    <th>Nama Kostum</th>
                                    <th>Tanggal Mulai</th>
                                    <th>Tanggal Kembali</th>
                                    <th>Durasi</th>
                                    <th>Total Harga</th>
                                    <th class="rental-status-column">Status</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($rentals as $rentalIndex => $rental): ?>
                                    <?php $rentalId = (int) $rental["rental_id"]; ?>
                                    <tr>
                                        <td><?= $rentalIndex + 1 ?></td>
                                        <td><?= $escape($rental["customer_name"]) ?></td>
                                        <td><?= $escape($rental["customer_email"]) ?></td>
                                        <td><?= $escape($rental["customer_phone"]) ?></td>
                                        <td class="rental-address-column"><?= nl2br($escape($rental["customer_address"])) ?></td>
                                        <td>
                                            <?php if (!empty($itemsByRental[$rentalId])): ?>
                                                <ul class="rental-items">
                                                    <?php foreach ($itemsByRental[$rentalId] as $item): ?>
                                                        <li>
                                                            <?= $escape($item["costume_name"] ?? "Kostum dihapus") ?>
                                                            × <?= (int) $item["quantity"] ?>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            <?php else: ?>
                                                <span>Detail tidak tersedia</span>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= $escape(date("d-m-Y", strtotime($rental["start_date"]))) ?></td>
                                        <td><?= $escape(date("d-m-Y", strtotime($rental["return_date"]))) ?></td>
                                        <td><?= (int) $rental["duration_days"] ?> hari</td>
                                        <td>Rp <?= number_format((float) $rental["total_price"], 0, ",", ".") ?></td>
                                        <td class="rental-status-column">
                                            <?= $escape(ucfirst((string) $rental["status"])) ?>
                                        </td>
                                        <td>
                                            <div class="report-actions">
                                                <a class="admin-edit-link" href="admin.php?edit=<?= $rentalId ?>#edit-rental">Edit</a>
                                                <form
                                                    action="process/admin_rental_process.php"
                                                    method="POST"
                                                    onsubmit="return confirm('Hapus transaksi #<?= $rentalId ?> beserta detail dan pembayarannya?');"
                                                >
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["admin_csrf_token"]) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="rental_id" value="<?= $rentalId ?>">
                                                    <button class="admin-delete-button" type="submit">Hapus</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p class="report-empty">
                        <?= $search !== "" ? "Tidak ada transaksi yang cocok dengan pencarian." : "Belum ada data rental." ?>
                    </p>
                <?php endif; ?>
            </section>
        <?php endif; ?>
        <?php elseif ($activeTab === "costumes"): ?>
            <?php if ($costumeLoadError): ?>
                <p class="admin-error">Data kostum tidak dapat dimuat dari database.</p>
            <?php else: ?>
                <section class="report-table-section costume-form-section" id="costume-form">
                    <div class="report-title">
                        <h2><?= $editCostume ? "Edit Kostum" : "Tambah Kostum" ?></h2>
                        <?php if ($editCostume): ?>
                            <a class="admin-cancel-link" href="admin.php?tab=costumes&amp;q=<?= rawurlencode($search) ?>">Batal</a>
                        <?php endif; ?>
                    </div>

                    <?php
                    $formCostumeName = $editCostume["costume_name"] ?? "";
                    $formCostumeImage = "assets/images/costume/"
                        . rawurlencode((string) $formCostumeName) . "/1.jpg";
                    $formCostumeImageFile = __DIR__ . DIRECTORY_SEPARATOR . "assets"
                        . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "costume"
                        . DIRECTORY_SEPARATOR . (string) $formCostumeName
                        . DIRECTORY_SEPARATOR . "1.jpg";
                    ?>

                    <form
                        class="rental-edit-form costume-edit-form"
                        action="process/admin_costume_process.php"
                        method="POST"
                        enctype="multipart/form-data"
                    >
                        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["admin_csrf_token"]) ?>">
                        <input type="hidden" name="action" value="<?= $editCostume ? "update" : "create" ?>">
                        <?php if ($editCostume): ?>
                            <input type="hidden" name="costume_id" value="<?= (int) $editCostume["costume_id"] ?>">
                        <?php endif; ?>

                        <div class="edit-form-grid">
                            <div class="edit-form-field">
                                <label for="costume_name">Nama kostum</label>
                                <input
                                    id="costume_name"
                                    type="text"
                                    name="costume_name"
                                    maxlength="100"
                                    value="<?= $escape($formCostumeName) ?>"
                                    required
                                >
                            </div>
                            <div class="edit-form-field">
                                <label for="size">Ukuran</label>
                                <input
                                    id="size"
                                    type="text"
                                    name="size"
                                    maxlength="20"
                                    value="<?= $escape($editCostume["size"] ?? "") ?>"
                                    required
                                >
                            </div>
                            <div class="edit-form-field">
                                <label for="price_per_3_days">Harga rental</label>
                                <input
                                    id="price_per_3_days"
                                    type="number"
                                    name="price_per_3_days"
                                    min="0.01"
                                    max="9999999999.99"
                                    step="0.01"
                                    value="<?= $escape($editCostume["price_per_3_days"] ?? "") ?>"
                                    required
                                >
                            </div>
                            <div class="edit-form-field">
                                <label for="costume_image">Preview gambar (JPG/JPEG, maks. 5 MB)</label>
                                <input
                                    id="costume_image"
                                    type="file"
                                    name="costume_image"
                                    accept=".jpg,.jpeg,image/jpeg"
                                >
                            </div>
                        </div>

                        <?php if ($editCostume && is_file($formCostumeImageFile)): ?>
                            <img class="costume-admin-preview" src="<?= $escape($formCostumeImage) ?>" alt="Preview <?= $escape($formCostumeName) ?>">
                        <?php endif; ?>

                        <div class="edit-form-field">
                            <label for="description">Deskripsi</label>
                            <textarea
                                id="description"
                                name="description"
                                maxlength="5000"
                                rows="4"
                            ><?= $escape($editCostume["description"] ?? "") ?></textarea>
                        </div>

                        <!-- <p class="costume-form-help">
                            Kostum dengan nama yang sama dikelompokkan di katalog. Tambahkan ukuran berbeda sebagai varian.
                            Nama dan deskripsi berlaku untuk semua varian; ukuran dan harga rental 3 hari berlaku untuk varian ini.
                            Stok tidak berubah saat mengedit; kostum baru dimulai dengan stok 1. Unggah JPG jika nama belum memiliki preview.
                        </p> -->
                        <button class="admin-action-button" type="submit">
                            <?= $editCostume ? "Simpan Perubahan" : "Tambah Kostum" ?>
                        </button>
                    </form>
                </section>

                <section class="report-table-section" aria-labelledby="costumes-heading">
                    <div class="report-title">
                        <h2 id="costumes-heading">Daftar Kostum</h2>
                        <span><?= count($costumes) ?> varian<?= $search !== "" ? " ditemukan" : "" ?></span>
                    </div>
                    <form class="report-search" action="admin.php" method="GET">
                        <input type="hidden" name="tab" value="costumes">
                        <label for="costume-search-input">Cari nama, deskripsi, atau ukuran kostum</label>
                        <div>
                            <input
                                id="costume-search-input"
                                type="search"
                                name="q"
                                value="<?= $escape($search) ?>"
                                placeholder="Masukkan kata pencarian"
                            >
                            <button class="admin-action-button" type="submit">Cari</button>
                            <?php if ($search !== ""): ?>
                                <a class="admin-cancel-link" href="admin.php?tab=costumes">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php if ($costumes): ?>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                            <th>ID</th>
                                            <th>Nama Kostum</th>
                                            <th>Deskripsi</th>
                                            <th>Harga Rental 3 Hari</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($costumes as $costume): ?>
                                        <tr>
                                            <td><?= (int) $costume["costume_id"] ?></td>
                                            <td><?= $escape($costume["costume_name"]) ?></td>
                                            <td><?= nl2br($escape($costume["description"] ?? "—")) ?></td>
                                            <td>Rp <?= number_format((float) $costume["price_per_3_days"], 0, ",", ".") ?></td>
                                            <td>
                                                <div class="report-actions">
                                                    <a
                                                        class="admin-edit-link"
                                                        href="admin.php?tab=costumes&amp;edit_costume=<?= (int) $costume["costume_id"] ?>&amp;q=<?= rawurlencode($search) ?>#costume-form"
                                                    >Edit</a>
                                                    <form
                                                        action="process/admin_costume_process.php"
                                                        method="POST"
                                                        onsubmit="return confirm('Hapus varian kostum #<?= (int) $costume["costume_id"] ?>? Jika dipakai dalam transaksi rental, penghapusan akan ditolak.');"
                                                    >
                                                        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["admin_csrf_token"]) ?>">
                                                        <input type="hidden" name="action" value="delete">
                                                        <input type="hidden" name="costume_id" value="<?= (int) $costume["costume_id"] ?>">
                                                        <button class="admin-delete-button" type="submit">Hapus</button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="report-empty">
                            <?= $search !== "" ? "Tidak ada kostum yang cocok dengan pencarian." : "Belum ada data kostum." ?>
                        </p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php elseif ($activeTab === "users"): ?>
            <?php if ($userLoadError): ?>
                <p class="admin-error">Data akun tidak dapat dimuat dari database.</p>
            <?php else: ?>
                <section class="report-table-section" aria-labelledby="users-heading">
                    <div class="report-title">
                        <h2 id="users-heading">Akun Terdaftar</h2>
                        <span><?= count($users) ?> akun<?= $search !== "" ? " ditemukan" : "" ?></span>
                    </div>
                    <form class="report-search" action="admin.php" method="GET">
                        <input type="hidden" name="tab" value="users">
                        <label for="user-search-input">Cari nama, telepon, alamat, username, atau email</label>
                        <div>
                            <input
                                id="user-search-input"
                                type="search"
                                name="q"
                                value="<?= $escape($search) ?>"
                                placeholder="Masukkan kata pencarian"
                            >
                            <button class="admin-action-button" type="submit">Cari</button>
                            <?php if ($search !== ""): ?>
                                <a class="admin-cancel-link" href="admin.php?tab=users">Reset</a>
                            <?php endif; ?>
                        </div>
                    </form>
                    <?php if ($users): ?>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <th>ID Akun</th>
                                        <th>Nama Lengkap</th>
                                        <th>Email</th>
                                        <th>Telepon</th>
                                        <th>Alamat</th>
                                        <th>Riwayat Kostum</th>
                                        <th>Total Rental</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($users as $user): ?>
                                        <tr>
                                            <td><?= (int) $user["user_id"] ?></td>
                                            <td><?= $escape($user["full_name"] ?? "Belum diisi") ?></td>
                                            <td><?= $escape($user["email"] ?? "—") ?></td>
                                            <td><?= $escape($user["phone"] ?? "—") ?></td>
                                            <td><?= nl2br($escape($user["address"] ?? "—")) ?></td>
                                            <td>
                                                <?php $historyUserId = (int) $user["user_id"]; ?>
                                                <?php if (!empty($rentalHistoryByUser[$historyUserId])): ?>
                                                    <button
                                                        class="admin-edit-link rental-history-button"
                                                        type="button"
                                                        data-history-dialog="history-dialog-<?= $historyUserId ?>"
                                                    >Lihat Riwayat</button>
                                                <?php else: ?>
                                                    <button
                                                        class="admin-edit-link rental-history-button"
                                                        type="button"
                                                        data-history-dialog="history-dialog-<?= $historyUserId ?>"
                                                    >Lihat Riwayat</button>
                                                <?php endif; ?>
                                            </td>
                                            <td><?= (int) $user["rental_count"] ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <?php foreach ($users as $user): ?>
                            <?php
                            $historyUserId = (int) $user["user_id"];
                            $historyRows = $rentalHistoryByUser[$historyUserId] ?? [];
                            ?>
                            <dialog class="rental-history-dialog" id="history-dialog-<?= $historyUserId ?>">
                                <div class="rental-history-header">
                                    <h3>Riwayat Rental - <?= $escape($user["full_name"] ?? $user["username"] ?? "Pengguna") ?></h3>
                                    <button class="rental-history-close" type="button" data-close-history aria-label="Tutup">×</button>
                                </div>
                                <?php if ($historyRows): ?>
                                    <div class="report-table-wrap">
                                        <table class="rental-history-table">
                                            <thead>
                                                <tr>
                                                    <th>No</th>
                                                    <th>Nama Kostum</th>
                                                    <th>Tanggal Mulai</th>
                                                    <th>Tanggal Kembali</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                <?php foreach ($historyRows as $historyIndex => $history): ?>
                                                    <tr>
                                                        <td><?= $historyIndex + 1 ?></td>
                                                        <td><?= $escape($history["costume_name"] ?? "Kostum tidak tersedia") ?></td>
                                                        <td><?= $escape(date("d-m-Y", strtotime($history["start_date"]))) ?></td>
                                                        <td><?= $escape(date("d-m-Y", strtotime($history["return_date"]))) ?></td>
                                                    </tr>
                                                <?php endforeach; ?>
                                            </tbody>
                                        </table>
                                    </div>
                                <?php else: ?>
                                    <p class="rental-history-empty">Belum ada riwayat rental.</p>
                                <?php endif; ?>
                            </dialog>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p class="report-empty">
                            <?= $search !== "" ? "Tidak ada akun yang cocok dengan pencarian." : "Belum ada akun terdaftar." ?>
                        </p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php else: ?>
            <?php if ($feedbackLoadError): ?>
                <p class="admin-error">Data kritik dan saran tidak dapat dimuat. Jalankan migrasi database terlebih dahulu.</p>
            <?php else: ?>
                <section class="report-table-section" aria-labelledby="feedback-heading">
                    <div class="report-title">
                        <h2 id="feedback-heading">Masukan Pengunjung</h2>
                        <span><?= count($feedbacks) ?> pesan</span>
                    </div>
                    <?php if ($feedbacks): ?>
                        <div class="report-table-wrap">
                            <table class="report-table">
                                <thead>
                                    <tr>
                                        <th>ID</th>
                                        <th>Nama</th>
                                        <th>Kritik / Saran</th>
                                        <th>Tanggal</th>
                                        <th>Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($feedbacks as $feedback): ?>
                                        <tr>
                                            <td><?= (int) $feedback["feedback_id"] ?></td>
                                            <td><?= $escape($feedback["name"]) ?></td>
                                            <td><?= nl2br($escape($feedback["message"])) ?></td>
                                            <td><?= $escape($feedback["created_at"]) ?></td>
                                            <td>
                                                <form
                                                    action="process/admin_feedback_process.php"
                                                    method="POST"
                                                    onsubmit="return confirm('Hapus kritik atau saran ini?');"
                                                >
                                                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["admin_csrf_token"]) ?>">
                                                    <input type="hidden" name="action" value="delete">
                                                    <input type="hidden" name="feedback_id" value="<?= (int) $feedback["feedback_id"] ?>">
                                                    <button class="admin-delete-button" type="submit">Hapus</button>
                                                </form>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <p class="report-empty">Belum ada kritik atau saran.</p>
                    <?php endif; ?>
                </section>
            <?php endif; ?>
        <?php endif; ?>
    </main>
    <script>
        document.querySelectorAll("[data-history-dialog]").forEach((button) => {
            button.addEventListener("click", () => {
                const dialog = document.getElementById(button.dataset.historyDialog);
                if (dialog && typeof dialog.showModal === "function") {
                    dialog.showModal();
                }
            });
        });

        document.querySelectorAll("[data-close-history]").forEach((button) => {
            button.addEventListener("click", () => {
                const dialog = button.closest("dialog");
                if (dialog) {
                    dialog.close();
                }
            });
        });

        document.querySelectorAll(".rental-history-dialog").forEach((dialog) => {
            dialog.addEventListener("click", (event) => {
                if (event.target === dialog) {
                    dialog.close();
                }
            });
        });
    </script>
</body>
</html>
