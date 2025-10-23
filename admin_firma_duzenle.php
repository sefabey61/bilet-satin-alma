<?php
// admin_firma_duzenle.php
require_once 'config.php';
require_once 'auth_admin.php';

$page_title = "Firma Düzenle";
$error_message = '';
$firm_uuid = $_GET['firm_uuid'] ?? null;

if (!$firm_uuid) {
    header("Location: admin_firmalar.php?message=Geçersiz ID.");
    exit;
}

// Firmayı getir
try {
    $stmt = $pdo->prepare("SELECT * FROM firms WHERE uuid = ?");
    $stmt->execute([$firm_uuid]);
    $firm = $stmt->fetch();
    
    if (!$firm) {
        header("Location: admin_firmalar.php?message=Firma bulunamadı.");
        exit;
    }
} catch (PDOException $e) {
    die("Hata: " . $e->getMessage());
}

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $name = trim($_POST['name']);

    if (empty($name)) {
        $error_message = "Firma adı zorunludur.";
    } else {
        try {
            // İsim değiştiyse, yeni ismin eşsiz olup olmadığını kontrol et
            if ($name !== $firm['name']) {
                $stmt = $pdo->prepare("SELECT COUNT(*) FROM firms WHERE name = ?");
                $stmt->execute([$name]);
                if ($stmt->fetchColumn() > 0) {
                    $error_message = "Bu firma adı zaten kayıtlı.";
                }
            }

            if (empty($error_message)) {
                // Güncelle
                $stmt = $pdo->prepare("UPDATE firms SET name = ? WHERE uuid = ?");
                $stmt->execute([$name, $firm_uuid]);
                
                header("Location: admin_firmalar.php?message=Firma başarıyla güncellendi.");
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
        
        <form action="admin_firma_duzenle.php?firm_uuid=<?php echo $firm['uuid']; ?>" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>
            <div>
                <label for="name">Firma Adı:</label>
                <input type="text" id="name" name="name" value="<?php echo htmlspecialchars($firm['name']); ?>" required>
            </div>
            <button type="submit">Güncelle</button>
            <a href="admin_firmalar.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>
</body>
</html>