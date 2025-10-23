<?php
// buy_ticket.php
require_once 'config.php';
require_once 'auth_user.php'; // Yetki kontrolü (Sadece 'user' erişebilir)

$trip_uuid = $_GET['trip_uuid'] ?? null;
$error_message = '';
$success_message = '';
$final_price = 0.0;
$coupon_code = '';

if (!$trip_uuid) {
    header("Location: index.php?message=Geçersiz sefer.");
    exit;
}

// 1. Sefer ve Firma Bilgilerini Getir
try {
    $stmt = $pdo->prepare("
        SELECT t.*, f.name AS firm_name 
        FROM trips t 
        JOIN firms f ON t.firm_uuid = f.uuid 
        WHERE t.uuid = ?
    ");
    $stmt->execute([$trip_uuid]);
    $trip = $stmt->fetch();

    if (!$trip) {
        header("Location: index.php?message=Sefer bulunamadı.");
        exit;
    }
    
    // Fiyatı belirle
    $final_price = $trip['price'];

} catch (PDOException $e) {
    die("Sefer bilgileri getirilirken hata oluştu: " . $e->getMessage());
}

// 2. Bu Sefere Ait Dolu Koltukları Getir
try {
    // Sadece 'active' durumdaki biletleri (yani iptal edilmemiş)
    $stmt = $pdo->prepare("SELECT seat_number FROM tickets WHERE trip_uuid = ? AND status = 'active'");
    $stmt->execute([$trip_uuid]);
    // fetchAll(PDO::FETCH_COLUMN) -> [2, 5, 8] gibi bir dizi döndürür
    $sold_seats = $stmt->fetchAll(PDO::FETCH_COLUMN, 0); 
} catch (PDOException $e) {
    $error_message = "Koltuk bilgileri getirilirken hata oluştu: " . $e->getMessage();
}

// 3. SATIN ALMA İŞLEMİ (Form gönderildiyse)
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $selected_seat = (int)$_POST['selected_seat'];
    $coupon_code = strtoupper(trim($_POST['coupon_code']));

    try {
        // A. Kullanıcının mevcut kredisini al
        $stmt_user = $pdo->prepare("SELECT credit FROM users WHERE uuid = ?");
        $stmt_user->execute([$current_user_uuid]);
        $user_credit = $stmt_user->fetchColumn();

        // B. Koltuk seçimi geçerli mi?
        if ($selected_seat <= 0 || $selected_seat > $trip['seat_count']) {
            throw new Exception("Geçersiz koltuk numarası seçtiniz.");
        }
        if (in_array($selected_seat, $sold_seats)) {
            throw new Exception("Bu koltuk başkası tarafından alınmış. Lütfen başka bir koltuk seçin.");
        }

        // C. Kupon Kodu Kontrolü 
        $discount_rate = 0.0;
        $coupon_uuid = null;
        if (!empty($coupon_code)) {
            $stmt_coupon = $pdo->prepare("
                SELECT * FROM coupons 
                WHERE code = ? 
                  AND usage_count < usage_limit 
                  AND expires_at > DATETIME('now', '+3 hours')
            ");
            $stmt_coupon->execute([$coupon_code]);
            $coupon = $stmt_coupon->fetch();

            if ($coupon) {
                $discount_rate = (float)$coupon['discount_rate'];
                $coupon_uuid = $coupon['uuid'];
                $final_price = $trip['price'] * (1 - $discount_rate);
            } else {
                $error_message = "Geçersiz veya süresi dolmuş kupon kodu.";
                // Kupon geçersizse, fiyatı tekrar normal fiyata çek
                $final_price = $trip['price'];
            }
        } else {
             $final_price = $trip['price'];
        }

        // D. Bakiye Kontrolü 
        if ($user_credit < $final_price) {
            throw new Exception("Yetersiz bakiye. Mevcut krediniz: " . $user_credit . " TL");
        }

        // E. SATIN ALMA (DATABASE TRANSACTION)
        // Tüm işlemlerin başarılı olması gerekir, biri bile hata verirse geri alınır.
        
        $pdo->beginTransaction();

        // 1. Kullanıcının kredisini düşür
        $stmt_update_credit = $pdo->prepare("UPDATE users SET credit = credit - ? WHERE uuid = ?");
        $stmt_update_credit->execute([$final_price, $current_user_uuid]);

        // 2. Bileti oluştur
        $stmt_insert_ticket = $pdo->prepare("
            INSERT INTO tickets (uuid, trip_uuid, user_uuid, seat_number, purchase_price, status)
            VALUES (?, ?, ?, ?, ?, 'active')
        ");
        $stmt_insert_ticket->execute([
            generateUUID(),
            $trip_uuid,
            $current_user_uuid,
            $selected_seat,
            $final_price
        ]);

        // 3. Kupon kullanıldıysa, kullanım sayısını artır
        if ($coupon_uuid) {
            $stmt_update_coupon = $pdo->prepare("UPDATE coupons SET usage_count = usage_count + 1 WHERE uuid = ?");
            $stmt_update_coupon->execute([$coupon_uuid]);
        }

        // Tüm işlemler başarılı, işlemi onayla
        $pdo->commit();
        
        // Başarı sayfasına yönlendir
        header("Location: my_tickets.php?message=Bilet başarıyla satın alındı (Koltuk: $selected_seat)");
        exit;

    } catch (Exception $e) {
        // Bir hata oluştu, tüm işlemleri geri al
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $error_message = "İşlem başarısız: " . $e->getMessage();
        
        // Hata sonrası dolu koltuk listesini tekrar tazeleyelim,
        // (Biz hata alırken başkası o koltuğu almış olabilir)
        $stmt = $pdo->prepare("SELECT seat_number FROM tickets WHERE trip_uuid = ? AND status = 'active'");
        $stmt->execute([$trip_uuid]);
        $sold_seats = $stmt->fetchAll(PDO::FETCH_COLUMN, 0);
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Bilet Satın Alma</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .trip-summary {
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        .trip-summary h3 { margin-top: 0; }
        
        /* Koltuk Seçim Alanı */
        .seat-selection {
            border: 1px solid #ddd;
            padding: 20px;
            border-radius: 8px;
        }
        .seat-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(50px, 1fr));
            gap: 10px;
            max-width: 500px;
        }
        .seat {
            border: 1px solid #007bff;
            background-color: #fff;
            color: #007bff;
            padding: 10px;
            text-align: center;
            border-radius: 4px;
            cursor: pointer;
            font-weight: bold;
        }
        .seat.sold {
            background-color: #6c757d;
            border-color: #6c757d;
            color: white;
            cursor: not-allowed;
            text-decoration: line-through;
        }
        .seat.selected {
            background-color: #28a745;
            border-color: #28a745;
            color: white;
        }
        
        /* Gizli radio buton */
        input[name="selected_seat"] {
            display: none;
        }
        
        .purchase-form {
            margin-top: 20px;
        }
    </style>
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container" style="max-width: 800px;">
        <h2>Bilet Satın Alma</h2>

        <div class="trip-summary">
            <h3>Sefer Detayları</h3>
            <p>
                <strong>Firma:</strong> <?php echo htmlspecialchars($trip['firm_name']); ?><br>
                <strong>Güzergah:</strong> <?php echo htmlspecialchars($trip['departure_location']); ?> &rarr; <?php echo htmlspecialchars($trip['arrival_location']); ?><br>
                <strong>Tarih:</strong> <?php echo date('d M Y, H:i', strtotime($trip['departure_datetime'])); ?><br>
                <strong>Fiyat:</strong> <strong style="font-size: 1.2em;"><?php echo htmlspecialchars($trip['price']); ?> TL</strong>
            </p>
        </div>
        
        <?php if ($error_message): ?>
            <p class="error"><?php echo $error_message; ?></p>
        <?php endif; ?>
        <?php if ($success_message): ?>
            <p class="success"><?php echo $success_message; ?></p>
        <?php endif; ?>

        <form class="purchase-form" action="buy_ticket.php?trip_uuid=<?php echo $trip_uuid; ?>" method="POST">
            
            <div class="seat-selection">
                <h4>Koltuk Seçimi (Lütfen bir koltuk seçiniz)</h4>
                <div class="seat-grid">
                    <?php for ($i = 1; $i <= $trip['seat_count']; $i++): ?>
                        <?php
                            [cite_start]// Koltuk dolu mu? [cite: 45]
                            $is_sold = in_array($i, $sold_seats);
                        ?>
                        <label class="seat <?php if ($is_sold) echo 'sold'; ?>" id="seat-label-<?php echo $i; ?>">
                            <input type="radio" name="selected_seat" value="<?php echo $i; ?>" 
                                   <?php if ($is_sold) echo 'disabled'; ?> 
                                   onchange="updateSeatSelection(<?php echo $trip['seat_count']; ?>)" 
                                   required>
                            <?php echo $i; ?>
                        </label>
                    <?php endfor; ?>
                </div>
            </div>
            
            <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-top: 20px;">
                <div>
                    <label for="coupon_code">İndirim Kuponu:</label>
                    <input type="text" id="coupon_code" name="coupon_code" placeholder="Kupon Kodu (Varsa)" value="<?php echo htmlspecialchars($coupon_code); ?>">
                    <small>Kupon girerseniz, satın al butonuna basmadan önce "Kupon Uygula" butonuna basınız (Not: Bu demo için kuponu doğrudan satın al'a basınca uygular).</small>
                </div>
                
                <button type="submit" id="buy-button" disabled>Satın Al (Seçilen Koltuk: -)</button>
            </div>

        </form>
    </div>

    <script>
    function updateSeatSelection(totalSeats) {
        // Önce tüm koltukların 'selected' stilini kaldır
        for (let i = 1; i <= totalSeats; i++) {
            document.getElementById('seat-label-' + i).classList.remove('selected');
        }

        // Seçili olanı bul ve 'selected' stilini ekle
        const selectedRadio = document.querySelector('input[name="selected_seat"]:checked');
        const buyButton = document.getElementById('buy-button');
        
        if (selectedRadio) {
            selectedRadio.parentElement.classList.add('selected');
            buyButton.textContent = 'Satın Al (Seçilen Koltuk: ' + selectedRadio.value + ')';
            buyButton.disabled = false;
        } else {
            buyButton.textContent = 'Satın Al (Seçilen Koltuk: -)';
            buyButton.disabled = true;
        }
    }
    </script>

</body>
</html>