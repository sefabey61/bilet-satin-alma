<?php
// admin_firma_admin_ekle.php
require_once 'config.php';
require_once 'auth_admin.php';

$page_title = "Yeni Firma Admin Ekle";
$error_message = '';

// Atama için tüm firmaları çek
try {
    $firms = $pdo->query("SELECT uuid, name FROM firms ORDER BY name")->fetchAll();
} catch (PDOException $e) {
    die("Firmalar getirilemedi: " . $e->getMessage());
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $firm_uuid = $_POST['firm_uuid']; // Atanacak firma 

    if (empty($name) || empty($email) || empty($password) || empty($firm_uuid)) {
        $error_message = "Tüm alanlar zorunludur.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Geçersiz e-posta adresi.";
    } else {
        try {
            // E-posta eşsiz mi?
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = "Bu e-posta adresi zaten kayıtlı.";
            } else {
                // Yeni kullanıcıyı 'firma_admin' rolüyle ekle
                $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                
                $stmt = $pdo->prepare("
                    INSERT INTO users (uuid, name, email, password, role, firm_uuid) 
                    VALUES (?, ?, ?, ?, 'firma_admin', ?)
                ");
                $stmt->execute([generateUUID(), $name, $email, $hashed_password, $firm_uuid]);
                
                header("Location: admin_firma_adminleri.php?message=Firma Admin başarıyla eklendi.");
                exit;
            }
        } catch (PDOException $e) {
            $error_message = "Hata oluştu: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <?php require 'nav.php'; ?>
    <div class="container" style="max-width: 600px;">
        <h2><?php echo $page_title; ?></h2>
        
        <form action="admin_firma_admin_ekle.php" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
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
                [cite_start]<label for="firm_uuid">Atanacak Firma:</label> [cite: 33]
                <select id="firm_uuid" name="firm_uuid" required>
                    <option value="">Firma Seçiniz...</option>
                    <?php foreach ($firms as $firm): ?>
                        <option value="<?php echo $firm['uuid']; ?>">
                            <?php echo htmlspecialchars($firm['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Ekle</button>
            <a href="admin_firma_adminleri.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>
</body>
</html>