<?php
session_start();

require_once "../config/database.php";

$userId = isset($_SESSION["user_id"])
    ? filter_var($_SESSION["user_id"], FILTER_VALIDATE_INT)
    : false;
if (!is_int($userId) || $userId < 1) {
    header("Location: ../auth/login.php");
    exit;
}

$profileStmt = $conn->prepare(
    "SELECT u.email, cp.full_name, cp.phone, cp.address
     FROM users u
     LEFT JOIN customer_profiles cp ON cp.user_id = u.user_id
     WHERE u.user_id = :user_id"
);
$profileStmt->execute([":user_id" => $userId]);
$profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
if (!$profile) {
    $_SESSION = [];
    header("Location: ../auth/login.php");
    exit;
}

$rentalStmt = $conn->prepare(
    "SELECT r.rental_id, r.start_date, r.return_date, r.duration_days,
            r.total_price, r.status, rd.quantity, c.costume_name
     FROM rentals r
     LEFT JOIN rental_details rd ON rd.rental_id = r.rental_id
     LEFT JOIN costumes c ON c.costume_id = rd.costume_id
     WHERE r.user_id = :user_id
       AND r.status IN ('pending', 'confirmed', 'ongoing')
     ORDER BY r.start_date DESC, r.rental_id DESC, rd.detail_id"
);
$rentalStmt->execute([":user_id" => $userId]);
$rentals = [];
foreach ($rentalStmt->fetchAll(PDO::FETCH_ASSOC) as $rentalRow) {
    $rentalId = (int) $rentalRow["rental_id"];
    if (!isset($rentals[$rentalId])) {
        $rentals[$rentalId] = [
            "rental_id" => $rentalId,
            "start_date" => $rentalRow["start_date"],
            "return_date" => $rentalRow["return_date"],
            "duration_days" => $rentalRow["duration_days"],
            "total_price" => $rentalRow["total_price"],
            "status" => $rentalRow["status"],
            "items" => [],
        ];
    }

    if ($rentalRow["costume_name"] !== null) {
        $rentals[$rentalId]["items"][] = [
            "costume_name" => $rentalRow["costume_name"],
            "quantity" => $rentalRow["quantity"],
        ];
    }
}

if (empty($_SESSION["profile_csrf_token"])) {
    $_SESSION["profile_csrf_token"] = bin2hex(random_bytes(32));
}

$noticeMessages = [
    "profile_saved" => "Profil berhasil diperbarui.",
    "rental_cancelled" => "Pengajuan rental berhasil dibatalkan.",
];
$errorMessages = [
    "invalid" => "Periksa kembali data profil yang dimasukkan.",
    "email_exists" => "Email tersebut sudah digunakan akun lain.",
    "cannot_cancel" => "Rental tidak ditemukan atau sudah aktif sehingga tidak dapat dibatalkan.",
    "failed" => "Perubahan gagal disimpan. Silakan coba kembali.",
];
$notice = $_GET["notice"] ?? "";
$error = $_GET["error"] ?? "";
$noticeMessage = is_string($notice) ? ($noticeMessages[$notice] ?? "") : "";
$errorMessage = is_string($error) ? ($errorMessages[$error] ?? "") : "";
$statusLabels = [
    "pending" => "Menunggu konfirmasi",
    "confirmed" => "Disetujui, belum aktif",
    "ongoing" => "Sedang berlangsung",
];
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
};
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya | Penny Cosrent</title>
    <link rel="stylesheet" href="../assets/css/homepage.css">
    <link rel="stylesheet" href="../assets/css/profile.css">
</head>
<body class="home-page profile-page">
    <div class="blur-group profile-shell">
        <header class="site-header">
            <a class="brand" href="../index.php?view=user">
                <img class="brand-logo" src="../assets/images/logo.png" alt="Logo Penny Cosrent">
            </a>
            <nav class="header-actions" aria-label="Navigasi akun">
                <a class="logout-link" href="../index.php?view=user">Beranda</a>
                <span class="logout-link current-page" aria-current="page">Profil</span>
            </nav>
        </header>

        <main class="profile-content">
            <section class="profile-panel" aria-labelledby="profile-heading">
                <div class="profile-heading">
                    <div>
                        <p class="eyebrow">AKUN SAYA</p>
                        <h1 id="profile-heading">Profil Pengguna</h1>
                        <p>Perbarui informasi akun dan data kontak rental Anda.</p>
                    </div>
                    <a class="profile-logout" href="../auth/logout.php">Logout</a>
                </div>

                <?php if ($noticeMessage !== ""): ?>
                    <p class="profile-message profile-success"><?= $escape($noticeMessage) ?></p>
                <?php endif; ?>
                <?php if ($errorMessage !== ""): ?>
                    <p class="profile-message profile-error"><?= $escape($errorMessage) ?></p>
                <?php endif; ?>

                <form action="../process/user_profile_process.php" method="POST" class="profile-form">
                    <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["profile_csrf_token"]) ?>">
                    <input type="hidden" name="action" value="update_profile">

                    <div class="profile-form-grid">
                        <label class="profile-field">
                            <span>Nama lengkap</span>
                            <input
                                type="text"
                                name="full_name"
                                value="<?= $escape($profile["full_name"] ?? "") ?>"
                                maxlength="100"
                                autocomplete="name"
                                required
                            >
                        </label>
                        <label class="profile-field">
                            <span>Email</span>
                            <input
                                type="email"
                                name="email"
                                value="<?= $escape($profile["email"]) ?>"
                                maxlength="100"
                                autocomplete="email"
                                required
                            >
                        </label>
                        <label class="profile-field">
                            <span>Nomor telepon</span>
                            <input
                                type="tel"
                                name="phone"
                                value="<?= $escape($profile["phone"] ?? "") ?>"
                                maxlength="20"
                                autocomplete="tel"
                                required
                            >
                        </label>
                        <label class="profile-field profile-address-field">
                            <span>Alamat</span>
                            <textarea
                                name="address"
                                maxlength="1000"
                                autocomplete="street-address"
                                rows="3"
                                required
                            ><?= $escape($profile["address"] ?? "") ?></textarea>
                        </label>
                    </div>
                    <button class="profile-save-button" type="submit">Simpan Perubahan</button>
                </form>
            </section>

            <section class="profile-panel" aria-labelledby="rentals-heading">
                <div class="profile-heading">
                    <div>
                        <p class="eyebrow">PEMESANAN</p>
                        <h2 id="rentals-heading">Rental Aktif</h2>
                        <p>Pengajuan dan rental yang masih berlangsung.</p>
                    </div>
                </div>

                <?php if ($rentals): ?>
                    <div class="rental-list">
                        <?php foreach ($rentals as $rental): ?>
                            <article class="rental-card">
                                <div class="rental-card-heading">
                                    <h3>Rental #<?= (int) $rental["rental_id"] ?></h3>
                                    <span class="rental-status status-<?= $escape($rental["status"]) ?>">
                                        <?= $escape($statusLabels[$rental["status"]] ?? $rental["status"]) ?>
                                    </span>
                                </div>
                                <?php if ($rental["items"]): ?>
                                    <ul class="rental-costume-list">
                                        <?php foreach ($rental["items"] as $item): ?>
                                            <li>
                                                <?= $escape($item["costume_name"]) ?>
                                                <span>× <?= (int) $item["quantity"] ?></span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                <?php else: ?>
                                    <p class="rental-muted">Detail kostum tidak tersedia.</p>
                                <?php endif; ?>
                                <dl class="rental-meta">
                                    <div>
                                        <dt>Tanggal</dt>
                                        <dd>
                                            <?= $escape(date("d/m/Y", strtotime($rental["start_date"]))) ?>
                                            –
                                            <?= $escape(date("d/m/Y", strtotime($rental["return_date"]))) ?>
                                        </dd>
                                    </div>
                                    <div>
                                        <dt>Durasi</dt>
                                        <dd><?= (int) $rental["duration_days"] ?> hari</dd>
                                    </div>
                                    <div>
                                        <dt>Total</dt>
                                        <dd>Rp <?= number_format((float) $rental["total_price"], 0, ",", ".") ?></dd>
                                    </div>
                                </dl>
                                <?php if (in_array($rental["status"], ["pending", "confirmed"], true)): ?>
                                    <form
                                        action="../process/user_profile_process.php"
                                        method="POST"
                                        class="rental-cancel-form"
                                        onsubmit="return confirm('Yakin ingin membatalkan rental ini?')"
                                    >
                                        <input type="hidden" name="csrf_token" value="<?= $escape($_SESSION["profile_csrf_token"]) ?>">
                                        <input type="hidden" name="action" value="cancel_rental">
                                        <input type="hidden" name="rental_id" value="<?= (int) $rental["rental_id"] ?>">
                                        <button class="rental-cancel-button" type="submit">Batalkan Rental</button>
                                    </form>
                                <?php endif; ?>
                            </article>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p class="empty-rentals">Belum ada rental aktif.</p>
                <?php endif; ?>
            </section>
        </main>
    </div>
</body>
</html>
