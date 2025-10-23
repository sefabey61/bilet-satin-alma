<?php
// seed_data.php
// Bu dosya, veritabanını test verileriyle doldurur.
// Güvenlik Uyarısı: Bu dosyayı canlı bir sunucuda ASLA bırakmayın.
ini_set('display_errors', 1);
error_reporting(E_ALL);

require_once 'config.php'; // $pdo ve generateUUID() fonksiyonu için

echo "<pre>"; // Çıktının daha okunaklı olması için
echo "Veritabanı Doldurma (Seed) İşlemi Başlatılıyor...\n";

try {
    // Veritabanı işlemleri için transaction başlat
    $pdo->beginTransaction();

    // === 1. FİRMALAR OLUŞTUR ===
    echo "1. Firmalar oluşturuluyor...\n";
    
    $firm1_uuid = generateUUID();
    $firm2_uuid = generateUUID();
    
    // INSERT OR IGNORE: Eğer 'name' (UNIQUE) zaten varsa, hata verme, eklemeyi atla.
    $pdo->prepare("INSERT OR IGNORE INTO firms (uuid, name) VALUES (?, ?)")
        ->execute([$firm1_uuid, "Metro Turizm"]);
        
    $pdo->prepare("INSERT OR IGNORE INTO firms (uuid, name) VALUES (?, ?)")
        ->execute([$firm2_uuid, "Kamil Koç"]);
    
    // UUID'leri tekrar çek (eğer IGNORE edildiyse mevcut olanı almak için)
    $firm1_uuid = $pdo->query("SELECT uuid FROM firms WHERE name = 'Metro Turizm'")->fetchColumn();
    $firm2_uuid = $pdo->query("SELECT uuid FROM firms WHERE name = 'Kamil Koç'")->fetchColumn();

    echo " - Metro Turizm (UUID: $firm1_uuid) eklendi/güncellendi.\n";
    echo " - Kamil Koç (UUID: $firm2_uuid) eklendi/güncellendi.\n";


    // === 2. KULLANICILAR OLUŞTUR (Her Rol İçin) ===
    echo "\n2. Kullanıcılar oluşturuluyor... (Şifre: 123456)\n";
    
    $hashed_password = password_hash('123456', PASSWORD_DEFAULT);
    
    // A. Admin (Sistem Yöneticisi)
    $pdo->prepare("INSERT OR IGNORE INTO users (uuid, name, email, password, role) 
                   VALUES (?, ?, ?, ?, 'admin')")
        ->execute([generateUUID(), "Süper Admin", "admin@biletsat.com", $hashed_password]);
    echo " - Süper Admin (admin@biletsat.com) eklendi.\n";

    // B. Firma Admin (Firma Yetkilisi)
    $pdo->prepare("INSERT OR IGNORE INTO users (uuid, name, email, password, role, firm_uuid) 
                   VALUES (?, ?, ?, ?, 'firma_admin', ?)")
        ->execute([generateUUID(), "Metro Yetkilisi", "metro_admin@biletsat.com", $hashed_password, $firm1_uuid]);
    echo " - Firma Admin (metro_admin@biletsat.com) 'Metro Turizm'e atandı.\n";

    // C. User (Yolcu)
    $pdo->prepare("INSERT OR IGNORE INTO users (uuid, name, email, password, role, credit) 
                   VALUES (?, ?, ?, ?, 'user', ?)")
        ->execute([generateUUID(), "Test Yolcusu", "yolcu@biletsat.com", $hashed_password, 2500.00]);
    echo " - Yolcu (yolcu@biletsat.com) 2500 TL bakiye ile eklendi.\n";


    // === 3. SEFERLER OLUŞTUR (Güzergahlar) ===
    echo "\n3. Seferler oluşturuluyor...\n";
    
    // Metro Turizm Seferleri
    $pdo->prepare("INSERT OR IGNORE INTO trips (uuid, firm_uuid, departure_location, arrival_location, departure_datetime, price, seat_count) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            generateUUID(), 
            $firm1_uuid, 
            "İstanbul", 
            "Ankara", 
            date('Y-m-d H:i:s', strtotime('+2 day 10:00')), 
            450.00, 
            40
        ]);
    
    $pdo->prepare("INSERT OR IGNORE INTO trips (uuid, firm_uuid, departure_location, arrival_location, departure_datetime, price, seat_count) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            generateUUID(), 
            $firm1_uuid, 
            "Ankara", 
            "İzmir", 
            date('Y-m-d H:i:s', strtotime('+3 day 14:30')), 
            520.00, 
            40
        ]);
    echo " - Metro Turizm için 2 sefer eklendi (İstanbul->Ankara, Ankara->İzmir).\n";

    // Kamil Koç Seferleri
    $pdo->prepare("INSERT OR IGNORE INTO trips (uuid, firm_uuid, departure_location, arrival_location, departure_datetime, price, seat_count) 
                   VALUES (?, ?, ?, ?, ?, ?, ?)")
        ->execute([
            generateUUID(), 
            $firm2_uuid, 
            "Bursa", 
            "İstanbul", 
            date('Y-m-d H:i:s', strtotime('+2 day 09:00')), 
            280.00, 
            35
        ]);
    echo " - Kamil Koç için 1 sefer eklendi (Bursa->İstanbul).\n";


    // === 4. İNDİRİM KUPONLARI OLUŞTUR ===
    echo "\n4. İndirim kuponları oluşturuluyor...\n";

    // Geçerli bir kupon
    $pdo->prepare("INSERT OR IGNORE INTO coupons (uuid, code, discount_rate, usage_limit, expires_at) 
                   VALUES (?, ?, ?, ?, ?)")
        ->execute([
            generateUUID(),
            "HOSGELDIN15",  // Kod
            0.15,           // %15 İndirim
            100,            // 100 Kullanım Limiti
            date('Y-m-d H:i:s', strtotime('+1 month')) // 1 ay geçerli
        ]);
    echo " - 'HOSGELDIN15' kodu (%15 indirim) eklendi.\n";
    
    // Süresi dolmuş bir kupon
    $pdo->prepare("INSERT OR IGNORE INTO coupons (uuid, code, discount_rate, usage_limit, expires_at) 
                   VALUES (?, ?, ?, ?, ?)")
        ->execute([
            generateUUID(),
            "GECMISKUPON",  // Kod
            0.50,           // %50 İndirim
            10,             // 10 Kullanım Limiti
            date('Y-m-d H:i:s', strtotime('-1 day')) // Dün süresi doldu
        ]);
    echo " - 'GECMISKUPON' kodu (süresi dolmuş) eklendi.\n";


    // Tüm işlemler başarılı
    $pdo->commit();
    echo "\n============================================\n";
    echo "VERİTABANI BAŞARIYLA DOLDURULDU!\n";
    echo "============================================\n";

} catch (PDOException $e) {
    // Hata olursa tüm işlemleri geri al
    $pdo->rollBack();
    echo "\n!!! HATA OLUŞTU !!!\n";
    echo "İşlem geri alındı: " . $e->getMessage();
}

echo "</pre>";
?>