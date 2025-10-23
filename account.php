<?php
// account.php
require_once 'config.php';
require_once 'auth_user.php'; // Yetki kontrolü

$page_title = "Hesabım";

// Kullanıcı bilgilerini ve kredisini çek
try {
    $stmt = $pdo->prepare("SELECT name, email, credit, created_at FROM users WHERE uuid = ?");
    $stmt->execute([$current_user_uuid]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    die("Kullanıcı bilgileri getirilirken hata oluştu: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .account-info {
            background: #f9f9f9;
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
        }
        .account-info p {
            font-size: 1.1em;
            line-height: 1.6;
        }
        .account-info strong {
            display: inline-block;
            width: 120px;
            color: #555;
        }
        .credit {
            font-size: 1.5em !important;
            font-weight: bold;
            color: #007bff;
        }
    </style>
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container" style="max-width: 700px;">
        <h2><?php echo $page_title; ?></h2>
        
        <div class="account-info">
            <p>
                <strong>Ad Soyad:</strong>
                <?php echo htmlspecialchars($user['name']); ?>
            </p>
            <p>
                <strong>E-posta:</strong>
                <?php echo htmlspecialchars($user['email']); ?>
            </p>
            <p>
                <strong>Kayıt Tarihi:</strong>
                <?php echo date('d M Y', strtotime($user['created_at'])); ?>
            </p>
            <hr style="border: 0; border-top: 1px solid #eee; margin: 20px 0;">
            <p>
                <strong>Mevcut Kredi:</strong>
                <span class="credit"><?php echo number_format($user['credit'], 2, ',', '.'); ?> TL</span>
            </p>
        </div>
    </div>

</body>
</html>