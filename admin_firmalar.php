<?php
// admin_firmalar.php
require_once 'config.php';
require_once 'auth_admin.php'; // Yetki kontrolü

$page_title = "Admin Panel - Firma Yönetimi";
$message = $_GET['message'] ?? '';

// Tüm firmaları listele
try {
    $stmt = $pdo->query("SELECT * FROM firms ORDER BY name");
    $firms = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Firmalar getirilirken hata oluştu: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f9f9f9; }
        .action-links a { margin-right: 10px; text-decoration: none; }
        .action-links .edit { color: #007bff; }
        .action-links .delete { color: #d9534f; }
        .btn-add {
            background-color: #28a745; color: white; padding: 10px 15px;
            text-decoration: none; border-radius: 4px; display: inline-block; margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container">
        <h2><?php echo $page_title; ?></h2>
        
        <?php if ($message): ?>
            <p class="<?php echo strpos($message, 'Hata') !== false ? 'error' : 'success'; ?>">
                <?php echo htmlspecialchars($message); ?>
            </p>
        <?php endif; ?>

        [cite_start]<a href="admin_firma_ekle.php" class="btn-add">Yeni Firma Ekle</a> [cite: 32]

        <table>
            <thead>
                <tr>
                    <th>Firma Adı</th>
                    <th>Kayıt Tarihi</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($firms as $firm): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($firm['name']); ?></td>
                        <td><?php echo date('d M Y, H:i', strtotime($firm['created_at'])); ?></td>
                        <td class="action-links">
                            [cite_start]<a href="admin_firma_duzenle.php?firm_uuid=<?php echo $firm['uuid']; ?>" class="edit">Düzenle</a> [cite: 32]
                            <a href="admin_firma_sil.php?firm_uuid=<?php echo $firm['uuid']; ?>" class="delete" 
                               [cite_start]onclick="return confirm('Bu firmayı silmek istediğinizden emin misiniz? (Bu firmaya ait tüm seferler de silinecektir.)');">Sil</a> [cite: 32]
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p style="margin-top: 20px;"><a href="admin_panel.php">&larr; Admin Panele Dön</a></p>
    </div>

</body>
</html>