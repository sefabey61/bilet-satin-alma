# 1. Temel imaj olarak PHP 8.2 ve Apache sunucusu içeren resmi imajı kullan
FROM php:8.2-apache

# 2. Gerekli SİSTEM kütüphanesini kur (Bu, PHP'nin içindeki
# pdo_sqlite ve sqlite3 eklentilerinin çalışması için gereklidir)
RUN apt-get update && apt-get install -y \
    libsqlite3-dev \
    && rm -rf /var/lib/apt/lists/*

# 3. Apache 'rewrite' modülünü etkinleştir
RUN a2enmod rewrite

# 4. Proje dosyalarının tamamını kopyala
COPY . /var/www/html/

# 5. Dosya izinlerini ayarla
RUN chown -R www-data:www-data /var/www/html && \
    chmod -R 775 /var/www/html