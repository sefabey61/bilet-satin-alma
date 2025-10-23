<?php
// nav.php
// Bu dosya, 'config.php'nin zaten dahil edildiği sayfalarda kullanılmalıdır.
?>
<nav>
    <div class="logo">Bilet Market</div>
    <ul class="menu">
        <li><a href="index.php">Ana Sayfa</a></li>
        
        <?php if (isLoggedIn()): ?>
            <?php // Sadece 'user' rolündekiler görür ?>
            <?php if (getUserRole() == 'user'): ?>
                <li><a href="my_tickets.php">Biletlerim</a></li>
                <li><a href="account.php">Hesabım</a></li>
            <?php endif; ?>

            <?php // Sadece 'firma_admin' rolündekiler görür ?>
            <?php if (getUserRole() == 'firma_admin'): ?>
                <li><a href="firma_admin_panel.php">Firma Panelim</a></li>
            <?php endif; ?>

            <?php // Sadece 'admin' rolündekiler görür ?>
            <?php if (getUserRole() == 'admin'): ?>
                <li><a href="admin_panel.php">Admin Panel</a></li>
            <?php endif; ?>

            <li class="user-info">
                Hoşgeldin, <strong><?php echo htmlspecialchars($_SESSION['user_name']); ?></strong>
            </li>
            <li><a href="logout.php">Çıkış Yap</a></li>

        <?php else: // Giriş yapılmamışsa (Ziyaretçi) ?>
            <li><a href="login.php">Giriş Yap</a></li>
            <li><a href="register.php">Kayıt Ol</a></li>
        <?php endif; ?>
    </ul>
</nav>