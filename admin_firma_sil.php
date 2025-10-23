<?php
// admin_firma_sil.php
require_once 'config.php';
require_once 'auth_admin.php';

$firm_uuid = $_GET['firm_uuid'] ?? null;

if (!$firm_uuid) {
    header("Location: admin_firmalar.php?message=Geçersiz ID.");
    exit;
}

try {
    // Firmayı sil
    // Veritabanı şemasında (database.php)
    // trips -> ON DELETE CASCADE (Seferler silinir)
    // users -> ON DELETE SET NULL (Firma Adminlerin firm_uuid'si NULL olur)
    // ayarlandığı için bu sorgu güvenlidir.
    
    $stmt = $pdo->prepare("DELETE FROM firms WHERE uuid = ?");
    $stmt->execute([$firm_uuid]);
    
    if ($stmt->rowCount() > 0) {
        header("Location: admin_firmalar.php?message=Firma başarıyla silindi.");
    } else {
        header("Location: admin_firmalar.php?message=Hata: Firma bulunamadı.");
    }
    exit;
    
} catch (PDOException $e) {
    header("Location: admin_firmalar.php?message=Hata oluştu: ".$e->getMessage());
    exit;
}
?>