<?php
// sefer_sil.php
require_once 'config.php';
require_once 'auth_firma_admin.php'; // Yetki kontrolü

$trip_uuid = $_GET['trip_uuid'] ?? null;

if (!$trip_uuid) {
    header("Location: firma_admin_panel.php?message=Geçersiz sefer ID.");
    exit;
}

try {
    // Seferi sil
    // Güvenlik: Sadece bu adminin firmasına (current_firm_uuid) ait olan seferi sil
    $stmt = $pdo->prepare("DELETE FROM trips WHERE uuid = ? AND firm_uuid = ?");
    $stmt->execute([$trip_uuid, $current_firm_uuid]);
    
    if ($stmt->rowCount() > 0) {
        // Başarıyla silindi
        header("Location: firma_admin_panel.php?message=Sefer başarıyla silindi.");
    } else {
        // Silinecek sefer bulunamadı (ya ID yanlış ya da adminin firmasına ait değil)
        header("Location: firma_admin_panel.php?message=Silme işlemi başarısız. Sefer bulunamadı veya yetkiniz yok.");
    }
    exit;
    
} catch (PDOException $e) {
    // Biletler tablosunda bu sefere ait bilet varsa, FOREIGN KEY kısıtlaması
    // (ON DELETE CASCADE ayarlanmadıysa) hataya neden olabilir.
    // Bizim veritabanı şemamızda 'ON DELETE CASCADE' kullandığımız için
    // biletler de otomatik silinmelidir.
    header("Location: firma_admin_panel.php?message=Hata oluştu: ".$e->getMessage());
    exit;
}
?>