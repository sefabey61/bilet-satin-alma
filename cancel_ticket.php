<?php
// cancel_ticket.php
require_once 'config.php';
require_once 'auth_user.php'; // Yetki kontrolü

$ticket_uuid = $_GET['ticket_uuid'] ?? null;
$error_message = '';
$success_message = '';

if (!$ticket_uuid) {
    header("Location: my_tickets.php?message=Geçersiz bilet ID.");
    exit;
}

try {
    // 1. Bileti ve Sefer Bilgilerini Çek
    // Güvenlik: Biletin bu kullanıcıya ait olup olmadığını (t.user_uuid = ?) kontrol et
    $stmt = $pdo->prepare("
        SELECT t.status, t.purchase_price, tr.departure_datetime
        FROM tickets t
        JOIN trips tr ON t.trip_uuid = tr.uuid
        WHERE t.uuid = ? AND t.user_uuid = ?
    ");
    $stmt->execute([$ticket_uuid, $current_user_uuid]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        header("Location: my_tickets.php?message=Hata: Bilet bulunamadı veya size ait değil.");
        exit;
    }

    // 2. Durum Kontrolü
    if ($ticket['status'] == 'cancelled') {
        header("Location: my_tickets.php?message=Hata: Bu bilet zaten iptal edilmiş.");
        exit;
    }

    // 3. Zaman Kontrolü (1 Saat Kuralı) 
    $departure_time = strtotime($ticket['departure_datetime']);
    $current_time = time();
    $one_hour_before = $departure_time - 3600; // 1 saat

    if ($current_time >= $one_hour_before) {
        // 1 saatten az kalmış
        header("Location: my_tickets.php?message=Hata: Kalkışa 1 saatten az kaldığı için bilet iptal edilemez. ");
        exit;
    }

    // 4. İptal ve İade İşlemi (Transaction)
    $pdo->beginTransaction();

    // 4.1. Biletin durumunu 'cancelled' yap
    $stmt_cancel = $pdo->prepare("UPDATE tickets SET status = 'cancelled' WHERE uuid = ?");
    $stmt_cancel->execute([$ticket_uuid]);

    // 4.2. Bilet ücretini kullanıcıya iade et 
    $stmt_refund = $pdo->prepare("UPDATE users SET credit = credit + ? WHERE uuid = ?");
    $stmt_refund->execute([$ticket['purchase_price'], $current_user_uuid]);

    // İşlemi onayla
    $pdo->commit();

    header("Location: my_tickets.php?message=Bilet başarıyla iptal edildi. Ücret iadesi yapıldı.");
    exit;

} catch (Exception $e) {
    // Hata oluşursa geri al
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    header("Location: my_tickets.php?message=Hata oluştu: " . $e->getMessage());
    exit;
}
?>