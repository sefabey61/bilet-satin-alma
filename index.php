<?php
// index.php
require_once 'config.php';

// Arama formunu doldurmak için DISTINCT kalkış ve varış noktalarını çek
try {
    $departure_locations = $pdo->query("SELECT DISTINCT departure_location FROM trips ORDER BY departure_location")->fetchAll(PDO::FETCH_COLUMN);
    $arrival_locations = $pdo->query("SELECT DISTINCT arrival_location FROM trips ORDER BY arrival_location")->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    die("Lokasyonlar getirilirken hata oluştu: " . $e->getMessage());
}

// Arama sonuçları için
$trips = [];
$search_error = '';

if (isset($_GET['from']) && isset($_GET['to'])) {
    $from = $_GET['from'];
    $to = $_GET['to'];

    if (empty($from) || empty($to)) {
        $search_error = 'Kalkış ve varış noktası seçmek zorunludur.';
    } else {
        try {
            // Gelecekteki seferleri ara
            $stmt = $pdo->prepare("
                SELECT t.*, f.name AS firm_name 
                FROM trips t
                JOIN firms f ON t.firm_uuid = f.uuid
                WHERE t.departure_location = ? 
                  AND t.arrival_location = ?
                  AND t.departure_datetime > DATETIME('now', '+3 hours') -- (Türkiye saati GMT+3 için)
                ORDER BY t.departure_datetime ASC
            ");
            $stmt->execute([$from, $to]);
            $trips = $stmt->fetchAll();
            
            if (empty($trips)) {
                $search_error = "Bu güzergahta uygun sefer bulunamadı.";
            }

        } catch (PDOException $e) {
            $search_error = "Seferler aranırken hata oluştu: " . $e->getMessage();
        }
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>Ana Sayfa - Bilet Satın Alma Platformu</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container">
        <h2>Nereden Nereye?</h2>
        <p>Otobüs biletinizi kolayca arayın ve satın alın.</p>
        
        <form action="index.php" method="GET">
            <?php if ($search_error): ?>
                <p class="error"><?php echo $search_error; ?></p>
            <?php endif; ?>
            
            <div style="display: flex; justify-content: space-between; gap: 15px;">
                <div style="flex: 1;">
                    <label for="from">Kalkış Yeri:</label>
                    <select id="from" name="from" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach ($departure_locations as $location): ?>
                            <option value="<?php echo htmlspecialchars($location); ?>" <?php echo (isset($_GET['from']) && $_GET['from'] == $location) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($location); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div style="flex: 1;">
                    <label for="to">Varış Yeri:</label>
                    <select id="to" name="to" required>
                        <option value="">Seçiniz...</option>
                        <?php foreach ($arrival_locations as $location): ?>
                            <option value="<?php echo htmlspecialchars($location); ?>" <?php echo (isset($_GET['to']) && $_GET['to'] == $location) ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($location); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <button type="submit">Sefer Ara</button>
        </form>

        <div class="trip-list">
            <?php if (!empty($trips)): ?>
                <h3>Arama Sonuçları</h3>
                <?php foreach ($trips as $trip): ?>
                    <div class="trip-item">
                        <div class="trip-details">
                            <strong><?php echo htmlspecialchars($trip['firm_name']); ?></strong>
                            <span>
                                <?php echo htmlspecialchars($trip['departure_location']); ?> &rarr; <?php echo htmlspecialchars($trip['arrival_location']); ?>
                            </span>
                            <br>
                            <span style="font-size: 0.9em; color: #333;">
                                Kalkış: <strong><?php echo date('d M Y, H:i', strtotime($trip['departure_datetime'])); ?></strong>
                            </span>
                        </div>
                        <div class="trip-price">
                            <?php echo htmlspecialchars($trip['price']); ?> TL
                        </div>
                        <div class="trip-action">
                            <?php if (isLoggedIn()): ?>
                                <?php if (getUserRole() == 'user'): // Sadece 'user' bilet alabilir ?>
                                    <a href="buy_ticket.php?trip_uuid=<?php echo $trip['uuid']; ?>" class="btn">Bilet Al</a>
                                <?php else: // Admin veya Firma Admin ise ?>
                                    <span class="btn disabled">Sadece Yolcular</span>
                                <?php endif; ?>
                            [cite_start]<?php else: // Ziyaretçi ise[cite: 18]?>
                                <a href="login.php" class="btn login" title="Bilet almak için lütfen giriş yapın">Giriş Yap</a>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

</body>
</html>