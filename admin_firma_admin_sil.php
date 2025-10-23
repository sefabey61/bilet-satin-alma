<?php
// admin_firma_admin_sil.php
require_once 'config.php';
require_once 'auth_admin.php';

$user_uuid = $_GET['user_uuid'] ?? null;

if (!$user_uuid) {
    header("Location: admin_firma_adminleri.php?message=Geçersiz ID.");
    exit;
}

// Güvenlik: Admin rolündeki bir kullanıcıyı silmeyi engelle
if (isLoggedIn() && $_SESSION['user_uuid'] == $user_uuid) {
     header("Location: admin_firma_adminleri.php?message=Hata: Kendinizi silemezsiniz.");
    exit;
}

try {
    // Sadece 'firma_admin' rolündekileri sil
    $stmt = $pdo->prepare("DELETE FROM users WHERE uuid = ? AND role = 'firma_admin'");
    $stmt->execute([$user_uuid]);
    
    if ($stmt->rowCount() > 0) {
        header("Location: admin_firma_adminleri.php?message=Firma Admin başarıyla silindi.");
    } else {
        header("Location: admin_firma_adminleri.php?message=Hata: Kullanıcı bulunamadı veya silme yetkiniz yok.");
    }
    exit;
    
} catch (PDOException $e) {
    header("Location: admin_firma_adminleri.php?message=Hata oluştu: ".$e->getMessage());
    exit;
}
?>