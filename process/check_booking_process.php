<?php
session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../index.php");
    exit;
}

$csrfToken = $_POST["booking_csrf_token"] ?? "";
if (
    !is_string($csrfToken)
    || !isset($_SESSION["booking_csrf_token"])
    || !hash_equals($_SESSION["booking_csrf_token"], $csrfToken)
) {
    http_response_code(403);
    exit("Request tidak valid.");
}

$costumeIdInput = $_POST["costume_id"] ?? "";
$startInput = $_POST["start_date"] ?? "";
$costumeId = is_string($costumeIdInput)
    ? filter_var($costumeIdInput, FILTER_VALIDATE_INT)
    : false;

if (
    $costumeId === false
    || $costumeId < 1
    || !is_string($startInput)
) {
    header("Location: ../index.php");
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
    $costumeStmt = $conn->prepare("SELECT costume_name FROM costumes WHERE costume_id = :costume_id");
    $costumeStmt->execute([":costume_id" => $costumeId]);
    $costumeName = $costumeStmt->fetchColumn();
    if ($costumeName !== false) {
        header(
            "Location: ../pages/costume_detail.php?name="
                . rawurlencode((string) $costumeName)
                . "&booking=invalid"
        );
        exit;
    }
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

    $costumeStmt = $conn->prepare(
        "SELECT costume_id, costume_name
         FROM costumes
         WHERE costume_id = :costume_id
         FOR UPDATE"
    );
    $costumeStmt->execute([":costume_id" => $costumeId]);
    $costume = $costumeStmt->fetch(PDO::FETCH_ASSOC);

    if (!$costume) {
        $conn->rollBack();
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

    $available = $overlap === false && $weekConflict === false;

    if ($available) {
        if (empty($_SESSION["booking_check_token"])) {
            $_SESSION["booking_check_token"] = bin2hex(random_bytes(32));
        }
        $_SESSION["checked_booking"] = [
            "costume_id" => $costumeId,
            "start_date" => $startDate->format("Y-m-d"),
            "return_date" => $returnDate->format("Y-m-d"),
            "duration_days" => 3,
        ];
    } else {
        unset($_SESSION["checked_booking"], $_SESSION["booking_check_token"]);
    }

    $conn->commit();
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }
    error_log("Booking availability check failed: " . $e->getMessage());
    header(
        "Location: ../pages/costume_detail.php?name="
            . rawurlencode((string) $costume["costume_name"])
            . "&booking=server"
    );
    exit;
}

$query = $available ? "booking=available" : "booking=unavailable";
$query .= "&start_date=" . rawurlencode($startDate->format("Y-m-d"));
header(
    "Location: ../pages/costume_detail.php?name="
        . rawurlencode((string) $costume["costume_name"])
        . "&" . $query
);
exit;
