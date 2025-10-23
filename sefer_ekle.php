<?php
// sefer_ekle.php
require_once 'config.php';
require_once 'auth_firma_admin.php'; // Yetki kontrolü

$page_title = "Yeni Sefer Ekle";
$error_message = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $departure_location = trim($_POST['departure_location']);
    $arrival_location = trim($_POST['arrival_location']);
    $departure_datetime = $_POST['departure_datetime'];
    $price = (float)$_POST['price'];
    $seat_count = (int)$_POST['seat_count'];

    // Basit doğrulama
    if (empty($departure_location) || empty($arrival_location) || empty($departure_datetime) || $price <= 0 || $seat_count <= 0) {
        $error_message = "Tüm alanlar doğru doldurulmalıdır.";
    } else {
        try {
            // Yeni seferi veritabanına ekle
            $stmt = $pdo->prepare("
                INSERT INTO trips (uuid, firm_uuid, departure_location, arrival_location, departure_datetime, price, seat_count)
                VALUES (?, ?, ?, ?, ?, ?, ?)
            ");
            
            $stmt->execute([
                generateUUID(),          // uuid
                $current_firm_uuid,      // firm_uuid (session'dan)
                $departure_location,
                $arrival_location,
                $departure_datetime,
                $price,
                $seat_count
            ]);
            
            // Başarı mesajıyla panele yönlendir
            header("Location: firma_admin_panel.php?message=Sefer başarıyla eklendi.");
            exit;
            
        } catch (PDOException $e) {
            $error_message = "Sefer eklenirken hata oluştu: " . $e->getMessage();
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
        
        <form action="sefer_ekle.php" method="POST">
            <?php if ($error_message): ?>
                <p class="error"><?php echo $error_message; ?></p>
            <?php endif; ?>

            <div>
                <label for="departure_location">Kalkış Yeri:</label>
                <input type="text" id="departure_location" name="departure_location" required>
            </div>
            <div>
                <label for="arrival_location">Varış Yeri:</label>
                <input type="text" id="arrival_location" name="arrival_location" required>
            </div>
            <div>
                <label for="departure_datetime">Kalkış Tarihi ve Saati:</label>
                <input type="datetime-local" id="departure_datetime" name="departure_datetime" required>
            </div>
            <div>
                <label for="price">Fiyat (TL):</label>
                <input type="number" step="0.01" min="0" id="price" name="price" required>
            </div>
            <div>
                <label for="seat_count">Toplam Koltuk Sayısı:</label>
                <input type="number" min="1" id="seat_count" name="seat_count" required>
            </div>
            
            <button type="submit">Seferi Ekle</button>
            <a href="firma_admin_panel.php" style="margin-left: 10px;">İptal</a>
        </form>
    </div>

</body>
</html>