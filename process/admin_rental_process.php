<?php
require_once "../includes/admin_access.php";
if (!rentalAdminClientAllowed()) {
    http_response_code(403);
    exit("Aksi admin hanya dapat dilakukan dari jaringan lokal.");
}

session_start();
require_once "../config/database.php";

$redirectAdmin = static function (string $query): void {
    header("Location: ../admin.php?" . $query);
    exit;
};

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Metode request tidak diizinkan.");
}

$csrfToken = $_POST["csrf_token"] ?? "";
if (
    !is_string($csrfToken)
    || !isset($_SESSION["admin_csrf_token"])
    || !hash_equals($_SESSION["admin_csrf_token"], $csrfToken)
) {
    http_response_code(403);
    exit("Request tidak valid. Muat ulang halaman admin dan coba kembali.");
}

$action = $_POST["action"] ?? "";
$rentalIdInput = $_POST["rental_id"] ?? "";
$rentalId = is_string($rentalIdInput)
    ? filter_var($rentalIdInput, FILTER_VALIDATE_INT)
    : false;

if (
    !is_string($action)
    || !in_array($action, ["update", "delete"], true)
    || $rentalId === false
    || $rentalId < 1
) {
    $redirectAdmin("error=invalid");
}

$redirectAfterRollback = static function (string $query) use ($conn, $redirectAdmin): void {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    $redirectAdmin($query);
};

if ($action === "delete") {
    try {
        $conn->beginTransaction();

        $stmt = $conn->prepare(
            "SELECT status FROM rentals WHERE rental_id = :rental_id FOR UPDATE"
        );
        $stmt->execute([":rental_id" => $rentalId]);
        $rental = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$rental) {
            $redirectAfterRollback("error=not_found");
        }

        $stmt = $conn->prepare(
            "SELECT costume_id, quantity
             FROM rental_details
             WHERE rental_id = :rental_id
             FOR UPDATE"
        );
        $stmt->execute([":rental_id" => $rentalId]);
        $details = $stmt->fetchAll(PDO::FETCH_ASSOC);

        if (in_array($rental["status"], ["pending", "confirmed", "ongoing"], true)) {
            $restoreStock = $conn->prepare(
                "UPDATE costumes SET stock = stock + :quantity
                 WHERE costume_id = :costume_id"
            );
            foreach ($details as $detail) {
                $restoreStock->execute([
                    ":quantity" => (int) $detail["quantity"],
                    ":costume_id" => (int) $detail["costume_id"],
                ]);
            }
        }

        $stmt = $conn->prepare("DELETE FROM payments WHERE rental_id = :rental_id");
        $stmt->execute([":rental_id" => $rentalId]);

        $stmt = $conn->prepare("DELETE FROM rental_details WHERE rental_id = :rental_id");
        $stmt->execute([":rental_id" => $rentalId]);

        $stmt = $conn->prepare("DELETE FROM rentals WHERE rental_id = :rental_id");
        $stmt->execute([":rental_id" => $rentalId]);

        $conn->commit();
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        error_log("Admin rental deletion failed: " . $e->getMessage());
        $redirectAdmin("error=failed");
    }

    $redirectAdmin("notice=deleted");
}

$status = $_POST["rental_status"] ?? "";
if (
    !is_string($status)
    || !in_array($status, ["pending", "confirmed", "ongoing", "completed", "cancelled"], true)
) {
    $redirectAdmin("error=invalid");
}

try {
    $conn->beginTransaction();

    $rentalStmt = $conn->prepare(
        "SELECT rental_id FROM rentals WHERE rental_id = :rental_id FOR UPDATE"
    );
    $rentalStmt->execute([":rental_id" => $rentalId]);
    if (!$rentalStmt->fetch(PDO::FETCH_ASSOC)) {
        $redirectAfterRollback("error=not_found");
    }

    $stmt = $conn->prepare(
        "UPDATE rentals SET status = :status WHERE rental_id = :rental_id"
    );
    $stmt->execute([
        ":status" => $status,
        ":rental_id" => $rentalId,
    ]);

    $conn->commit();
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    error_log("Admin rental update failed: " . $e->getMessage());
    $redirectAdmin("error=failed");
}

$redirectAdmin("notice=updated");
