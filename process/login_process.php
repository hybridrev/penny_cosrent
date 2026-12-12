<?php

session_start();

require_once "../config/database.php";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $emailInput = $_POST["email"] ?? "";
    $password = $_POST["password"] ?? "";
    $returnCostume = $_POST["return_costume"] ?? "";
    $returnRental = ($_POST["return_rental"] ?? "") === "1";
    $returnQuery = is_string($returnCostume) && $returnCostume !== ""
        ? "&return_costume=" . rawurlencode($returnCostume)
        : "";
    if ($returnRental && $returnQuery !== "") {
        $returnQuery .= "&return_rental=1";
    }

    if (!is_string($emailInput) || !is_string($password)) {
        header("Location: ../auth/login.php?error=invalid" . $returnQuery);
        exit;
    }
    $email = trim($emailInput);

    // Cari akun berdasarkan email
    $sql = "SELECT * FROM users WHERE email = :email";

    $stmt = $conn->prepare($sql);
    $stmt->execute([":email" => $email]);

    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    // Verifikasi password
    if ($user && password_verify($password, $user["password_hash"])) {

        // Membuat session baru
        session_regenerate_id(true);

        $_SESSION["user_id"] = $user["user_id"];
        $_SESSION["username"] = $user["username"];

        // Mengatur cookies Remember Email
        if (isset($_POST["remember_email"])) {

            setcookie(
                "remember_email",
                $email,
                [
                    "expires" => time() + (86400 * 30),
                    "path" => "/",
                    "secure" => !empty($_SERVER["HTTPS"]),
                    "httponly" => true,
                    "samesite" => "Lax"
                ]
            );

        } else {

            setcookie(
                "remember_email",
                "",
                [
                    "expires" => time() - 3600,
                    "path" => "/",
                    "httponly" => true,
                    "samesite" => "Lax"
                ]
            );

        }

        $profileStmt = $conn->prepare(
            "SELECT full_name FROM customer_profiles WHERE user_id = :user_id"
        );
        $profileStmt->execute([":user_id" => (int) $user["user_id"]]);
        $profileFullName = $profileStmt->fetchColumn();
        if ($profileFullName === false) {
            unset($_SESSION["profile_return_costume"]);
            if ($returnRental && is_string($returnCostume) && $returnCostume !== "") {
                $_SESSION["profile_return_costume"] = $returnCostume;
            }
            header("Location: ../auth/complete_profile.php");
            exit;
        }
        $_SESSION["username"] = $profileFullName;

        if (isset($_SESSION["pending_booking"])) {
            header("Location: rent_process.php?confirm_pending=1");
            exit;
        }

        if (is_string($returnCostume) && $returnCostume !== "") {
            $costumeFolders = glob(
                __DIR__ . DIRECTORY_SEPARATOR . ".." . DIRECTORY_SEPARATOR . "assets"
                    . DIRECTORY_SEPARATOR . "images" . DIRECTORY_SEPARATOR . "costume"
                    . DIRECTORY_SEPARATOR . "*",
                GLOB_ONLYDIR
            );

            if ($costumeFolders === false) {
                throw new RuntimeException("Gagal membaca folder katalog kostum.");
            }

            foreach ($costumeFolders as $folder) {
                if (basename($folder) === $returnCostume) {
                    if ($returnRental) {
                        header(
                            "Location: ../pages/rental_form.php?name="
                                . rawurlencode($returnCostume)
                        );
                        exit;
                    }

                    header(
                        "Location: ../pages/costume_detail.php?name="
                            . rawurlencode($returnCostume)
                    );
                    exit;
                }
            }
        }

        header("Location: ../index.php?view=user");
        exit;

    } else {

        header("Location: ../auth/login.php?error=credentials" . $returnQuery);
        exit;

    }

} else {

    header("Location: ../auth/login.php");
    exit;

}

?>