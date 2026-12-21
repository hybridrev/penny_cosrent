<?php
session_start();

require_once "../config/database.php";

$redirectProfile = static function (string $query): void {
    header("Location: ../pages/profile.php?" . $query);
    exit;
};

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    exit("Metode request tidak diizinkan.");
}

$userId = isset($_SESSION["user_id"])
    ? filter_var($_SESSION["user_id"], FILTER_VALIDATE_INT)
    : false;
if (!is_int($userId) || $userId < 1) {
    header("Location: ../auth/login.php");
    exit;
}

$csrfToken = $_POST["csrf_token"] ?? "";
if (
    !is_string($csrfToken)
    || !isset($_SESSION["profile_csrf_token"])
    || !hash_equals($_SESSION["profile_csrf_token"], $csrfToken)
) {
    http_response_code(403);
    exit("Request tidak valid. Muat ulang halaman dan coba kembali.");
}

$action = $_POST["action"] ?? "";
if (!is_string($action)) {
    $redirectProfile("error=invalid");
}

if ($action === "cancel_rental") {
    $rentalIdInput = $_POST["rental_id"] ?? "";
    $rentalId = is_string($rentalIdInput)
        ? filter_var($rentalIdInput, FILTER_VALIDATE_INT)
        : false;
    if ($rentalId === false || $rentalId < 1) {
        $redirectProfile("error=invalid");
    }

    try {
        $conn->beginTransaction();
        $rentalStmt = $conn->prepare(
            "SELECT status
             FROM rentals
             WHERE rental_id = :rental_id AND user_id = :user_id
             FOR UPDATE"
        );
        $rentalStmt->execute([
            ":rental_id" => $rentalId,
            ":user_id" => $userId,
        ]);
        $rental = $rentalStmt->fetch(PDO::FETCH_ASSOC);

        if (!$rental || !in_array($rental["status"], ["pending", "confirmed"], true)) {
            $conn->rollBack();
            $redirectProfile("error=cannot_cancel");
        }

        $cancelStmt = $conn->prepare(
            "UPDATE rentals
             SET status = 'cancelled'
             WHERE rental_id = :rental_id
               AND user_id = :user_id
               AND status IN ('pending', 'confirmed')"
        );
        $cancelStmt->execute([
            ":rental_id" => $rentalId,
            ":user_id" => $userId,
        ]);
        if ($cancelStmt->rowCount() !== 1) {
            $conn->rollBack();
            $redirectProfile("error=cannot_cancel");
        }
        $conn->commit();
    } catch (PDOException $e) {
        if ($conn->inTransaction()) {
            $conn->rollBack();
        }

        error_log("User rental cancellation failed: " . $e->getMessage());
        $redirectProfile("error=failed");
    }

    $redirectProfile("notice=rental_cancelled");
}

if ($action !== "update_profile") {
    $redirectProfile("error=invalid");
}

$inputs = [];
foreach (["full_name", "email", "phone", "address"] as $field) {
    $value = $_POST[$field] ?? null;
    if (!is_string($value)) {
        $redirectProfile("error=invalid");
    }
    $inputs[$field] = trim($value);
}

$fullNameLength = preg_match_all("/./us", $inputs["full_name"]);
$addressLength = preg_match_all("/./us", $inputs["address"]);
if (
    $fullNameLength === false
    || $fullNameLength < 1
    || $fullNameLength > 100
    || strlen($inputs["email"]) > 100
    || filter_var($inputs["email"], FILTER_VALIDATE_EMAIL) === false
    || !preg_match('/^[0-9+().\-\s]{6,20}$/', $inputs["phone"])
    || $addressLength === false
    || $addressLength < 1
    || $addressLength > 1000
) {
    $redirectProfile("error=invalid");
}

try {
    $conn->beginTransaction();

    $profileStmt = $conn->prepare(
        "SELECT profile_id
         FROM customer_profiles
         WHERE user_id = :user_id
         FOR UPDATE"
    );
    $profileStmt->execute([":user_id" => $userId]);
    $profileId = $profileStmt->fetchColumn();

    $userStmt = $conn->prepare(
        "UPDATE users
         SET email = :email
         WHERE user_id = :user_id"
    );
    $userStmt->execute([
        ":email" => $inputs["email"],
        ":user_id" => $userId,
    ]);

    $legacyNumberColumn = $conn
        ->query("SHOW COLUMNS FROM customer_profiles LIKE 'number'")
        ->fetch(PDO::FETCH_ASSOC);
    if ($profileId !== false) {
        if ($legacyNumberColumn) {
            $profileUpdate = $conn->prepare(
                "UPDATE customer_profiles
                 SET full_name = :full_name, number = :number, phone = :phone, address = :address
                 WHERE user_id = :user_id"
            );
            $profileUpdate->execute([
                ":full_name" => $inputs["full_name"],
                ":number" => $inputs["phone"],
                ":phone" => $inputs["phone"],
                ":address" => $inputs["address"],
                ":user_id" => $userId,
            ]);
        } else {
            $profileUpdate = $conn->prepare(
                "UPDATE customer_profiles
                 SET full_name = :full_name, phone = :phone, address = :address
                 WHERE user_id = :user_id"
            );
            $profileUpdate->execute([
                ":full_name" => $inputs["full_name"],
                ":phone" => $inputs["phone"],
                ":address" => $inputs["address"],
                ":user_id" => $userId,
            ]);
        }
    } elseif ($legacyNumberColumn) {
        $profileInsert = $conn->prepare(
            "INSERT INTO customer_profiles (user_id, full_name, number, phone, address)
             VALUES (:user_id, :full_name, :number, :phone, :address)"
        );
        $profileInsert->execute([
            ":user_id" => $userId,
            ":full_name" => $inputs["full_name"],
            ":number" => $inputs["phone"],
            ":phone" => $inputs["phone"],
            ":address" => $inputs["address"],
        ]);
    } else {
        $profileInsert = $conn->prepare(
            "INSERT INTO customer_profiles (user_id, full_name, phone, address)
             VALUES (:user_id, :full_name, :phone, :address)"
        );
        $profileInsert->execute([
            ":user_id" => $userId,
            ":full_name" => $inputs["full_name"],
            ":phone" => $inputs["phone"],
            ":address" => $inputs["address"],
        ]);
    }

    $conn->commit();
    $_SESSION["username"] = $inputs["full_name"];
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    if ($e->getCode() === "23000") {
        $redirectProfile("error=email_exists");
    }

    error_log("User profile update failed: " . $e->getMessage());
    $redirectProfile("error=failed");
}

$redirectProfile("notice=profile_saved");
