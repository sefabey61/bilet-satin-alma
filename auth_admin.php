<?php
// auth_admin.php
// Bu dosya, config.php'nin zaten yüklendiğini varsayar.

// Giriş yapılmamışsa VEYA rol 'admin' değilse
if (!isLoggedIn() || getUserRole() !== 'admin') {
    // Yetkisiz erişim
    header("Location: index.php");
    exit;
}
?>