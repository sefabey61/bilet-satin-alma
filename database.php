<?php
// database.php

class Database {
    private static $instance = null;
    private $pdo;
    private $db_file = __DIR__ . '/bilet_platformu.sqlite';

    private function __construct() {
        try {
            // SQLite veritabanı dosyasına bağlan
            $this->pdo = new PDO("sqlite:" . $this->db_file);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            
            // Yabancı anahtar desteğini etkinleştir
            $this->pdo->exec('PRAGMA foreign_keys = ON;');
            
            // Gerekli tabloları oluştur
            $this->createTables();

        } catch (PDOException $e) {
            // Hata durumunda bağlantıyı sonlandır ve mesaj göster
            die("Veritabanı bağlantı hatası: " . $e->getMessage());
        }
    }

    // Singleton pattern: Sadece bir veritabanı bağlantı örneği oluştur
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new Database();
        }
        return self::$instance;
    }

    // PDO bağlantı nesnesini döndür
    public function getConnection() {
        return $this->pdo;
    }

    // Tabloları oluşturan fonksiyon
    private function createTables() {
        $commands = [
            // Kullanıcılar Tablosu (User, Firma Admin, Admin) [cite: 14]
            'CREATE TABLE IF NOT EXISTS users (
                uuid TEXT PRIMARY KEY,
                name TEXT NOT NULL,
                email TEXT NOT NULL UNIQUE,
                password TEXT NOT NULL,
                role TEXT NOT NULL CHECK(role IN ("user", "firma_admin", "admin")), -- Roller [cite: 14]
                credit REAL DEFAULT 0.0, -- Yolcu için sanal kredi [cite: 22]
                firm_uuid TEXT, -- Firma Admin ise ait olduğu firma [cite: 33]
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (firm_uuid) REFERENCES firms(uuid) ON DELETE SET NULL
            )',
            
            // Firmalar Tablosu
            'CREATE TABLE IF NOT EXISTS firms (
                uuid TEXT PRIMARY KEY,
                name TEXT NOT NULL UNIQUE,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )',
            
            // Seferler Tablosu
            'CREATE TABLE IF NOT EXISTS trips (
                uuid TEXT PRIMARY KEY,
                firm_uuid TEXT NOT NULL, -- Seferin ait olduğu firma [cite: 27]
                departure_location TEXT NOT NULL, -- Kalkış [cite: 28]
                arrival_location TEXT NOT NULL, -- Varış [cite: 28]
                departure_datetime DATETIME NOT NULL, -- Tarih ve Saat [cite: 28]
                price REAL NOT NULL, -- Fiyat [cite: 28]
                seat_count INTEGER NOT NULL, -- Koltuk Sayısı [cite: 28]
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (firm_uuid) REFERENCES firms(uuid) ON DELETE CASCADE
            )',
            
            // Biletler Tablosu
            'CREATE TABLE IF NOT EXISTS tickets (
                uuid TEXT PRIMARY KEY,
                trip_uuid TEXT NOT NULL,
                user_uuid TEXT NOT NULL,
                seat_number INTEGER NOT NULL,
                purchase_price REAL NOT NULL,
                status TEXT NOT NULL DEFAULT "active", -- "active" veya "cancelled"
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (trip_uuid) REFERENCES trips(uuid) ON DELETE CASCADE,
                FOREIGN KEY (user_uuid) REFERENCES users(uuid) ON DELETE CASCADE,
                UNIQUE(trip_uuid, seat_number) -- Bir seferde bir koltuk numarası eşsiz olmalı
            )',
            
            // Kuponlar Tablosu
            'CREATE TABLE IF NOT EXISTS coupons (
                uuid TEXT PRIMARY KEY,
                code TEXT NOT NULL UNIQUE, -- Kod [cite: 34]
                discount_rate REAL NOT NULL, -- Oran (Örn: 0.15 = %15) [cite: 34]
                usage_limit INTEGER NOT NULL, -- Kullanım Limiti [cite: 34]
                usage_count INTEGER DEFAULT 0, -- Mevcut kullanım sayısı
                expires_at DATETIME NOT NULL, -- Son Kullanma Tarihi [cite: 34]
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP
            )'
        ];

        try {
            // Tüm CREATE TABLE komutlarını çalıştır
            foreach ($commands as $command) {
                $this->pdo->exec($command);
            }
        } catch (PDOException $e) {
            die("Tablo oluşturma hatası: " . $e->getMessage());
        }
    }
}

// Global bir PDO nesnesi oluştur
$pdo = Database::getInstance()->getConnection();

// Bu dosya başka bir yerde 'require' edildiğinde $pdo değişkeni erişilebilir olacak.
?>