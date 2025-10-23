<?php
// firma_admin_panel.php
require_once 'config.php';
require_once 'auth_firma_admin.php'; // Yetki kontrolü

$page_title = "Firma Panelim - Sefer Yönetimi";
$message = $_GET['message'] ?? ''; // Başarı/Hata mesajları için

// Firma Admin'in kendi firmasına ait seferleri listele
try {
    $stmt = $pdo->prepare("SELECT * FROM trips WHERE firm_uuid = ? ORDER BY departure_datetime DESC");
    $stmt->execute([$current_firm_uuid]);
    $trips = $stmt->fetchAll();
} catch (PDOException $e) {
    die("Seferler getirilirken hata oluştu: " . $e->getMessage());
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        /* Panel tabloları için ek stiller */
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { border: 1px solid #ddd; padding: 10px; text-align: left; }
        th { background-color: #f9f9f9; }
        .action-links a { margin-right: 10px; text-decoration: none; }
        .action-links .edit { color: #007bff; }
        .action-links .delete { color: #d9534f; }
        .btn-add {
            background-color: #28a745;
            color: white;
            padding: 10px 15px;
            text-decoration: none;
            border-radius: 4px;
            display: inline-block;
            margin-bottom: 20px;
        }
    </style>
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container">
        <h2><?php echo $page_title; ?></h2>
        
        <?php if ($message): ?>
            <p class="success"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <a href="sefer_ekle.php" class="btn-add">Yeni Sefer Ekle</a>

        <table>
            <thead>
                <tr>
                    <th>Kalkış</th>
                    <th>Varış</th>
                    <th>Tarih/Saat</th>
                    <th>Fiyat (TL)</th>
                    <th>Koltuk Sayısı</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($trips)): ?>
                    <tr>
                        <td colspan="6" style="text-align: center;">Henüz kayıtlı seferiniz bulunmuyor.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($trips as $trip): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($trip['departure_location']); ?></td>
                            <td><?php echo htmlspecialchars($trip['arrival_location']); ?></td>
                            <td><?php echo date('d M Y, H:i', strtotime($trip['departure_datetime'])); ?></td>
                            <td><?php echo htmlspecialchars($trip['price']); ?></td>
                            <td><?php echo htmlspecialchars($trip['seat_count']); ?></td>
                            <td class="action-links">
                                <a href="sefer_duzenle.php?trip_uuid=<?php echo $trip['uuid']; ?>" class="edit">Düzenle</a>
                                <a href="sefer_sil.php?trip_uuid=<?php echo $trip['uuid']; ?>" class="delete" 
                                   onclick="return confirm('Bu seferi silmek istediğinizden emin misiniz? Bu işlem geri alınamaz.');">Sil</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>