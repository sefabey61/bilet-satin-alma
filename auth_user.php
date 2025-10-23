<?php
// auth_user.php
// Bu dosya, config.php'nin zaten yüklendiğini varsayar.

// Giriş yapılmamışsa VEYA rol 'user' değilse
if (!isLoggedIn() || getUserRole() !== 'user') {
    // Yetkisiz erişim
    // Bilet alma sayfasında "Lütfen Giriş Yapın" uyarısı [cite: 18]
    // login.php'ye yönlendirmek daha mantıklı
    header("Location: login.php?message=Bilet almak için lütfen giriş yapın.");
    exit;
}

// Kullanıcının UUID'sini bir değişkene alalım
$current_user_uuid = $_SESSION['user_uuid'];
?>