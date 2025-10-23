# Bilet Market (Bilet Satın Alma Platformu)

[cite_start]Bu proje, PHP [cite: 9] [cite_start]ve SQLite [cite: 11] [cite_start]veritabanı kullanılarak geliştirilmiş, çok kullanıcılı (Admin, Firma Admin, Yolcu) [cite: 14] bir otobüs bileti satış platformudur. [cite_start]Proje, Docker ile paketlenmiştir[cite: 52].

## Proje Amacı

[cite_start]Bu projenin amacı, dinamik, veritabanı destekli ve çok kullanıcılı bir otobüs bileti satış platformu geliştirmektir[cite: 6].

## Teknolojiler
* [cite_start]**Programlama Dili:** PHP [cite: 9]
* [cite_start]**Veritabanı:** SQLite [cite: 11]
* [cite_start]**Arayüz:** HTML & CSS [cite: 10] (Mor/Siyah Tema)
* **PDF Kütüphanesi:** FPDF
* [cite_start]**Paketleme:** Docker [cite: 52]

## Kullanıcı Rolleri ve Yetkiler

[cite_start]Sistemde 4 farklı kullanıcı rolü bulunmaktadır[cite: 14, 15, 20, 26, 30]:

1.  **Ziyaretçi (Giriş Yapmamış):**
    * [cite_start]Ana sayfada seferleri listeleyebilir[cite: 16].
    * [cite_start]Sefer detaylarını görebilir ancak bilet alamaz[cite: 17, 18].

2.  **User (Yolcu):**
    * [cite_start]Sisteme kayıt olabilir ve giriş yapabilir[cite: 20].
    * [cite_start]Seferleri listeleyebilir, koltuk seçebilir ve sanal kredisiyle bilet satın alabilir[cite: 21, 22].
    * [cite_start]İndirim kuponu kullanabilir[cite: 36].
    * [cite_start]Satın aldığı biletleri listeleyebilir, PDF olarak indirebilir[cite: 23].
    * [cite_start]Kalkış saatine 1 saat kalana kadar biletini iptal edebilir ve ücret iadesi alabilir[cite: 24, 25].

3.  **Firma Admin (Firma Yetkilisi):**
    * [cite_start]Sadece kendi firmasına ait seferleri yönetebilir (CRUD)[cite: 27, 29].
    * [cite_start]Yeni sefer oluşturabilir, mevcutları düzenleyebilir veya silebilir[cite: 28].

4.  **Admin (Sistem Yöneticisi):**
    * [cite_start]Yeni otobüs firmaları oluşturabilir, düzenleyebilir veya silebilir[cite: 32].
    * [cite_start]Yeni "Firma Admin" kullanıcıları oluşturabilir ve bu kullanıcıları firmalara atayabilir[cite: 33].
    * [cite_start]İndirim kuponları (Kod, Oran, Limit, Son Kullanma Tarihi) oluşturabilir ve yönetebilir[cite: 34].

---

## Proje Nasıl Çalıştırılır? (Önerilen: Docker)

Bu yöntem, herhangi bir ek kurulum (XAMPP, PHP vb.) gerektirmez.

**Gereksinimler:**
* [Docker Desktop](https://www.docker.com/products/docker-desktop/)'ın yüklü ve çalışır durumda olması.

**Adımlar:**

1.  Bu depoyu klonlayın veya zip olarak indirin.
2.  Terminalinizi projenin ana dizininde açın (`Dockerfile`'ın olduğu yer).
3.  Projeyi "build" edin (Gerekli PHP eklentilerini ve sunucuyu kurar):
    ```bash
    docker-compose build
    ```
4.  Projeyi çalıştırın:
    ```bash
    docker-compose up
    ```
5.  Tarayıcınızdan `http://localhost:8080/` adresine gidin. Proje hazır!

---

## Test Verilerini Yükleme (Seeding)

Proje ilk çalıştığında veritabanı boş olacaktır. Projeyi test edebilmek için aşağıdaki adresi tarayıcınızda çalıştırarak test verilerini (kullanıcılar, firmalar, seferler, kuponlar) yükleyin:

`http://localhost:8080/seed_data.php`

### Test Kullanıcı Bilgileri (Credentials)

Veritabanını doldurduktan sonra aşağıdaki hesaplarla giriş yapabilirsiniz:

**Tüm hesaplar için ortak şifre:** `123456`

* **Admin (Sistem Yöneticisi):**
    * **E-posta:** `admin@biletsat.com`
    * **Şifre:** `123456`

* **Firma Admin (Metro Yetkilisi):**
    * **E-posta:** `metro_admin@biletsat.com`
    * **Şifre:** `123456`

* **User (Yolcu - 2500 TL Kredili):**
    * **E-posta:** `yolcu@biletsat.com`
    * **Şifre:** `123456`

---

## Alternatif Çalıştırma Yöntemi (XAMPP)

**Gereksinimler:**
* [XAMPP](https://www.apachefriends.org/tr/index.html) (Apache + PHP)
* [FPDF Kütüphanesi](http://www.fpdf.org/en/download.php)

**Adımlar:**

1.  Bu depodaki dosyaları `C:\xampp\htdocs\bilet-satin-alma` klasörüne kopyalayın.
2.  FPDF kütüphanesini indirin ve içindekileri `bilet-satin-alma\fpdf` klasörüne atın.
3.  XAMPP Kontrol Paneli'nden Apache'nin `Config -> PHP (php.ini)` dosyasını açın.
4.  `extension=sqlite3` ve `extension=pdo_sqlite` satırlarını bulun ve başlarındaki noktalı virgülü (`;`) kaldırın.
5.  XAMPP üzerinden Apache sunucusunu başlatın.
6.  Test verilerini yüklemek için tarayıcıda `http://localhost/bilet-satin-alma/seed_data.php` adresini çalıştırın.
7.  Ana sayfaya `http://localhost/bilet-satin-alma/` adresinden erişin.
