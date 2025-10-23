<?php
// sefer_duzenle.php
require_once 'config.php';
require_once 'auth_firma_admin.php'; // Yetki kontrolü

$page_title = "Sefer Düzenle";
$error_message = '';
$trip_uuid = $_GET['trip_uuid'] ?? null;

if (!$trip_uuid) {
    header("Location: firma_admin_panel.php?message=Geçersiz sefer ID.");
    exit;
}

// Güvenlik: Seferin bu firmaya ait olup olmadığını kontrol et
try {
    $stmt = $pdo->prepare("SELECT * FROM trips WHERE uuid = ? AND firm_uuid = ?");
    $stmt->execute([$trip_uuid, $current_firm_uuid]);
    $trip = $stmt->fetch();
    
    if (!$trip) {
        // Sefer bulunamadı VEYA bu adminin firmasına ait değil
        header("Location: firma_admin_panel.php?message=Yetkisiz erişim veya geçersiz sefer.");
        exit;
    }
} catch (PDOException $e) {
    die("Sefer getirilirken hata oluştu: ".", ".$e->getMessage());
}

// Form gönderildiyse
if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $departure_location = trim($_POST['departure_location']);
    $arrival_location = trim($_POST['arrival_location']);
    $departure_datetime = $_POST['departure_datetime'];
    $price = (float)$_POST['price'];
    $seat_count = (int)$_POST['seat_count'];

    if (empty($departure_location) || empty($arrival_location) || empty($departure_datetime) || $price <= 0 || $seat_count <= 0) {
        $error_message = "Tüm alanlar doğru doldurulmalıdır.";
    } else {
        try {
            // Seferi güncelle (Güvenlik için firm_uuid'yi tekrar kontrol et)
            $stmt = $pdo->prepare("
                UPDATE trips 
                SET departure_location = ?, arrival_location = ?, departure_datetime = ?, price = ?, seat_count = ?
                WHERE uuid = ? AND firm_uuid = ?
            ");
            
            $stmt->execute([
                $departure_location,
                $arrival_location,
                $departure_datetime,
                $price,
                $seat_count,
                $trip_uuid,
                $current_firm_uuid // Sadece kendi firmasınınkini güncelleyebilsin
            ]);
            
            header("Location: firma_admin_panel.php?message=Sefer başarıyla güncellendi.");
            exit;
            
        } catch (PDOException $e) {
            $error_message = "Sefer güncellenirken hata oluştu: " . $e->getMessage();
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

    <div class="container" style="max-width: 700px;">
        <h2><?php echo $page_title; ?></h2>
        
        <form action="sefer_duzenle.php?trip_uuid=<?php echo $trip['uuid']; ?>" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>

            <div>
                <label for="departure_location">Kalkış Yeri:</label>
                <input type="text" id="departure_location" name="departure_location" value="<?php echo htmlspecialchars($trip['departure_location']); ?>" required>
            </div>
            <div>
                <label for="arrival_location">Varış Yeri:</label>
                <input type="text" id="arrival_location" name="arrival_location" value="<?php echo htmlspecialchars($trip['arrival_location']); ?>" required>
            </div>
            <div>
                <label for="departure_datetime">Kalkış Tarihi ve Saati:</label>
                <input type="datetime-local" id="departure_datetime" name="departure_datetime" value="<?php echo date('Y-m-d\TH:i', strtotime($trip['departure_datetime'])); ?>" required>
            </div>
            <div>
                <label for="price">Fiyat (TL):</label>
                <input type="number" step="0.01" min="0" id="price" name="price" value="<?php echo htmlspecialchars($trip['price']); ?>" required>
            </div>
            <div>
                <label for="seat_count">Toplam Koltuk Sayısı:</label>
                <input type="number" min="1" id="seat_count" name="seat_count" value="<?php echo htmlspecialchars($trip['seat_count']); ?>" required>
            </div>
            
            <button type="submit">Güncelle</button>
            <a href="firma_admin_panel.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>

</body>
</html>