<?php
require_once "../config/database.php";
$errorMessages = [
    "invalid" => "Periksa kembali data pendaftaran Anda.",
    "email_exists" => "Email sudah terdaftar.",
    "failed" => "Terjadi kesalahan saat mendaftar. Silakan coba kembali.",
];
$error = $_GET["error"] ?? "";
$errorMessage = is_string($error) ? ($errorMessages[$error] ?? "") : "";
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun</title>
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>

<body class="auth-page" onload="document.querySelector('input[name=full_name]').focus()">
    <a class="auth-home-button" href="../index.php?view=user">Back</a>
    <div class="auth-shell">
        <!-- <header class="auth-header">
            <a class="auth-brand" href="../index.php" aria-label="Penny Cosrent - Beranda">
                <img class="auth-logo" src="../assets/images/logo.png" alt="Logo Penny Cosrent">
            </a>
            <a class="home-link" href="../index.php">Beranda</a>
        </header> -->

        <main class="auth-card">
            <p class="auth-eyebrow">GABUNG BERSAMA KAMI</p>
            <h1>Buat akun</h1>
            <p class="auth-description">Daftar untuk mulai menyewa kostum.</p>

            <?php if ($errorMessage !== ""): ?>
                <p class="auth-error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, "UTF-8") ?></p>
            <?php endif; ?>

            <form action="../process/signup_process.php" method="POST">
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

                <div class="form-field">
                    <label for="email">Email</label>
                    <input id="email" type="email" name="email" autocomplete="email" required>
                </div>

                <div class="form-field">
                    <label for="password">Password</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" required>
                </div>

                <button type="submit">Daftar</button>
            </form>

            <p class="auth-footer">Sudah punya akun? <a href="login.php">Login</a></p>
        </main>
    </div>
</body>
</html>
