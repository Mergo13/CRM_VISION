<?php
// pages/rechnung_speichern.php
// Save invoice and generate PDF with optional payment QR
error_reporting(E_ALL);
ini_set('display_errors', 1);


global $pdo;

require_once __DIR__ . '/helpers.php';   // ✅ corrected path: pages/helpers.php
require_once __DIR__ . '/../config/db.php';
// Ensure FPDF can find DejaVuSans font definition located at project root
if (!defined('FPDF_FONTPATH')) {
    define('FPDF_FONTPATH', __DIR__ . '/../'); // DejaVuSans.php and .z are in project root
}
require_once __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';
require_once __DIR__ . '/../vendor/autoload.php';


// QR helper: render a QR (Endroid) to temporary PNG and place into FPDF
function insertQrIntoPdf($pdf, string $payload, float $x, float $y, float $w_mm): bool
{
    try {
        if (!class_exists('Endroid\\QrCode\\Builder\\Builder')) {
            throw new RuntimeException('QR library not available');
        }
        $result = Endroid\QrCode\Builder\Builder::create()
            ->writer(new Endroid\QrCode\Writer\PngWriter())
            ->data($payload)
            ->encoding(new Endroid\QrCode\Encoding\Encoding('UTF-8'))
            ->errorCorrectionLevel(new Endroid\QrCode\ErrorCorrectionLevel\ErrorCorrectionLevelHigh())
            ->backgroundColor(new Endroid\QrCode\Color\Color(255, 255, 255))
            ->foregroundColor(new Endroid\QrCode\Color\Color(0, 0, 0))
            ->size(450)
            ->margin(8)
            ->build();

        $tmpFile = sys_get_temp_dir() . '/qr_' . uniqid('', true) . '.png';
        file_put_contents($tmpFile, $result->getString());
        if (!is_file($tmpFile)) {
            return false;
        }
        $pdf->Image($tmpFile, $x, $y, $w_mm);
        @unlink($tmpFile);
        return true;
    } catch (Throwable $e) {
        error_log('QR generation/insertion failed: ' . $e->getMessage());
        if (isset($tmpFile) && is_file($tmpFile)) @unlink($tmpFile);
        return false;
    }
}

// helper to return JSON
function json_resp($arr, $status = 200)
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode($arr);
    exit;
}

// Encoding helper for FPDF (expects single-byte; use CP1252 to keep € and umlauts)
function enc($s): string
{
    if ($s === null) return '';
    // Convert UTF-8 to Windows-1252; fallback to utf8_decode (ISO-8859-1-ish) if iconv fails
    $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT', (string)$s);
    if ($converted === false) {
        $converted = mb_convert_encoding((string)$s, 'ISO-8859-1', 'UTF-8');
    }
    return $converted;
}

$isAjax = (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest')
    || (isset($_SERVER['HTTP_ACCEPT']) && str_contains($_SERVER['HTTP_ACCEPT'], 'application/json'));

// Company/bank details (adjust as needed or move to config)
$company = [
    'name' => 'Vision L&T e.U.',
    'street' => 'Roseggerstraße 11',
    'zipcity' => '4600 Wels',
    'phone' => '+43 (0) 7242 63 2 39',
    'email' => 'office@vision-lt.at',
    'website' => 'www.vision-lt.at',
    'vat' => 'ATU73973239',
    'bank' => 'Erste Bank und Sparkassen',
    'iban' => 'AT802032032100704125',
    'bic' => 'ASPKAT2LXXX',
];

try {
    $date = !empty($_POST['datum']) ? $_POST['datum'] : date('Y-m-d');
    $status = $_POST['status'] ?? 'offen';

    // Create concurrency lock for the date's sequence
    $lockName = 'rechnungs_seq_' . $date;
    $stmt = $pdo->prepare('SELECT GET_LOCK(?, 5) AS got');
    $stmt->execute([$lockName]);
    $got = (int)$stmt->fetchColumn();
    if ($got !== 1) {
        throw new Exception('Konnte Lock für Rechnungsnummern nicht erhalten. Bitte erneut versuchen.');
    }

    try {
        // Compute sequential number for this date
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM rechnungen WHERE datum = ?');
        $stmt->execute([$date]);
        $count = (int)$stmt->fetchColumn();
        $next = $count + 1;
        // Format: R-DDMM-0001 (or adjust as needed)
        $rechnungsnummer = 'R-' . date('dm', strtotime($date)) . '-' . str_pad((string)$next, 4, '0', STR_PAD_LEFT);

        // Determine or create client
        if (!empty($_POST['client_id'])) {
            $client_id = (int)$_POST['client_id'];
        } else {
            $kundennummer = 'K' . date('Ymd') . '-' . str_pad((string)rand(1, 9999), 4, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare('INSERT INTO clients (kundennummer, firma, name, email, telefon, adresse, plz, ort, atu) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([
                $kundennummer,
                $_POST['firma'] ?? null,
                $_POST['name'] ?? null,
                $_POST['email'] ?? null,
                $_POST['telefon'] ?? null,
                $_POST['adresse'] ?? null,
                $_POST['plz'] ?? null,
                $_POST['ort'] ?? null,
                $_POST['atu'] ?? null,
            ]);
            $client_id = (int)$pdo->lastInsertId();
        }

        // Begin transaction for invoice and positions
        $pdo->beginTransaction();

        // Insert invoice
        $stmt = $pdo->prepare('INSERT INTO rechnungen (client_id, rechnungsnummer, datum, status) VALUES (?, ?, ?, ?)');
        $stmt->execute([$client_id, $rechnungsnummer, $date, $status]);
        $rechnung_id = (int)$pdo->lastInsertId();

        // Process positions
        $totalAmount = 0.0;
        $productIds = isset($_POST['product_id']) && is_array($_POST['product_id']) ? array_map('intval', $_POST['product_id']) : [];

        if (!empty($productIds)) {
            // Fetch all products in one query
            $placeholders = rtrim(str_repeat('?,', count($productIds)), ',');
            $stmt = $pdo->prepare("SELECT id, name, preis FROM produkte WHERE id IN ($placeholders)");
            $stmt->execute($productIds);
            $productsById = [];
            foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $product) {
                $productsById[(int)$product['id']] = $product;
            }

            $positionStmt = $pdo->prepare('INSERT INTO rechnungs_positionen (rechnung_id, produkt_id, menge, einzelpreis, gesamt) VALUES (?, ?, ?, ?, ?)');

            foreach ($productIds as $i => $pid) {
                $menge = isset($_POST['menge'][$i]) && $_POST['menge'][$i] !== '' ? (float)$_POST['menge'][$i] : 1.0;
                $preis = isset($_POST['preis'][$i]) && $_POST['preis'][$i] !== '' ? (float)$_POST['preis'][$i]
                    : (isset($productsById[$pid]['preis']) ? (float)$productsById[$pid]['preis'] : 0.0);
                $gesamt = round($menge * $preis, 2);
                $totalAmount += $gesamt;
                $positionStmt->execute([$rechnung_id, $pid, $menge, $preis, $gesamt]);
            }
        }

        // Update invoice total
        $stmt = $pdo->prepare('UPDATE rechnungen SET betrag = ? WHERE id = ?');
        $stmt->execute([number_format($totalAmount, 2, '.', ''), $rechnung_id]);

        $pdo->commit();

        // Release lock after successful transaction
        $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);

        // Fetch client info for PDF display
        $client = null;
        try {
            $stmt = $pdo->prepare('SELECT * FROM clients WHERE id = ?');
            $stmt->execute([$client_id]);
            $client = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Throwable $e) {
            $client = null;
        }

        // Build PDF
        $pdf = new FPDF('P', 'mm', 'A4');
        $pdf->AddFont('DejaVu', '', 'DejaVuSans.php');
        $pdf->AddPage();
        $pdf->SetFont('DejaVu', '', 16);
        $pdf->Cell(130, 10, $company['name'], 0, 0);
        $pdf->SetFont('DejaVu', '', 10);
        $pdf->Cell(60, 6, 'Rechnung', 0, 1, 'R');
        $pdf->SetFont('DejaVu', '', 10);
        $pdf->Cell(130, 6, $company['street'], 0, 0);
        $pdf->Cell(60, 6, 'Re-Nr: ' . $rechnungsnummer, 0, 1, 'R');
        $pdf->Cell(130, 6, $company['zipcity'], 0, 0);
        $pdf->Cell(60, 6, 'Datum: ' . $date, 0, 1, 'R');
        $pdf->Ln(6);

        // Client block
        if ($client) {
            $pdf->SetFont('DejaVu', '', 12);
            $pdf->Cell(0, 6, 'Rechnung an:', 0, 1);
            $pdf->SetFont('DejaVu', '', 10);
            $line1 = trim(($client['firma'] ?? '') . ' ' . ($client['name'] ?? ''));
            if ($line1 !== '') $pdf->Cell(0, 5, $line1, 0, 1);
            foreach (['adresse','plz','ort'] as $k) {
                if (!empty($client[$k])) { $pdf->Cell(0, 5, enc((string)$client[$k]), 0, 1); }
            }
            if (!empty($client['atu'])) { $pdf->Cell(0, 5, enc('USt-ID (ATU): ' . (string)$client['atu']), 0, 1); }
            $pdf->Ln(3);
        }

        // Positions table header
        $pdf->SetFont('DejaVu', '', 11);
        $pdf->Cell(110, 8, 'Position', 1, 0);
        $pdf->Cell(20, 8, 'Menge', 1, 0, 'R');
        $pdf->Cell(30, 8, 'Einzelpreis', 1, 0, 'R');
        $pdf->Cell(30, 8, 'Gesamt', 1, 1, 'R');
        $pdf->SetFont('DejaVu', '', 10);

        // Load back positions from DB for names
        $stmt = $pdo->prepare('SELECT p.name, rp.menge, rp.einzelpreis, rp.gesamt FROM rechnungs_positionen rp JOIN produkte p ON rp.produkt_id = p.id WHERE rp.rechnung_id = ?');
        $stmt->execute([$rechnung_id]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $row) {
            $pdf->Cell(110, 7, $row['name'], 1, 0);
            $pdf->Cell(20, 7, number_format((float)$row['menge'], 2, ',', '.'), 1, 0, 'R');
            $pdf->Cell(30, 7, number_format((float)$row['einzelpreis'], 2, ',', '.') . ' €', 1, 0, 'R');
            $pdf->Cell(30, 7, number_format((float)$row['gesamt'], 2, ',', '.') . ' €', 1, 1, 'R');
        }

        // Totals
        $pdf->SetFont('DejaVu', '', 11);
        $pdf->Cell(160, 8, enc('Gesamtsumme'), 1, 0, 'R');
        $pdf->Cell(30, 8, enc(number_format((float)$totalAmount, 2, ',', '.') . ' €'), 1, 1, 'R');
        $pdf->Ln(4);

        // Bank details and QR
        $pdf->SetFont('DejaVu', '', 10);
        $pdf->MultiCell(0, 5, enc('Bitte überweisen Sie den Betrag innerhalb von 8 Tagen auf folgendes Konto:'));
        $pdf->Cell(0, 5, enc('Bank: ' . $company['bank']), 0, 1);
        $pdf->Cell(0, 5, enc('IBAN: ' . $company['iban'] . '  BIC: ' . $company['bic']), 0, 1);
        $pdf->Ln(2);

        if (isset($_POST['include_qr']) && $_POST['include_qr'] == '1') {
            // EPC QR payload (SEPA) — minimal fields
            $amountEu = number_format((float)$totalAmount, 2, '.', '');
            $name = preg_replace('/\s+/', ' ', $company['name']);
            $iban = strtoupper(preg_replace('/\s+/', '', $company['iban']));
            $bic = strtoupper(preg_replace('/\s+/', '', $company['bic']));
            $reference = 'RE ' . $rechnungsnummer; // unstructured remittance information

            $lines = [
                'BCD',       // Service tag
                '001',       // Version
                '1',         // Character set: 1 = UTF-8
                'SCT',       // Identification: SEPA credit transfer
                $bic,
                $name,
                $iban,
                'EUR' . $amountEu,
                '',          // purpose (optional)
                '',          // creditor reference (RF) (optional)
                $reference,  // remittance information
                '',          // information to beneficiary (optional)
            ];
            $qrContent = implode("\n", $lines);

            // Place QR code at right side under totals
            $x = 15.0;
            $y = $pdf->GetY() + 4.0;
            $w = 40.0; // mm
            insertQrIntoPdf($pdf, $qrContent, $x, $y, $w);
            $pdf->Ln(45);
        }

        // Output PDF to canonical location and return web path
        $pdfFile = pdf_file_path('rechnung', $rechnung_id, '', $date);
        $pdf->Output('F', $pdfFile);
        $pdfWebPath = pdf_web_path('rechnung', $rechnung_id, '', $date);

        if ($isAjax) {
            json_resp(['success' => 1, 'pdf_path' => $pdfWebPath, 'rechnung_id' => $rechnung_id]);
        } else {
            echo '<p>Rechnung gespeichert. <a href="' . htmlspecialchars($pdfWebPath) . '" target="_blank">PDF öffnen</a></p>';
            exit;
        }

    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $e;
    }

} catch (Throwable $e) {
    // release lock if held
    if (isset($lockName) && isset($pdo)) {
        try {
            $pdo->prepare('SELECT RELEASE_LOCK(?)')->execute([$lockName]);
        } catch (Throwable $releaseError) {
            error_log('Failed to release lock: ' . $releaseError->getMessage());
        }
    }

    $errorMessage = 'Ein unerwarteter Fehler ist aufgetreten.';
    error_log($e->getMessage());

    if ($isAjax) {
        json_resp(['success' => 0, 'error' => $errorMessage], 500);
    } else {
        echo "<div class='alert alert-danger'>Fehler: " . htmlspecialchars($errorMessage) . "</div>";
        exit;
    }
}


