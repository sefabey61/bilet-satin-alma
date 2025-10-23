<?php
// admin_kupon_sil.php
require_once 'config.php';
require_once 'auth_admin.php';

$coupon_uuid = $_GET['coupon_uuid'] ?? null;

if (!$coupon_uuid) {
    header("Location: admin_kuponlar.php?message=Geçersiz ID.");
    exit;
}

try {
    // Kuponu sil
    $stmt = $pdo->prepare("DELETE FROM coupons WHERE uuid = ?");
    $stmt->execute([$coupon_uuid]);
    
    if ($stmt->rowCount() > 0) {
        header("Location: admin_kuponlar.php?message=Kupon başarıyla silindi.");
    } else {
        header("Location: admin_kuponlar.php?message=Hata: Kupon bulunamadı.");
    }
    exit;
    
} catch (PDOException $e) {
    // Bu kupon bir bilette kullanıldıysa (ileride eklenecek bir özellik),
    // FOREIGN KEY hatası alınabilir. Şimdilik bu durum göz ardı edilmiştir.
    header("Location: admin_kuponlar.php?message=Hata oluştu: ".$e->getMessage());
    exit;
}
?>