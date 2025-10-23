<?php
// login.php
require_once 'config.php';

// Kullanıcı zaten giriş yapmışsa ana sayfaya yönlendir
if (isLoggedIn()) {
    header("Location: index.php");
    exit;
}

$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    if (empty($email) || empty($password)) {
        $error_message = "E-posta ve şifre zorunludur.";
    } else {
        try {
            // Kullanıcıyı bul
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            // Kullanıcı bulundu ve şifre doğru mu?
            if ($user && password_verify($password, $user['password'])) {
                
                // Başarılı giriş. Oturum (Session) bilgilerini ayarla
                $_SESSION['user_uuid'] = $user['uuid'];
                $_SESSION['user_name'] = $user['name'];
                $_SESSION['user_role'] = $user['role'];

                // Kullanıcıyı rolüne göre ilgili panele veya ana sayfaya yönlendir
                if ($user['role'] == 'admin') {
                    header("Location: admin_panel.php");
                } elseif ($user['role'] == 'firma_admin') {
                    
                    // *** GÜNCELLENEN KISIM BURASI ***
                    // Firma Admin'in hangi firmaya atandığını session'a kaydet
                    $_SESSION['firm_uuid'] = $user['firm_uuid']; 
                    // **********************************

                    header("Location: firma_admin_panel.php");
                } else {
                    header("Location: index.php");
                }
                exit;

            } else {
                $error_message = "Geçersiz e-posta veya şifre.";
            }
        } catch (PDOException $e) {
            $error_message = "Veritabanı hatası: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Giriş Yap</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container" style="max-width: 500px; margin-top: 50px;">
        
        <form action="login.php" method="POST">
            <h2>Giriş Yap</h2>

            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>

            <div>
                <label for="email">E-posta:</label>
                <input type="email" id="email" name="email" required>
            </div>
            <div>
                <label for="password">Şifre:</label>
                <input type="password" id="password" name="password" required>
            </div>
            <button type="submit">Giriş Yap</button>
            <p style="margin-top: 15px; text-align: center;">
                Hesabınız yok mu? <a href="register.php">Kayıt Ol</a>
            </p>
        </form>

    </div> 
    
</body>
</html>