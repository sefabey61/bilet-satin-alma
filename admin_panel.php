<?php
// admin_panel.php
require_once 'config.php';
require_once 'auth_admin.php'; // Yetki kontrolü

$page_title = "Admin Panel - Yönetim Merkezi";
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title><?php echo $page_title; ?></title>
    <link rel="stylesheet" href="style.css">
    <style>
        .panel-menu {
            display: flex;
            gap: 20px;
            margin-top: 20px;
        }
        .panel-menu-item {
            flex: 1;
            padding: 30px;
            background-color: #f9f9f9;
            border: 1px solid #ddd;
            border-radius: 8px;
            text-align: center;
            text-decoration: none;
            color: #333;
            font-size: 1.2em;
            font-weight: 500;
        }
        .panel-menu-item:hover {
            background-color: #e9ecef;
            border-color: #ccc;
        }
    </style>
</head>
<body>

    <?php require 'nav.php'; ?>

    <div class="container">
        <h2><?php echo $page_title; ?></h2>
        <p>Sistemdeki tüm modülleri buradan yönetebilirsiniz.</p>

        <div class="panel-menu">
            <a href="admin_firmalar.php" class="panel-menu-item">
                [cite_start]Firma Yönetimi [cite: 32]
            </a>
            <a href="admin_firma_adminleri.php" class="panel-menu-item">
                [cite_start]Firma Admin Yönetimi [cite: 33]
            </a>
            <a href="admin_kuponlar.php" class="panel-menu-item">
                [cite_start]Kupon Yönetimi [cite: 34]
            </a>
        </div>
    </div>

</body>
</html>