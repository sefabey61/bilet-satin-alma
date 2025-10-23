<?php
// admin_firma_ekle.php
require_once 'config.php';
require_once 'auth_admin.php';

$page_title = "Yeni Firma Ekle";
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);

    if (empty($name)) {
        $error_message = "Firma adı zorunludur.";
    } else {
        try {
            // Firma adının eşsiz (unique) olduğundan emin ol
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM firms WHERE name = ?");
            $stmt->execute([$name]);
            if ($stmt->fetchColumn() > 0) {
                $error_message = "Bu firma adı zaten kayıtlı.";
            } else {
                // Yeni firmayı ekle
                $stmt = $pdo->prepare("INSERT INTO firms (uuid, name) VALUES (?, ?)");
                $stmt->execute([generateUUID(), $name]);
                
                header("Location: admin_firmalar.php?message=Firma başarıyla eklendi.");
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
        
        <form action="admin_firma_ekle.php" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            <div>
                <label for="name">Firma Adı:</label>
                <input type="text" id="name" name="name" required>
            </div>
            <button type="submit">Ekle</button>
            <a href="admin_firmalar.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>
</body>
</html>