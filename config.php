<?php
// config.php

// Oturum yönetimini başlat
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Veritabanı bağlantısını ve tabloları oluştur/dahil et
require_once 'database.php';

// Temel yardımcı fonksiyonlar (UUID oluşturma gibi)
function generateUUID() {
    // Basit bir UUID v4 oluşturucu
    return sprintf(
        '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0x0fff) | 0x4000,
        mt_rand(0, 0x3fff) | 0x8000,
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff),
        mt_rand(0, 0xffff)
    );
}

// Kullanıcı giriş yapmış mı kontrolü
function isLoggedIn() {
    return isset($_SESSION['user_uuid']);
}

// Kullanıcının rolünü alma
function getUserRole() {
    return $_SESSION['user_role'] ?? null;
}
?>