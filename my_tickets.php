<?php
// my_tickets.php
require_once 'config.php';
require_once 'auth_user.php'; // Yetki kontrolü (Sadece 'user' erişebilir)

$page_title = "Biletlerim";
$message = $_GET['message'] ?? ''; // Başarı/Hata mesajları için

// Kullanıcının tüm biletlerini, sefer ve firma bilgileriyle birlikte çek
try {
    $stmt = $pdo->prepare("
        SELECT 
            t.uuid AS ticket_uuid, t.seat_number, t.purchase_price, t.status, t.created_at AS purchase_date,
            tr.departure_location, tr.arrival_location, tr.departure_datetime,
            f.name AS firm_name
        FROM tickets t
        JOIN trips tr ON t.trip_uuid = tr.uuid
        JOIN firms f ON tr.firm_uuid = f.uuid
        WHERE t.user_uuid = ?
        ORDER BY tr.departure_datetime DESC
    ");
    $stmt->execute([$current_user_uuid]);
    $tickets = $stmt->fetchAll();
    
} catch (PDOException $e) {
    die("Biletler getirilirken hata oluştu: " . $e->getMessage());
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
        .action-links a { 
            display: inline-block;
            padding: 6px 10px;
            margin-right: 5px; 
            text-decoration: none; 
            border-radius: 4px;
            color: white;
            font-size: 0.9em;
        }
        .action-links .pdf { background-color: #17a2b8; }
        .action-links .cancel { background-color: #d9534f; }
        .action-links .disabled { background-color: #6c757d; cursor: not-allowed; }
        .status-cancelled { color: #d9534f; text-decoration: line-through; }
        .status-active { color: #28a745; }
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

        <table>
            <thead>
                <tr>
                    <th>Güzergah</th>
                    <th>Firma</th>
                    <th>Tarih/Saat</th>
                    <th>Koltuk</th>
                    <th>Fiyat</th>
                    <th>Durum</th>
                    <th>İşlemler</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($tickets)): ?>
                    <tr>
                        <td colspan="7" style="text-align: center;">Henüz satın alınmış biletiniz bulunmuyor.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($tickets as $ticket): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($ticket['departure_location']); ?> &rarr; <?php echo htmlspecialchars($ticket['arrival_location']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['firm_name']); ?></td>
                            <td><?php echo date('d M Y, H:i', strtotime($ticket['departure_datetime'])); ?></td>
                            <td><?php echo htmlspecialchars($ticket['seat_number']); ?></td>
                            <td><?php echo htmlspecialchars($ticket['purchase_price']); ?> TL</td>
                            <td>
                                <?php if ($ticket['status'] == 'active'): ?>
                                    <strong class.="status-active">Aktif</strong>
                                <?php else: ?>
                                    <span class="status-cancelled">İptal Edildi</span>
                                <?php endif; ?>
                            </td>
                            <td class="action-links">
                                <a href="download_pdf.php?ticket_uuid=<?php echo $ticket['ticket_uuid']; ?>" class="pdf" target="_blank">PDF İndir</a>
                                
                                <?php
                                // İptal Etme Butonu Koşulları:
                                // 1. Bilet 'active' olmalı
                                [cite_start]// 2. Kalkış saatine 1 saatten fazla süre olmalı [cite: 24]
                                $can_cancel = false;
                                if ($ticket['status'] == 'active') {
                                    $departure_time = strtotime($ticket['departure_datetime']);
                                    $current_time = time();
                                    $one_hour_before = $departure_time - (3600); // 1 saat = 3600 saniye
                                    
                                    if ($current_time < $one_hour_before) {
                                        $can_cancel = true;
                                    }
                                }
                                ?>
                                
                                <?php if ($can_cancel): ?>
                                    <a href="cancel_ticket.php?ticket_uuid=<?php echo $ticket['ticket_uuid']; ?>" class="cancel"
                                       onclick="return confirm('Bileti iptal etmek istediğinizden emin misiniz? Ücret hesabınıza iade edilecektir.');">
                                       İptal Et
                                    </a>
                                <?php elseif($ticket['status'] == 'active'): ?>
                                    [cite_start]<span class="disabled" title="Kalkışa 1 saatten az kaldığı için iptal edilemez. [cite: 24]">İptal Edilemez</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

</body>
</html>