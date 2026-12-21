<?php
session_start();

require_once "../config/database.php";

$userId = isset($_SESSION["user_id"])
    ? filter_var($_SESSION["user_id"], FILTER_VALIDATE_INT)
    : false;
if (!is_int($userId) || $userId < 1) {
    header("Location: login.php");
    exit;
}

$profileStmt = $conn->prepare(
    "SELECT profile_id FROM customer_profiles WHERE user_id = :user_id"
);
$profileStmt->execute([":user_id" => $userId]);
if ($profileStmt->fetchColumn() !== false) {
    header("Location: ../index.php?view=user");
    exit;
}

if (empty($_SESSION["profile_completion_csrf_token"])) {
    $_SESSION["profile_completion_csrf_token"] = bin2hex(random_bytes(32));
}

$errorMessages = [
    "invalid" => "Periksa kembali nama lengkap, telepon, dan alamat.",
    "failed" => "Profil gagal disimpan. Silakan coba kembali.",
];
$error = $_GET["error"] ?? "";
$errorMessage = is_string($error) ? ($errorMessages[$error] ?? "") : "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $csrfToken = $_POST["csrf_token"] ?? "";
    if (
        !is_string($csrfToken)
        || !hash_equals($_SESSION["profile_completion_csrf_token"], $csrfToken)
    ) {
        http_response_code(403);
        exit("Request tidak valid. Muat ulang halaman dan coba kembali.");
    }

    $inputs = [];
    foreach (["full_name", "phone", "address"] as $field) {
        $value = $_POST[$field] ?? null;
        if (!is_string($value)) {
            $errorMessage = $errorMessages["invalid"];
            break;
        }
        $inputs[$field] = trim($value);
    }

    if (count($inputs) === 3) {
        $fullNameLength = preg_match_all("/./us", $inputs["full_name"]);
        $addressLength = preg_match_all("/./us", $inputs["address"]);
        $phone = $inputs["phone"];
        $valid = $fullNameLength !== false
            && $fullNameLength >= 1
            && $fullNameLength <= 100
            && preg_match('/^[0-9+().\-\s]{6,20}$/', $phone) === 1
            && $addressLength !== false
            && $addressLength >= 1
            && $addressLength <= 1000;

        if (!$valid) {
            $errorMessage = $errorMessages["invalid"];
        } else {
            try {
                $insertStmt = $conn->prepare(
                    "INSERT INTO customer_profiles (user_id, full_name, phone, address)
                     VALUES (:user_id, :full_name, :phone, :address)"
                );
                $insertStmt->execute([
                    ":user_id" => $userId,
                    ":full_name" => $inputs["full_name"],
                    ":phone" => $phone,
                    ":address" => $inputs["address"],
                ]);
                $_SESSION["username"] = $inputs["full_name"];
                unset($_SESSION["profile_completion_csrf_token"]);

                if (isset($_SESSION["pending_booking"])) {
                    unset($_SESSION["profile_return_costume"]);
                    header("Location: ../process/rent_process.php?confirm_pending=1");
                    exit;
                }

                $returnCostume = $_SESSION["profile_return_costume"] ?? "";
                unset($_SESSION["profile_return_costume"]);
                if (is_string($returnCostume) && $returnCostume !== "") {
                    $costumeStmt = $conn->prepare(
                        "SELECT costume_name FROM costumes WHERE costume_name = :costume_name"
                    );
                    $costumeStmt->execute([":costume_name" => $returnCostume]);
                    $registeredName = $costumeStmt->fetchColumn();
                    if ($registeredName !== false) {
                        $imagePath = dirname(__DIR__) . DIRECTORY_SEPARATOR . "assets"
                            . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "costume"
                            . DIRECTORY_SEPARATOR . $registeredName
                            . DIRECTORY_SEPARATOR . "1.jpg";
                        if (is_file($imagePath)) {
                            header(
                                "Location: ../pages/rental_form.php?name="
                                    . rawurlencode((string) $registeredName)
                            );
                            exit;
                        }
                    }
                }

                header("Location: ../index.php?view=user");
                exit;
            } catch (PDOException $e) {
                if ($e->getCode() === "23000") {
                    $profileStmt->execute([":user_id" => $userId]);
                    if ($profileStmt->fetchColumn() !== false) {
                        unset($_SESSION["profile_completion_csrf_token"]);
                        header("Location: ../index.php?view=user");
                        exit;
                    }
                }

                error_log("Legacy customer profile completion failed: " . $e->getMessage());
                $errorMessage = $errorMessages["failed"];
            }
        }
    }
}

$escape = static function ($value): string {
    return htmlspecialchars((string) $value, ENT_QUOTES, "UTF-8");
};
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lengkapi Profil | Penny Cosrent</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body class="auth-page">
    <a class="auth-home-button" href="../index.php">Back</a>
    <div class="auth-shell">
        <main class="auth-card">
            <p class="auth-eyebrow">PENNY COSRENT</p>
            <h1>Lengkapi profil</h1>
            <p class="auth-description">
                Lengkapi data diri akun sebelum menggunakan layanan rental.
            </p>

            <?php if ($errorMessage !== ""): ?>
                <p class="auth-error"><?= $escape($errorMessage) ?></p>
            <?php endif; ?>

            <form action="complete_profile.php" method="POST">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= $escape($_SESSION["profile_completion_csrf_token"]) ?>"
                >

                <div class="form-field">
                    <label for="full_name">Nama Lengkap</label>
                    <input id="full_name" type="text" name="full_name" maxlength="100" autocomplete="name" required>
                </div>

                <div class="form-field">
                    <label for="phone">Telepon</label>
                    <input id="phone" type="tel" name="phone" maxlength="20" autocomplete="tel" required>
                </div>

                <div class="form-field">
                    <label for="address">Alamat</label>
                    <textarea id="address" name="address" maxlength="1000" autocomplete="street-address" rows="3" required></textarea>
                </div>

                <button type="submit">Simpan Profil</button>
            </form>
        </main>
    </div>
</body>
</html>
