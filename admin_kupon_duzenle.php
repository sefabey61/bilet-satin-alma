<?php
// admin_kupon_duzenle.php
require_once 'config.php';
require_once 'auth_admin.php';

$page_title = "Kupon Düzenle";
$error_message = '';
$coupon_uuid = $_GET['coupon_uuid'] ?? null;

if (!$coupon_uuid) {
    header("Location: admin_kuponlar.php?message=Geçersiz ID.");
    exit;
}

// Kuponu getir
try {
    $stmt = $pdo->prepare("SELECT * FROM coupons WHERE uuid = ?");
    $stmt->execute([$coupon_uuid]);
    $coupon = $stmt->fetch();
    
    if (!$coupon) {
        header("Location: admin_kuponlar.php?message=Kupon bulunamadı.");
        exit;
    }
} catch (PDOException $e) {
    die("Hata: " . $e->getMessage());
}

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $code = strtoupper(trim($_POST['code']));
    $discount_rate = (float)$_POST['discount_rate'];
    $usage_limit = (int)$_POST['usage_limit'];
    $expires_at = $_POST['expires_at'];

    if (empty($code) || $discount_rate <= 0 || $discount_rate > 1 || $usage_limit <= 0 || empty($expires_at)) {
        $error_message = "Tüm alanlar doğru doldurulmalıdır. İndirim Oranı 0.01 (%1) ile 1.0 (%100) arasında olmalıdır.";
    } else {
        try {
            // Kod değiştiyse, eşsiz mi kontrol et
            if ($code !== $coupon['code']) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM coupons WHERE code = ?");
                $stmt->execute([$code]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Bu kupon kodu zaten mevcut.";
                }
            }
            
            // Kullanım sayısı, yeni limitten büyük olamaz
            if ($usage_limit < $coupon['usage_count']) {
                 $error_message = "Kullanım limiti, mevcut kullanım sayısından ({$coupon['usage_count']}) az olamaz.";
            }

            if (empty($error_message)) {
                // Güncelle
                $stmt = $pdo->prepare("
                    UPDATE coupons 
                    SET code = ?, discount_rate = ?, usage_limit = ?, expires_at = ?
                    WHERE uuid = ?
                ");
                $stmt->execute([$code, $discount_rate, $usage_limit, $expires_at, $coupon_uuid]);
                
                header("Location: admin_kuponlar.php?message=Kupon başarıyla güncellendi.");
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
        
        <form action="admin_kupon_duzenle.php?coupon_uuid=<?php echo $coupon['uuid']; ?>" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            
            <div>
                <label for="code">Kupon Kodu:</label>
                <input type="text" id="code" name="code" value="<?php echo htmlspecialchars($coupon['code']); ?>" required>
            </div>
            <div>
                <label for="discount_rate">İndirim Oranı (Örn: %15 için 0.15):</label>
                <input type="number" step="0.01" min="0.01" max="1.00" id="discount_rate" name="discount_rate" value="<?php echo htmlspecialchars($coupon['discount_rate']); ?>" required>
            </div>
            <div>
                <label for="usage_limit">Kullanım Limiti:</label>
                <input type="number" min="<?php echo $coupon['usage_count']; // Mevcut kullanımdan aşağı düşemez ?>" id="usage_limit" name="usage_limit" value="<?php echo htmlspecialchars($coupon['usage_limit']); ?>" required>
                <small>Mevcut Kullanım: <?php echo $coupon['usage_count']; ?></small>
            </div>
            <div>
                <label for="expires_at">Son Kullanma Tarihi:</label>
                <input type="datetime-local" id="expires_at" name="expires_at" value="<?php echo date('Y-m-d\TH:i', strtotime($coupon['expires_at'])); ?>" required>
            </div>
            
            <button type="submit">Güncelle</button>
            <a href="admin_kuponlar.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>
</body>
</html>