<?php
// admin_kupon_ekle.php
require_once 'config.php';
require_once 'auth_admin.php';

$page_title = "Yeni Kupon Ekle";
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $code = strtoupper(trim($_POST['code'])); // Kupon kodunu büyük harfe çevir
    $discount_rate = (float)$_POST['discount_rate']; // Yüzdeyi ondalığa çevir
    $usage_limit = (int)$_POST['usage_limit'];
    $expires_at = $_POST['expires_at'];

    // Doğrulama
    if (empty($code) || $discount_rate <= 0 || $discount_rate > 1 || $usage_limit <= 0 || empty($expires_at)) {
        $error_message = "Tüm alanlar doğru doldurulmalıdır. İndirim Oranı 0.01 (%1) ile 1.0 (%100) arasında olmalıdır.";
    } else {
        try {
            // Kupon kodu eşsiz mi?
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM coupons WHERE code = ?");
            $stmt->execute([$code]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = "Bu kupon kodu zaten mevcut.";
            } else {
                // Yeni kuponu ekle
                $stmt = $pdo->prepare("
                    INSERT INTO coupons (uuid, code, discount_rate, usage_limit, expires_at) 
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([generateUUID(), $code, $discount_rate, $usage_limit, $expires_at]);
                
                header("Location: admin_kuponlar.php?message=Kupon başarıyla eklendi.");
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
        
        <form action="admin_kupon_ekle.php" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            
            <div>
                <label for="code">Kupon Kodu:</label>
                <input type="text" id="code" name="code" required>
            </div>
            <div>
                <label for="discount_rate">İndirim Oranı (Örn: %15 için 0.15):</label>
                <input type="number" step="0.01" min="0.01" max="1.00" id="discount_rate" name="discount_rate" required>
            </div>
            <div>
                <label for="usage_limit">Kullanım Limiti:</label>
                <input type="number" min="1" id="usage_limit" name="usage_limit" required>
            </div>
            <div>
                <label for="expires_at">Son Kullanma Tarihi:</label>
                <input type="datetime-local" id="expires_at" name="expires_at" required>
            </div>
            
            <button type="submit">Ekle</button>
            <a href="admin_kuponlar.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>
</body>
</html>