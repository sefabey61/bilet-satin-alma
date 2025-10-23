<?php
// register.php
require_once 'config.php';

// ... (dosyanın üstündeki PHP kayıt olma mantığı aynı kalıyor) ...
$error_message = '';
$success_message = '';
if ($_SERVER["REQUEST_METHOD"] == "POST") {
// ... (POST mantığı aynı kalıyor) ...
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Kayıt Ol</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container" style="max-width: 500px; margin-top: 50px;">

        <form action="register.php" method="POST">
            <h2>Kayıt Ol</h2>
            
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            <?php if ($success_message): ?>
                <p class="success"><?php echo $success_message; ?></p>
            <?php endif; ?>

            <div>
                <label for="name">Ad Soyad:</label>
                <input type="text" id="name" name="name" required>
            </div>
            <div>
                <label for="email">E-posta:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div>
                <label for="password">Şifre:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <div>
                <label for="password_confirm">Şifre Tekrar:</label>
                <input type="password" id="password_confirm" name="password_confirm" required>
            </div>
            <button type="submit">Kayıt Ol</button>
            <p style="margin-top: 15px; text-align: center;">
                Zaten bir hesabınız var mı? <a href="login.php">Giriş Yap</a>
            </p>
        </form>

    </div>

</body>
</html>