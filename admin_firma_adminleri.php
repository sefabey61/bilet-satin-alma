<?php
// admin_firma_adminleri.php
require_once 'config.php';
require_once 'auth_admin.php'; // Yetki kontrolü

$page_title = "Admin Panel - Firma Admin Yönetimi";
$message = $_GET['message'] ?? '';

// Tüm 'firma_admin' rollerindeki kullanıcıları listele
// Hangi firmaya atandıklarını görmek için 'firms' tablosuyla JOIN yap
try {
    $stmt = $pdo->query("
        SELECT u.uuid, u.name, u.email, u.created_at, f.name AS firm_name
        FROM users u
        LEFT JOIN firms f ON u.firm_uuid = f.uuid
        WHERE u.role = 'firma_admin'
        ORDER BY u.name
    ");
    $admins = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Firma Adminleri getirilirken hata oluştu: " . $e->getMessage());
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

        <a href="admin_firma_admin_ekle.php" class="btn-add">Yeni Firma Admin Ekle</a>

        <table>
            <thead>
                <tr>
                    <th>Ad Soyad</th>
                    <th>E-posta</th>
                    <th>Atandığı Firma</th>
                    <th>Kayıt Tarihi</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($admins as $admin): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($admin['name']); ?></td>
                        <td><?php echo htmlspecialchars($admin['email']); ?></td>
                        <td>
                            <?php echo $admin['firm_name'] ? htmlspecialchars($admin['firm_name']) : '<em style="color: #999;">Atanmamış</em>'; ?>
                        </td>
                        <td><?php echo date('d M Y, H:i', strtotime($admin['created_at'])); ?></td>
                        <td class="action-links">
                            <a href="admin_firma_admin_duzenle.php?user_uuid=<?php echo $admin['uuid']; ?>" class="edit">Düzenle</a>
                            <a href="admin_firma_admin_sil.php?user_uuid=<?php echo $admin['uuid']; ?>" class="delete" 
                               onclick="return confirm('Bu Firma Admin kullanıcısını silmek istediğinizden emin misiniz?');">Sil</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p style="margin-top: 20px;"><a href="admin_panel.php">&larr; Admin Panele Dön</a></p>
    </div>

</body>
</html>