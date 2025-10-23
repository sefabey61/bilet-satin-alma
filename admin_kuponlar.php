<?php
// admin_kuponlar.php
require_once 'config.php';
require_once 'auth_admin.php'; // Yetki kontrolü

$page_title = "Admin Panel - Kupon Yönetimi";
$message = $_GET['message'] ?? '';

// Tüm kuponları listele
try {
    $stmt = $pdo->query("SELECT * FROM coupons ORDER BY created_at DESC");
    $coupons = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Kuponlar getirilirken hata oluştu: " . $e->getMessage());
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
        .expired { color: #999; text-decoration: line-through; }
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

        <a href="admin_kupon_ekle.php" class="btn-add">Yeni Kupon Ekle</a>

        <table>
            <thead>
                <tr>
                    <th>Kod</th>
                    <th>İndirim Oranı</th>
                    <th>Kullanım (Sayı/Limit)</th>
                    <th>Son Kullanma Tarihi</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($coupons as $coupon): ?>
                    <?php 
                        $is_expired = strtotime($coupon['expires_at']) < time();
                        $is_limit_reached = $coupon['usage_count'] >= $coupon['usage_limit'];
                        $class = ($is_expired || $is_limit_reached) ? 'expired' : '';
                    ?>
                    <tr class="<?php echo $class; ?>">
                        <td><strong><?php echo htmlspecialchars($coupon['code']); ?></strong></td>
                        <td>%<?php echo htmlspecialchars($coupon['discount_rate'] * 100); ?></td>
                        <td><?php echo htmlspecialchars($coupon['usage_count']); ?> / <?php echo htmlspecialchars($coupon['usage_limit']); ?></td>
                        <td>
                            <?php echo date('d M Y, H:i', strtotime($coupon['expires_at'])); ?>
                            <?php if ($is_expired) echo ' (Süresi Doldu)'; ?>
                        </td>
                        <td class="action-links">
                            <a href="admin_kupon_duzenle.php?coupon_uuid=<?php echo $coupon['uuid']; ?>" class="edit">Düzenle</a>
                            <a href="admin_kupon_sil.php?coupon_uuid=<?php echo $coupon['uuid']; ?>" class="delete" 
                               onclick="return confirm('Bu kuponu silmek istediğinizden emin misiniz?');">Sil</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
        <p style="margin-top: 20px;"><a href="admin_panel.php">&larr; Admin Panele Dön</a></p>
    </div>

</body>
</html>