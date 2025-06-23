<?php
// download_certificate.php
require_once __DIR__ . '/config/db_connect.php';
session_start();

if (!isset($_SESSION['number'])) {
    die('Unauthorized');
}

$conn = getConnection();
$number = $_SESSION['number'];
$query = "SELECT first_name, last_name, birthplace, certificate_number, date_of_birth, address, status, profile_image FROM users WHERE number=?";
$stmt = $conn->prepare($query);
$stmt->bind_param("s", $number);
$stmt->execute();
$result = $stmt->get_result();
if ($result->num_rows === 0) {
    die('User not found.');
}
$row = $result->fetch_assoc();
if ($row['status'] !== 'verified') {
    die('Certificate not available.');
}

// Load FPDF from the correct location
if (file_exists(__DIR__ . '/vendor/fpdf/fpdf.php')) {
    require_once __DIR__ . '/vendor/fpdf/fpdf.php';
} else {
    die('FPDF library not found. Please make sure fpdf.php and the font folder are in vendor/fpdf/.');
}

// Function to fix image orientation (for JPEGs)
function fixImageOrientation($srcPath) {
    if (!function_exists('exif_read_data') || !in_array(mime_content_type($srcPath), ['image/jpeg', 'image/jpg'])) {
        return $srcPath;
    }

    $exif = @exif_read_data($srcPath);
    if (empty($exif['Orientation'])) {
        return $srcPath;
    }

    $img = imagecreatefromjpeg($srcPath);
    switch ($exif['Orientation']) {
        case 3:
            $img = imagerotate($img, 180, 0);
            break;
        case 6:
            $img = imagerotate($img, -90, 0);
            break;
        case 8:
            $img = imagerotate($img, 90, 0);
            break;
        default:
            return $srcPath;
    }

    // Save rotated image temporarily
    $tempPath = tempnam(sys_get_temp_dir(), 'fixed_') . '.jpg';
    imagejpeg($img, $tempPath, 90);
    imagedestroy($img);
    return $tempPath;
}

$pdf = new FPDF('L', 'mm', 'A4'); // Landscape for a certificate look
$pdf->AddPage();

// Draw border
$pdf->SetLineWidth(1.5);
$pdf->Rect(10, 10, 277, 190, 'D');

// Certificate Title
$pdf->SetFont('Arial', 'B', 24);
$pdf->SetTextColor(40, 76, 113);
$pdf->SetY(22);
$pdf->Cell(0, 18, 'BIRTH CERTIFICATE', 0, 1, 'C');

// Subtitle
$pdf->SetFont('Arial', '', 13);
$pdf->SetTextColor(60, 60, 60);
$pdf->Cell(0, 8, 'Government of Maharashtra, INDIA', 0, 1, 'C');
$pdf->Ln(2);

// Main Content Box
$pdf->SetXY(35, 55);
$pdf->SetFont('Arial', '', 12);
$pdf->SetTextColor(0, 0, 0);
$pdf->MultiCell(220, 8, "This is to certify that\n\nName:  " . $row['first_name'] . ' ' . $row['last_name'] .
    "\nDate of Birth:  " . $row['date_of_birth'] .
    "\nBirthplace:  " . $row['birthplace'] .
    "\nAddress:  " . $row['address'] .
    "\nCertificate Number:  " . $row['certificate_number'], 0, 'L');

// User Photo (right side)
if (!empty($row['profile_image'])) {
    $imgPath = __DIR__ . '/media/profile_images/' . $row['profile_image'];
    if (file_exists($imgPath)) {
        $fixedPath = fixImageOrientation($imgPath);
        $pdf->Image($fixedPath, 220, 55, 40);
        if ($fixedPath !== $imgPath) {
            unlink($fixedPath); // Remove temp image
        }
    }
}

// Signature and Date
$pdf->SetY(140);
$pdf->SetFont('Arial', '', 11);
$pdf->Cell(0, 8, 'Date of Issue: ' . date('Y-m-d'), 0, 0, 'L');
$pdf->SetY(140);
$pdf->SetFont('Arial', 'I', 11);
$pdf->Cell(0, 8, 'Authorized Signature', 0, 0, 'R');

// System generated note below signature/date
$pdf->SetY(170);
$pdf->SetFont('Arial', 'I', 10);
$pdf->SetTextColor(120, 120, 120);
$pdf->Cell(0, 8, 'This is a system generated certificate.', 0, 1, 'C');

// Footer
$pdf->SetY(175);
$pdf->SetFont('Arial', 'I', 7);
$pdf->SetTextColor(120, 120, 120);
$pdf->Cell(0, 8, 'Generated on ' . date('Y-m-d H:i:s'), 0, 0, 'C');

$pdf->Output('D', 'certificate_' . $number . '.pdf');
exit;
