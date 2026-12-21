<?php
session_start();

require_once "../config/database.php";

$costumeRoot = __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "assets"
    . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "costume";
$costumeFolders = glob($costumeRoot . DIRECTORY_SEPARATOR . "*", GLOB_ONLYDIR);

if ($costumeFolders === false) {
    throw new RuntimeException("Gagal membaca folder katalog kostum.");
}

$availableFolders = [];
foreach ($costumeFolders as $folder) {
    if (is_file($folder . DIRECTORY_SEPARATOR . "1.jpg")) {
        $availableFolders[basename($folder)] = $folder;
    }
}

$name = $_GET["name"] ?? "";
$costumeFolder = is_string($name) ? ($availableFolders[$name] ?? null) : null;
$notFound = $costumeFolder === null;
$variants = [];

if ($notFound) {
    http_response_code(404);
    $name = "";
} else {
    $stmt = $conn->prepare(
        "SELECT costume_id, costume_name, description, category, size, price_per_3_days, stock
         FROM costumes
         WHERE costume_name = :costume_name
         ORDER BY price_per_3_days, costume_id"
    );
    $stmt->execute([":costume_name" => $name]);
    $variants = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

$isLoggedIn = isset($_SESSION["user_id"], $_SESSION["username"]);
$availableVariants = array_values(array_filter(
    $variants,
    static function ($variant) {
        return (int) $variant["stock"] > 0;
    }
));

$errorMessages = [
    "invalid_dates" => "Tanggal mulai rental tidak valid.",
    "unavailable" => "Kostum ini sedang tidak tersedia.",
    "server" => "Pemesanan gagal diproses. Silakan coba kembali.",
];
$error = $_GET["error"] ?? "";
if (!is_string($error)) {
    $error = "";
}
$errorMessage = $errorMessages[$error] ?? "";
$rentalSucceeded = isset($_GET["rented"]) && $_GET["rented"] === "success";
$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
};
if (empty($_SESSION["booking_csrf_token"])) {
    $_SESSION["booking_csrf_token"] = bin2hex(random_bytes(32));
}

$bookingStatus = $_GET["booking"] ?? "";
if (!is_string($bookingStatus)) {
    $bookingStatus = "";
}
$selectedStartInput = $_GET["start_date"] ?? "";
$selectedStartInput = is_string($selectedStartInput) ? $selectedStartInput : "";
$selectedStartDate = DateTimeImmutable::createFromFormat("!Y-m-d", $selectedStartInput);
$dateErrors = $selectedStartDate !== false
    ? DateTimeImmutable::getLastErrors()
    : false;
if (
    $selectedStartDate === false
    || ($dateErrors !== false && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0))
    || $selectedStartDate->format("Y-m-d") !== $selectedStartInput
) {
    $selectedStartDate = null;
}

$checkedBooking = $_SESSION["checked_booking"] ?? null;
$bookingConfirmedForPage = false;
if (
    is_array($checkedBooking)
    && (int) $checkedBooking["costume_id"] === (int) ($variants[0]["costume_id"] ?? 0)
    && $selectedStartDate !== null
    && ($checkedBooking["start_date"] ?? "") === $selectedStartDate->format("Y-m-d")
) {
    $bookingConfirmedForPage = true;
}

$description = "";
$lowestPrice = null;
$totalStock = 0;

foreach ($variants as $variant) {
    if ($description === "" && trim((string) $variant["description"]) !== "") {
        $description = (string) $variant["description"];
    }
    if ((int) $variant["stock"] > 0) {
        $price = (float) $variant["price_per_3_days"];
        $lowestPrice = $lowestPrice === null ? $price : min($lowestPrice, $price);
    }

    $totalStock += (int) $variant["stock"];
}

if (!$notFound && $description === "") {
    $description = "Kostum cosplay " . $name . ". Deskripsi produk lengkap belum ditambahkan.";
}

$imageUrl = "../assets/images/costume/" . rawurlencode($name) . "/1.jpg";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $notFound ? "Kostum tidak ditemukan" : htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?> | Penny Cosrent</title>
    <link rel="stylesheet" href="../assets/css/homepage.css">
    <link rel="stylesheet" href="../assets/css/costume-detail.css">
</head>

<body class="home-page">
    <a class="detail-home-button" href="../index.php?view=user">Back</a>
    <div class="blur-group">
        <header class="site-header">
            <a class="brand" href="../index.php">
                <img class="brand-logo" src="../assets/images/logo.png" alt="Logo Penny Cosrent">
            </a>
            <?php if ($isLoggedIn): ?>
                <a class="logout-link" href="profile.php">Profil</a>
            <?php else: ?>
                <a class="logout-link" href="../auth/login.php">Login</a>
            <?php endif; ?>
        </header>

        <main class="home-content detail-content">

            <?php if ($notFound): ?>
                <section class="costume-detail-panel">
                    <h1>Kostum tidak ditemukan</h1>
                    <p>Silakan pilih kostum dari katalog yang tersedia.</p>
                </section>
            <?php else: ?>
                <section class="costume-detail-panel">
                    <div class="detail-image-wrap">
                        <img
                            class="detail-image"
                            src="<?= htmlspecialchars($imageUrl, ENT_QUOTES, "UTF-8") ?>"
                            alt="Kostum <?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?>"
                        >
                    </div>

                    <div class="detail-information">
                        <p class="eyebrow">DETAIL KOSTUM</p>
                        <h1><?= htmlspecialchars($name, ENT_QUOTES, "UTF-8") ?></h1>

                        <dl class="costume-specifications">
                            <?php foreach ($variants as $variant): ?>
                                <div>
                                    <dt>Ukuran</dt>
                                    <dd><?= $escape($variant["size"] ?? "—") ?></dd>
                                </div>
                                <div>
                                    <dt>Kategori</dt>
                                    <dd><?= $escape($variant["category"] ?? "—") ?></dd>
                                </div>
                            <?php endforeach; ?>
                            <div>
                                <dt>Harga Rental</dt>
                                <dd>
                                    <?= $lowestPrice !== null
                                        ? "Rp " . number_format($lowestPrice, 0, ",", ".") . " / 3 hari"
                                        : "Belum tersedia" ?>
                                </dd>
                            </div>
                        </dl>

                        <?php if ($rentalSucceeded): ?>
                            <p class="detail-message detail-success">Pemesanan berhasil dibuat.</p>
                        <?php endif; ?>

                        <?php if ($errorMessage !== ""): ?>
                            <p class="detail-message detail-error">
                                <?= htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8") ?>
                            </p>
                        <?php endif; ?>

                        <?php if (!$variants): ?>
                            <p class="detail-message detail-error">
                                Data harga dan stok kostum ini belum dimasukkan ke database.
                            </p>
                            <button class="rent-button" type="button" disabled>Rent Now</button>
                        <?php else: ?>
                            <button
                                id="show-booking-form"
                                class="rent-button"
                                type="button"
                            >Rent Now</button>

                            <section
                                id="booking-panel"
                                class="booking-panel"
                                <?= ($_GET["booking"] ?? "") === "" ? "hidden" : "" ?>
                            >
                                <form
                                    class="booking-check-form"
                                    action="../process/check_booking_process.php"
                                    method="POST"
                                >
                                    <input type="hidden" name="costume_id" value="<?= (int) $variants[0]["costume_id"] ?>">
                                    <input
                                        type="hidden"
                                        name="booking_csrf_token"
                                        value="<?= $escape($_SESSION["booking_csrf_token"]) ?>"
                                    >
                                    <div class="detail-form-field">
                                        <label for="booking_start_date">Tanggal Mulai Rental</label>
                                        <input
                                            id="booking_start_date"
                                            type="date"
                                            name="start_date"
                                            min="<?= date("Y-m-d") ?>"
                                            value="<?= $escape($selectedStartInput) ?>"
                                            required
                                        >
                                    </div>
                                    <button class="rent-button" type="submit">Cek Tanggal Booking</button>
                                </form>

                                <?php if ($bookingStatus === "unavailable"): ?>
                                    <p class="detail-message detail-error">
                                        Kostum tidak tersedia. Kostum sudah memiliki booking pada minggu atau periode tanggal yang dipilih. Silakan pilih tanggal lain.
                                    </p>
                                <?php elseif ($bookingStatus === "invalid"): ?>
                                    <p class="detail-message detail-error">
                                        Tanggal mulai tidak valid atau sudah berlalu.
                                    </p>
                                <?php elseif ($bookingStatus === "server"): ?>
                                    <p class="detail-message detail-error">
                                        Pemeriksaan ketersediaan gagal. Silakan coba kembali.
                                    </p>
                                <?php elseif ($bookingStatus === "available" && $bookingConfirmedForPage): ?>
                                    <p class="detail-message detail-success">
                                        Kostum tersedia untuk booking pada tanggal yang dipilih.
                                    </p>
                                    <dl class="costume-specifications rental-specifications">
                                        <div>
                                            <dt>Tanggal Mulai</dt>
                                            <dd><?= $escape(date("d-m-Y", strtotime($checkedBooking["start_date"]))) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Tanggal Kembali</dt>
                                            <dd><?= $escape(date("d-m-Y", strtotime($checkedBooking["return_date"]))) ?></dd>
                                        </div>
                                        <div>
                                            <dt>Durasi</dt>
                                            <dd>3 Hari</dd>
                                        </div>
                                        <div>
                                            <dt>Harga Rental</dt>
                                            <dd>Rp <?= number_format((float) $lowestPrice, 0, ",", ".") ?> untuk 3 hari</dd>
                                        </div>
                                    </dl>
                                    <form action="../process/rent_process.php" method="POST">
                                        <input type="hidden" name="costume_id" value="<?= (int) $variants[0]["costume_id"] ?>">
                                        <input type="hidden" name="start_date" value="<?= $escape($checkedBooking["start_date"]) ?>">
                                        <input type="hidden" name="booking_check_token" value="<?= $escape($_SESSION["booking_check_token"] ?? "") ?>">
                                        <button class="rent-button" type="submit">Konfirmasi Booking</button>
                                    </form>
                                <?php endif; ?>
                            </section>
                        <?php endif; ?>
                        <p class="detail-description">
                            <?= nl2br(htmlspecialchars($description, ENT_QUOTES, "UTF-8")) ?>
                        </p>
                    </div>
                </section>
            <?php endif; ?>
        </main>
    </div>
    <script>
        const showBookingForm = document.getElementById("show-booking-form");
        const bookingPanel = document.getElementById("booking-panel");
        const bookingDateInput = document.getElementById("booking_start_date");

        if (showBookingForm && bookingPanel) {
            showBookingForm.addEventListener("click", () => {
                bookingPanel.hidden = false;
                if (bookingDateInput) {
                    bookingDateInput.focus();
                }
            });
        }

        if (bookingDateInput) {
            bookingDateInput.addEventListener("change", () => {
                bookingPanel.querySelectorAll(".detail-message.detail-success, .rental-specifications").forEach((element) => {
                    element.remove();
                });
                const confirmForm = bookingPanel.querySelector('form[action="../process/rent_process.php"]');
                if (confirmForm) {
                    confirmForm.remove();
                }
            });
        }
    </script>
</body>
</html>
