<?php

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: ../auth/signup.php");
    exit;
}

$signupUrl = static function (string $error): void {
    header("Location: ../auth/signup.php?error=" . rawurlencode($error));
    exit;
};

$inputs = [];
foreach (["email", "password", "full_name", "phone", "address"] as $field) {
    $value = $_POST[$field] ?? null;
    if (!is_string($value)) {
        $signupUrl("invalid");
    }
    $inputs[$field] = $field === "password" ? $value : trim($value);
}

$fullNameLength = preg_match_all("/./us", $inputs["full_name"], $fullNameCharacters);
$addressLength = preg_match_all("/./us", $inputs["address"]);
$passwordLength = preg_match_all("/./us", $inputs["password"]);
$phone = $inputs["phone"];

if (
    strlen($inputs["email"]) > 100
    || filter_var($inputs["email"], FILTER_VALIDATE_EMAIL) === false
    || $passwordLength === false
    || $passwordLength < 8
    || $passwordLength > 255
    || $fullNameLength === false
    || $fullNameLength < 1
    || $fullNameLength > 100
    || !preg_match('/^[0-9+().\-\s]{6,20}$/', $phone)
    || $addressLength === false
    || $addressLength < 1
    || $addressLength > 1000
) {
    $signupUrl("invalid");
}

$username = implode("", array_slice($fullNameCharacters[0], 0, 50));

try {
    $conn->beginTransaction();

    $stmt = $conn->prepare(
        "INSERT INTO users (username, email, password_hash)
         VALUES (:username, :email, :password_hash)"
    );
    $stmt->execute([
        ":username" => $username,
        ":email" => $inputs["email"],
        ":password_hash" => password_hash($inputs["password"], PASSWORD_DEFAULT),
    ]);
    $userId = (int) $conn->lastInsertId();

    $legacyNumberColumn = $conn
        ->query("SHOW COLUMNS FROM customer_profiles LIKE 'number'")
        ->fetch(PDO::FETCH_ASSOC);
    $requiresLegacyNumber = $legacyNumberColumn
        && $legacyNumberColumn["Null"] === "NO"
        && $legacyNumberColumn["Default"] === null;

    if ($requiresLegacyNumber) {
        $stmt = $conn->prepare(
            "INSERT INTO customer_profiles (user_id, full_name, number, phone, address)
             VALUES (:user_id, :full_name, :number, :phone, :address)"
        );
        $stmt->execute([
            ":user_id" => $userId,
            ":full_name" => $inputs["full_name"],
            ":number" => $phone,
            ":phone" => $phone,
            ":address" => $inputs["address"],
        ]);
    } else {
        $stmt = $conn->prepare(
            "INSERT INTO customer_profiles (user_id, full_name, phone, address)
             VALUES (:user_id, :full_name, :phone, :address)"
        );
        $stmt->execute([
            ":user_id" => $userId,
            ":full_name" => $inputs["full_name"],
            ":phone" => $phone,
            ":address" => $inputs["address"],
        ]);
    }

    $conn->commit();
} catch (PDOException $e) {
    if ($conn->inTransaction()) {
        $conn->rollBack();
    }

    if ($e->getCode() === "23000") {
        $signupUrl("email_exists");
    }

    error_log("Signup failed: " . $e->getMessage());
    $signupUrl("failed");
}

header("Location: ../auth/login.php?registered=1");
exit;