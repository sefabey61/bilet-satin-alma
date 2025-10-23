<?php
// auth_firma_admin.php
// Bu dosya, config.php'nin zaten yüklendiğini varsayar.

// Giriş yapılmamışsa VEYA rol 'firma_admin' değilse
if (!isLoggedIn() || getUserRole() !== 'firma_admin') {
    // VEYA firma_uuid'si session'da kayıtlı değilse
    if (empty($_SESSION['firm_uuid'])) {
        // Yetkisiz erişim
        header("Location: index.php");
        exit;
    }
}

// Firma Admin'in yönettiği firmanın UUID'sini bir değişkene alalım
$current_firm_uuid = $_SESSION['firm_uuid'];
?>