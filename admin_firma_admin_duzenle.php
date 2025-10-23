<?php
// admin_firma_admin_duzenle.php
require_once 'config.php';
require_once 'auth_admin.php';

$page_title = "Firma Admin Düzenle";
$error_message = '';
$user_uuid = $_GET['user_uuid'] ?? null;

if (!$user_uuid) {
    header("Location: admin_firma_adminleri.php?message=Geçersiz ID.");
    exit;
}

// Firmaları ve düzenlenecek kullanıcıyı getir
try {
    $firms = $pdo->query("SELECT uuid, name FROM firms ORDER BY name")->fetchAll();
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE uuid = ? AND role = 'firma_admin'");
    $stmt->execute([$user_uuid]);
    $admin_user = $stmt->fetch();
    
    if (!$admin_user) {
        header("Location: admin_firma_adminleri.php?message=Kullanıcı bulunamadı.");
        exit;
    }
} catch (PDOException $e) {
    die("Hata: " . $e->getMessage());
}

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password']; // Yeni şifre
    $firm_uuid = $_POST['firm_uuid'];

    if (empty($name) || empty($email) || empty($firm_uuid)) {
        $error_message = "Ad Soyad, E-posta ve Atanacak Firma alanları zorunludur.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error_message = "Geçersiz e-posta adresi.";
    } else {
        try {
            // E-posta değiştiyse, eşsiz mi kontrol et
            if ($email !== $admin_user['email']) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM users WHERE email = ?");
                $stmt->execute([$email]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Bu e-posta adresi zaten kayıtlı.";
                }
            }

            if (empty($error_message)) {
                // Şifre güncelleniyor mu?
                if (!empty($password)) {
                    // Şifre güncelleniyor
                    $hashed_password = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, password = ?, firm_uuid = ?
                        WHERE uuid = ? AND role = 'firma_admin'
                    ");
                    $stmt->execute([$name, $email, $hashed_password, $firm_uuid, $user_uuid]);
                } else {
                    // Şifre GÜNCELLENMİYOR
                    $stmt = $pdo->prepare("
                        UPDATE users 
                        SET name = ?, email = ?, firm_uuid = ?
                        WHERE uuid = ? AND role = 'firma_admin'
                    ");
                    $stmt->execute([$name, $email, $firm_uuid, $user_uuid]);
                }
                
                header("Location: admin_firma_adminleri.php?message=Firma Admin başarıyla güncellendi.");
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
        
        <form action="admin_firma_admin_duzenle.php?user_uuid=<?php echo $admin_user['uuid']; ?>" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            
            <div>
                <label for="name">Ad Soyad:</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($admin_user['name']); ?>" required>
            </div>
            <div>
                <label for="email">E-posta:</label>
                <input type="email" id="email" name="email" value="<?php echo htmlspecialchars($admin_user['email']); ?>" required>
            </div>
            <div>
                <label for="password">Yeni Şifre:</label>
                <input type="password" id="password" name="password">
                <small style="color: #666;">(Değiştirmek istemiyorsanız boş bırakın)</small>
            </div>
            <div>
                <label for="firm_uuid">Atanacak Firma:</label>
                <select id="firm_uuid" name="firm_uuid" required>
                    <option value="">Firma Seçiniz...</option>
                    <?php foreach ($firms as $firm): ?>
                        <option value="<?php echo $firm['uuid']; ?>" <?php echo ($firm['uuid'] == $admin_user['firm_uuid']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($firm['name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <button type="submit">Güncelle</button>
            <a href="admin_firma_adminleri.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>
</body>
</html>