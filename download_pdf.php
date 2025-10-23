<?php
// download_pdf.php
require_once 'config.php';
require_once 'auth_user.php'; // Kullanıcı girişi kontrolü
require('fpdf/fpdf.php'); // FPDF Kütüphanesi

$ticket_uuid = $_GET['ticket_uuid'] ?? null;

if (!$ticket_uuid) {
    die("Geçersiz bilet ID.");
}

// 1. Bileti, Seferi, Firma ve Kullanıcı Bilgilerini Çek
// Güvenlik: Biletin bu kullanıcıya ait olduğunu kontrol et (t.user_uuid = ?)
try {
    $stmt = $pdo->prepare("
        SELECT 
            t.seat_number, t.purchase_price, t.status,
            tr.departure_location, tr.arrival_location, tr.departure_datetime,
            f.name AS firm_name,
            u.name AS user_name, u.email AS user_email
        FROM tickets t
        JOIN trips tr ON t.trip_uuid = tr.uuid
        JOIN firms f ON tr.firm_uuid = f.uuid
        JOIN users u ON t.user_uuid = u.uuid
        WHERE t.uuid = ? AND t.user_uuid = ?
    ");
    $stmt->execute([$ticket_uuid, $current_user_uuid]);
    $ticket = $stmt->fetch();

    if (!$ticket) {
        die("Hata: Bilet bulunamadı veya size ait değil.");
    }

} catch (PDOException $e) {
    die("Veritabanı hatası: "s . $e->getMessage());
}

// 2. PDF Oluşturma (FPDF)

class PDF extends FPDF
{
    // UTF-8 karakterleri için (Türkçe)
    function Cell($w, $h=0, $txt='', $border=0, $ln=0, $align='', $fill=false, $link='')
    {
        $txt = iconv('UTF-8', 'ISO-8859-9', $txt);
        parent::Cell($w, $h, $txt, $border, $ln, $align, $fill, $link);
    }
}

$pdf = new PDF();
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 16);

// Başlık
$pdf->Cell(190, 10, 'YOLCU BILETI', 1, 1, 'C');
$pdf->Ln(10); // 10mm boşluk

// Yolcu Bilgileri
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 8, 'Yolcu Ad Soyad:');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(140, 8, $ticket['user_name']);
$pdf->Ln(); // Yeni satır

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 8, 'Yolcu E-posta:');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(140, 8, $ticket['user_email']);
$pdf->Ln(15);

// Sefer Bilgileri
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(190, 10, 'Sefer Bilgileri', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 8, 'Firma:');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(140, 8, $ticket['firm_name']);
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 8, 'Kalkis:');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(140, 8, $ticket['departure_location']);
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 8, 'Varis:');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(140, 8, $ticket['arrival_location']);
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(50, 8, 'Tarih / Saat:');
$pdf->SetFont('Arial', '', 12);
$pdf->Cell(140, 8, date('d M Y, H:i', strtotime($ticket['departure_datetime'])));
$pdf->Ln(15);

// Bilet Detayları
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(190, 10, 'Bilet Detaylari', 0, 1, 'C');
$pdf->SetFont('Arial', 'B', 12);
$pdf->Cell(95, 8, 'Koltuk Numarasi', 1);
$pdf->Cell(95, 8, 'Odenen Tutar', 1);
$pdf->Ln();

$pdf->SetFont('Arial', 'B', 16);
$pdf->Cell(95, 12, $ticket['seat_number'], 1, 0, 'C');
$pdf->Cell(95, 12, $ticket['purchase_price'] . ' TL', 1, 0, 'C');
$pdf->Ln();

// Bilet Durumu
if ($ticket['status'] == 'cancelled') {
    $pdf->SetFont('Arial', 'B', 16);
    $pdf->SetTextColor(217, 83, 79); // Kırmızı
    $pdf->Cell(190, 15, 'BU BILET IPTAL EDILMISTIR', 1, 1, 'C');
}

$pdf->Output('I', 'Bilet-'.$ticket_uuid.'.pdf'); // 'I' = Inline (Tarayıcıda göster)
?>