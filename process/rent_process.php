<?php
session_start();

require_once "../config/database.php";

$pendingBooking = $_SESSION["pending_booking"] ?? null;
$booking = null;

if ($_SERVER["REQUEST_METHOD"] === "GET" && ($_GET["confirm_pending"] ?? "") === "1") {
    if (is_array($pendingBooking)) {
        $booking = $pendingBooking;
    }
} elseif ($_SERVER["REQUEST_METHOD"] === "POST") {
    $costumeIdInput = $_POST["costume_id"] ?? "";
    $startInput = $_POST["start_date"] ?? "";
    $bookingCheckToken = $_POST["booking_check_token"] ?? "";
    $costumeId = is_string($costumeIdInput)
        ? filter_var($costumeIdInput, FILTER_VALIDATE_INT)
        : false;
    $checkedBooking = $_SESSION["checked_booking"] ?? null;

    if (
        $costumeId === false
        || $costumeId < 1
        || !is_string($startInput)
        || !is_string($bookingCheckToken)
        || !is_array($checkedBooking)
        || !isset($_SESSION["booking_check_token"])
        || !hash_equals($_SESSION["booking_check_token"], $bookingCheckToken)
        || (int) $checkedBooking["costume_id"] !== $costumeId
        || ($checkedBooking["start_date"] ?? "") !== $startInput
    ) {
        header("Location: ../index.php");
        exit;
    }

    $booking = [
        "costume_id" => $costumeId,
        "start_date" => $startInput,
    ];
} else {
    header("Location: ../index.php");
    exit;
}

if (!is_array($booking)) {
    header("Location: ../index.php");
    exit;
}

$costumeId = (int) ($booking["costume_id"] ?? 0);
$startInput = (string) ($booking["start_date"] ?? "");
if ($costumeId < 1 || $startInput === "") {
    header("Location: ../index.php");
    exit;
}

if (!isset($_SESSION["user_id"])) {
    $_SESSION["pending_booking"] = [
        "costume_id" => $costumeId,
        "start_date" => $startInput,
    ];
    $nameStmt = $conn->prepare("SELECT costume_name FROM costumes WHERE costume_id = :costume_id");
    $nameStmt->execute([":costume_id" => $costumeId]);
    $costumeName = $nameStmt->fetchColumn();
    header(
        "Location: ../auth/login.php?return_costume="
            . rawurlencode((string) $costumeName)
            . "&return_rental=1"
    );
    exit;
}

$userId = filter_var($_SESSION["user_id"], FILTER_VALIDATE_INT);
if (!is_int($userId) || $userId < 1) {
    unset($_SESSION["user_id"], $_SESSION["username"]);
    header("Location: ../auth/login.php");
    exit;
}

$startDate = DateTimeImmutable::createFromFormat("!Y-m-d", $startInput);
$dateErrors = DateTimeImmutable::getLastErrors();
$today = new DateTimeImmutable("today", new DateTimeZone("Asia/Jakarta"));
if (
    $startDate === false
    || ($dateErrors !== false && ($dateErrors["warning_count"] > 0 || $dateErrors["error_count"] > 0))
    || $startDate->format("Y-m-d") !== $startInput
    || $startDate < $today
) {
    unset($_SESSION["pending_booking"], $_SESSION["checked_booking"], $_SESSION["booking_check_token"]);
    header("Location: ../index.php");
    exit;
}
$returnDate = $startDate->modify("+3 days");
$startOfWeek = $startDate;
while ((int) $startOfWeek->format("N") !== 1) {
    $startOfWeek = $startOfWeek->modify("-1 day");
}
$endOfWeek = $startOfWeek->modify("+6 days");

try {
    $conn->beginTransaction();

    $profileStmt = $conn->prepare(
        "SELECT cp.full_name, cp.phone, cp.address, u.email
         FROM users u
         INNER JOIN customer_profiles cp ON cp.user_id = u.user_id
         WHERE u.user_id = :user_id
         FOR UPDATE"
    );
    $profileStmt->execute([":user_id" => $userId]);
    $profile = $profileStmt->fetch(PDO::FETCH_ASSOC);
    if (!$profile) {
        $conn->rollBack();
        $_SESSION["profile_return_costume"] = "";
        header("Location: ../auth/complete_profile.php");
        exit;
    }

    $costumeStmt = $conn->prepare(
        "SELECT costume_id, costume_name, price_per_3_days
         FROM costumes
         WHERE costume_id = :costume_id
         FOR UPDATE"
    );
    $costumeStmt->execute([":costume_id" => $costumeId]);
    $costume = $costumeStmt->fetch(PDO::FETCH_ASSOC);
    if (!$costume) {
        $conn->rollBack();
        unset($_SESSION["pending_booking"]);
        header("Location: ../index.php");
        exit;
    }

    $overlapStmt = $conn->prepare(
        "SELECT r.rental_id
         FROM rentals r
         INNER JOIN rental_details rd ON rd.rental_id = r.rental_id
         WHERE rd.costume_id = :costume_id
           AND r.status IN ('pending', 'confirmed', 'ongoing')
           AND r.start_date <= :new_return
           AND r.return_date >= :new_start
         LIMIT 1
         FOR UPDATE"
    );
    $overlapStmt->execute([
        ":costume_id" => $costumeId,
        ":new_start" => $startDate->format("Y-m-d"),
        ":new_return" => $returnDate->format("Y-m-d"),
    ]);
    $overlap = $overlapStmt->fetchColumn();

    $weekStmt = $conn->prepare(
        "SELECT r.rental_id
         FROM rentals r
         INNER JOIN rental_details rd ON rd.rental_id = r.rental_id
         WHERE rd.costume_id = :costume_id
           AND r.status IN ('pending', 'confirmed', 'ongoing')
           AND r.start_date BETWEEN :week_start AND :week_end
         LIMIT 1
         FOR UPDATE"
    );
    $weekStmt->execute([
        ":costume_id" => $costumeId,
        ":week_start" => $startOfWeek->format("Y-m-d"),
        ":week_end" => $endOfWeek->format("Y-m-d"),
    ]);
    $weekConflict = $weekStmt->fetchColumn();

    if ($overlap !== false || $weekConflict !== false) {
        $conn->rollBack();
        unset($_SESSION["pending_booking"], $_SESSION["checked_booking"], $_SESSION["booking_check_token"]);
        header(
            "Location: ../pages/costume_detail.php?name="
                . rawurlencode((string) $costume["costume_name"])
                . "&booking=unavailable&start_date="
                . rawurlencode($startDate->format("Y-m-d"))
        );
        exit;
    }

    $packagePrice = (float) $costume["price_per_3_days"];
    $rentalStmt = $conn->prepare(
        "INSERT INTO rentals
            (user_id, renter_name, renter_email, renter_phone, renter_address,
             start_date, return_date, duration_days, total_price, status)
         VALUES
            (:user_id, :renter_name, :renter_email, :renter_phone, :renter_address,
             :start_date, :return_date, 3, :total_price, 'pending')"
    );
    $rentalStmt->execute([
        ":user_id" => $userId,
        ":renter_name" => $profile["full_name"],
        ":renter_email" => $profile["email"],
        ":renter_phone" => $profile["phone"],
        ":renter_address" => $profile["address"],
        ":start_date" => $startDate->format("Y-m-d"),
        ":return_date" => $returnDate->format("Y-m-d"),
        ":total_price" => $packagePrice,
    ]);
    $rentalId = (int) $conn->lastInsertId();

    $detailStmt = $conn->prepare(
        "INSERT INTO rental_details
            (rental_id, costume_id, quantity, price, subtotal)
         VALUES (:rental_id, :costume_id, 1, :price, :subtotal)"
    );
    $detailStmt->execute([
        ":rental_id" => $rentalId,
        ":costume_id" => $costumeId,
        ":price" => $packagePrice,
        ":subtotal" => $packagePrice,
    ]);

    $conn->commit();
    unset($_SESSION["pending_booking"], $_SESSION["checked_booking"], $_SESSION["booking_check_token"]);
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log("Booking confirmation failed: " . $e->getMessage());
    unset($_SESSION["pending_booking"]);
    header("Location: ../index.php");
    exit;
}

header(
    "Location: ../pages/costume_detail.php?name="
        . rawurlencode((string) $costume["costume_name"])
        . "&rented=success"
);
exit;
