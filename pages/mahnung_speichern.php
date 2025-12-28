<?php
/**
 * pages/mahnung_speichern.php
 *
 * Creates a Mahnung (Zahlungserinnerung / Mahnfolge entry) for a given rechnungsnummer.
 * - Generates a PDF using FPDF and stores it under /pdf/
 * - Inserts a row into the `mahnungen` table (matching your CSV schema)
 * - Optionally sends the PDF by email (uses config/smtp.php -> getMailer())
 * - Returns JSON { success: bool, mahnung_id, pdf, total_due } or error details
 *
 * Notes:
 * - Expects DB config in ../config/db.php providing $dsn, $db_user, $db_pass
 * - Expects vendor autoload and FPDF in ../vendor/...
 * - Produces robust PDF URL using DOCUMENT_ROOT when possible to avoid repeated "pages/" segments
 */

header('Content-Type: application/json; charset=utf-8');

// avoid accidental output before JSON
ob_start();

// simple logging helper
$logFile = __DIR__ . '/../logs/mahnung_speichern.log';
function log_msg($txt) {
    global $logFile;
    @file_put_contents($logFile, date('Y-m-d H:i:s') . ' ' . $txt . PHP_EOL, FILE_APPEND | LOCK_EX);
}

try {
    // ---- prerequisites ----
    // Load DB config
    $dbConfigPath = __DIR__ . '/../config/db.php';
    if (!file_exists($dbConfigPath)) {
        throw new Exception("Missing DB config: {$dbConfigPath}");
    }
    require_once $dbConfigPath;

    // vendor autoload and FPDF
    $autoload = __DIR__ . '/../vendor/autoload.php';
    $fpdfLib = __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';
    if (!file_exists($autoload) && !file_exists($fpdfLib)) {
        throw new Exception("Missing vendor libraries. Run composer install or ensure FPDF is present.");
    }
    if (file_exists($autoload)) require_once $autoload;
    if (file_exists($fpdfLib)) require_once $fpdfLib;

    // connect to DB (expects $dsn, $db_user, $db_pass)
    if (!isset($dsn) || !isset($db_user) || !isset($db_pass)) {
        throw new Exception("DB configuration variables missing in config/db.php. Expecting \$dsn, \$db_user, \$db_pass.");
    }
    $pdo = new PDO($dsn, $db_user, $db_pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
    ]);

    // ---- read / validate inputs ----
    $rechnungsnummer = trim($_POST['rechnungsnummer'] ?? '');
    if ($rechnungsnummer === '') throw new Exception("Rechnungsnummer fehlt (POST rechnungsnummer)");

    $stufe = intval($_POST['stufe'] ?? 0); // 0 = Zahlungserinnerung, 1..3 Mahnungen
    $due_days = intval($_POST['due_days'] ?? 7);
    // Optional overrides / additional fields from form
    $created_by = trim($_POST['created_by'] ?? '');
    $custom_datum = trim($_POST['datum'] ?? '');
    $net_amount_override = isset($_POST['net_amount']) && $_POST['net_amount'] !== '' ? floatval($_POST['net_amount']) : null;
    $ust_percent_input = isset($_POST['ust_percent']) && $_POST['ust_percent'] !== '' ? floatval($_POST['ust_percent']) : null;
    $interest_percent_input = isset($_POST['interest_percent']) && $_POST['interest_percent'] !== '' ? floatval($_POST['interest_percent']) : null;
    $stage_fee_input = isset($_POST['stage_fee']) && $_POST['stage_fee'] !== '' ? floatval($_POST['stage_fee']) : null;
    $days_overdue_input = isset($_POST['days_overdue']) && $_POST['days_overdue'] !== '' ? intval($_POST['days_overdue']) : null;
    $email_result_input = isset($_POST['email_result']) ? trim($_POST['email_result']) : null;
    $db_text = trim($_POST['text'] ?? '');

    // Backward-compat legacy param names
    $interest_input = isset($_POST['interest']) ? trim($_POST['interest']) : '';
    $mahn_input = isset($_POST['mahngebuehr']) ? trim($_POST['mahngebuehr']) : '';

    $send_now = isset($_POST['send_now']) && $_POST['send_now'] === '1';
    $auto_cron = isset($_POST['auto_cron']) && $_POST['auto_cron'] === '1';
    $note = trim($_POST['note'] ?? '');

    // ---- look up invoice + client ----
    $sql = "SELECT r.*, c.name AS client_name, c.email AS client_email, c.firma AS firma
            FROM rechnungen r
            LEFT JOIN clients c ON c.id = r.client_id
            WHERE r.rechnungsnummer = ? LIMIT 1";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([$rechnungsnummer]);
    $rechnung = $stmt->fetch();
    if (!$rechnung) {
        throw new Exception("Rechnung nicht gefunden: " . $rechnungsnummer);
    }

    $rechnung_id = $rechnung['id'];
    $client_email = $rechnung['client_email'] ?? null;
    $firma = $rechnung['firma'] ?? null;

    // ---- compute base amounts ----
    $base_amount = 0.0;
    if (isset($rechnung['gesamt']) && is_numeric($rechnung['gesamt']) && $rechnung['gesamt'] !== '') {
        $base_amount = floatval($rechnung['gesamt']);
    } elseif (isset($rechnung['total']) && is_numeric($rechnung['total']) && $rechnung['total'] !== '') {
        $base_amount = floatval($rechnung['total']);
    } elseif (isset($rechnung['betrag']) && is_numeric($rechnung['betrag']) && $rechnung['betrag'] !== '') {
        $base_amount = floatval($rechnung['betrag']);
    }

    // heuristic: if firma present -> treat as business (B2B / e.U. typical)
    $isB2B = ($firma && trim($firma) !== '');

    // defaults (can be overridden by POST)
    $interest_percent = ($interest_input === '') ? ($isB2B ? 10.73 : 4.00) : floatval($interest_input);
    $stage_fee_amount = ($mahn_input === '') ? ($isB2B ? 40.00 : 3.00) : floatval($mahn_input);

    // Apply explicit overrides from new fields when present
    if ($interest_percent_input !== null) { $interest_percent = $interest_percent_input; }
    if ($stage_fee_input !== null) { $stage_fee_amount = $stage_fee_input; }
    if ($net_amount_override !== null) { $base_amount = $net_amount_override; }

    // Calculate amounts
    $interest_amount = round(($interest_percent / 100.0) * $base_amount, 2);
    $stage_fee_amount = round($stage_fee_amount, 2);

    // Optional VAT on net amount
    $ust_percent = ($ust_percent_input !== null) ? $ust_percent_input : null;
    $ust_amount = ($ust_percent !== null) ? round(($ust_percent / 100.0) * $base_amount, 2) : null;

    // Total due includes VAT when provided
    $total_due = $base_amount + $interest_amount + $stage_fee_amount + ($ust_amount ?? 0.0);
    $total_due = round($total_due, 2);

    // days_overdue from faelligkeit if present (can be overridden by POST)
    $days_overdue = null;
    if (!empty($rechnung['faelligkeit'])) {
        $due_date = @date_create($rechnung['faelligkeit']);
        if ($due_date) {
            $now = new DateTime('now');
            if ($now > $due_date) {
                $days_overdue = intval($now->diff($due_date)->format('%a'));
            } else {
                $days_overdue = 0;
            }
        }
    }
    if ($days_overdue_input !== null) { $days_overdue = $days_overdue_input; }

    // ---- ensure pdf directory exists and writable ----
    $pdfDirCandidate = __DIR__ . '/../pdf/mahnungen';
    if (!is_dir($pdfDirCandidate)) {
        if (!@mkdir($pdfDirCandidate, 0755, true)) {
            throw new Exception("PDF-Verzeichnis existiert nicht und konnte nicht erstellt werden: {$pdfDirCandidate}");
        }
    }
    $pdfDir = realpath($pdfDirCandidate);
    if ($pdfDir === false) throw new Exception("PDF-Verzeichnis konnte nicht ermittelt werden.");
    if (!is_writable($pdfDir)) {
        // try chmod, may fail on some hosts
        @chmod($pdfDir, 0775);
        if (!is_writable($pdfDir)) {
            throw new Exception("PDF-Verzeichnis ist nicht beschreibbar: {$pdfDir}. Setzen Sie Berechtigungen (chown/chmod).");
        }
    }

    // ---- generate PDF using FPDF (defensive) ----
    $safeInvoice = preg_replace('/[^A-Za-z0-9_-]/', '_', $rechnungsnummer);
    $pdfFilename = "mahnung_{$safeInvoice}_stufe{$stufe}_" . time() . ".pdf";
    $pdfFullPath = $pdfDir . DIRECTORY_SEPARATOR . $pdfFilename;

    try {
        // Basic FPDF layout - you can expand this (logo, company details, invoice rows, etc.)
        $pdf = new FPDF('P','mm','A4');
        $pdf->SetAutoPageBreak(true, 20);
        $pdf->AddPage();

        // ------------------------
        // DejaVu font loading logic
        // ------------------------
        $usingDejaVu = false;

        // Candidate PHP font definition files (makefont.php outputs)
        $phpFontCandidates = [
            __DIR__ . '/../vendor/setasign/fpdf/font/DejaVuSans.php',
            __DIR__ . '/../vendor/setasign/fpdf/font/dejavu-sans-ttf-2.37/DejaVuSans.php',
            __DIR__ . '/../font/DejaVuSans.php',
            __DIR__ . '/../fonts/DejaVuSans.php'
        ];

        foreach ($phpFontCandidates as $pf) {
            if (file_exists($pf)) {
                try {
                    // Some FPDF builds accept a direct path here
                    $pdf->AddFont('DejaVu', '', $pf);
                    $pdf->AddFont('DejaVu', 'B', $pf);
                    $usingDejaVu = true;
                    break;
                } catch (Exception $e) {
                    // ignore and continue
                }
            }
        }

        // If no PHP definition was found, try TTF registration (many forks support AddFont with TTF + $isTTF=true)
        if (!$usingDejaVu) {
            $ttfCandidates = [
                __DIR__ . '/../vendor/setasign/fpdf/font/dejavu-sans-ttf-2.37/ttf/DejaVuSans.ttf',
                __DIR__ . '/../vendor/setasign/fpdf/font/dejavu/DejaVuSans.ttf',
                __DIR__ . '/../fonts/DejaVuSans.ttf',
                __DIR__ . '/../font/DejaVuSans.ttf'
            ];
            foreach ($ttfCandidates as $ttf) {
                if (file_exists($ttf)) {
                    try {
                        // 4th parameter true: attempt to register as TrueType font (supported in many FPDF variants)
                        $pdf->AddFont('DejaVu', '', $ttf, true);
                        $pdf->AddFont('DejaVu', 'B', $ttf, true);
                        $usingDejaVu = true;
                        break;
                    } catch (Exception $e) {
                        // ignore and keep trying
                    }
                }
            }
        }

        // helper: transliterate / prepare text depending on font availability
        function safe_text_for_pdf($text, $usingDejaVuLocal) {
            if ($text === null) return '';
            if ($usingDejaVuLocal) {
                // Ensure string is UTF-8 (source file should be saved as UTF-8 without BOM)
                return $text;
            } else {
                // Arial in FPDF expects ISO-8859-1 - attempt transliteration
                if (function_exists('iconv')) {
                    $out = @iconv('UTF-8', 'ISO-8859-1//TRANSLIT', $text);
                    if ($out !== false) return $out;
                }
                // fallback: replace non-ASCII with '?'
                return preg_replace('/[^\x20-\x7E]/', '?', $text);
            }
        }

        // choose font names used in SetFont calls
        $regularFont = $usingDejaVu ? 'DejaVu' : 'Arial';
        $boldFont = $usingDejaVu ? 'DejaVu' : 'Arial';

        // header
        $pdf->SetFont($boldFont,'B',14);
        $companyName = 'Ihre Firma'; // replace with config or DB if available
        $pdf->Cell(0,7, safe_text_for_pdf($companyName, $usingDejaVu), 0, 1);

        $pdf->SetFont($regularFont,'',10);
        $pdf->Cell(0,6, safe_text_for_pdf('Mahnung / Zahlungserinnerung', $usingDejaVu), 0, 1);
        $pdf->Ln(4);

        // invoice details & recipient
        $pdf->SetFont($regularFont,'',10);
        $pdf->Cell(100,6, safe_text_for_pdf("Rechnung: {$rechnungsnummer}", $usingDejaVu), 0, 0);
        $pdf->Cell(0,6, safe_text_for_pdf("Datum: " . date('Y-m-d'), $usingDejaVu), 0, 1);
        $pdf->Ln(2);
        $clientLine = "Kunde: " . ($rechnung['client_name'] ?? '') . ($firma ? " ({$firma})" : '');
        $pdf->Cell(0,6, safe_text_for_pdf($clientLine, $usingDejaVu), 0, 1);
        $pdf->Ln(4);

        // body text by stage
        $text = '';
        if ($stufe === 0) {
            $text = "Zahlungserinnerung: Wir erinnern an die Begleichung der offenen Rechnung {$rechnungsnummer}. Bitte überweisen Sie den ausstehenden Betrag innerhalb von {$due_days} Tagen.";
        } elseif ($stufe === 1) {
            $text = "Mahnung 1: Diese Mahnung fordert zur Zahlung innerhalb von {$due_days} Tagen auf.";
        } elseif ($stufe === 2) {
            $text = "Mahnung 2: Zweite Mahnung. Bitte begleichen Sie die Forderung innerhalb von {$due_days} Tagen.";
        } else {
            $text = "Letzte Mahnung: Sollte die Zahlung weiterhin ausbleiben, behalten wir uns weitere rechtliche Schritte vor.";
        }
        $pdf->MultiCell(0,6, safe_text_for_pdf($text, $usingDejaVu));
        $pdf->Ln(6);

        // amounts table
        $pdf->SetFont($regularFont,'',10);
        $pdf->Cell(120,6, safe_text_for_pdf('Netto Betrag', $usingDejaVu), 1, 0);
        $pdf->Cell(0,6, safe_text_for_pdf(number_format($base_amount, 2) . ' €', $usingDejaVu), 1, 1);
        $pdf->Cell(120,6, safe_text_for_pdf('Verzugszinsen (' . $interest_percent . '%)', $usingDejaVu), 1, 0);
        $pdf->Cell(0,6, safe_text_for_pdf(number_format($interest_amount, 2) . ' €', $usingDejaVu), 1, 1);
        $pdf->Cell(120,6, safe_text_for_pdf('Mahnpauschale', $usingDejaVu), 1, 0);
        $pdf->Cell(0,6, safe_text_for_pdf(number_format($stage_fee_amount, 2) . ' €', $usingDejaVu), 1, 1);
        $pdf->SetFont($boldFont,'B',12);
        $pdf->Cell(120,8, safe_text_for_pdf('Total fällig', $usingDejaVu), 1, 0);
        $pdf->Cell(0,8, safe_text_for_pdf(number_format($total_due, 2) . ' €', $usingDejaVu), 1, 1);

        $pdf->Ln(8);
        $pdf->SetFont($regularFont,'I',9);
        $pdf->MultiCell(0,5, safe_text_for_pdf("Hinweis: Diese Mahnung wurde automatisch erstellt.", $usingDejaVu));

        // If DejaVu isn't available, add a small note in the PDF (helps debugging)
        if (!$usingDejaVu) {
            $pdf->Ln(4);
            $pdf->SetFont($regularFont, '', 7);
            $pdf->Cell(0, 4, safe_text_for_pdf('Hinweis: DejaVuSans nicht gefunden — Text wurde transliteriert für Arial.', $usingDejaVu), 0, 1);
        }

        // write file
        $pdf->Output('F', $pdfFullPath);
        clearstatcache(true, $pdfFullPath);
        if (!file_exists($pdfFullPath)) {
            throw new Exception("PDF wurde nicht erzeugt (FPDF Output fehlgeschlagen). Pfad: {$pdfFullPath}");
        }
    } catch (Exception $e) {
        throw new Exception("PDF-Generierung fehlgeschlagen: " . $e->getMessage());
    }

    // ---- insert mahnung into DB ----
    $pdfPathForDb = 'pdf/mahnungen/' . $pdfFilename; // relative path stored in DB

    // Prefer custom date from form; otherwise invoice date; fallback to today
    $datumForDb = ($custom_datum !== '') ? $custom_datum : (($rechnung['datum'] ?? null) ?: date('Y-m-d'));

    $insertSql = "INSERT INTO mahnungen
        (rechnung_id, stufe, created_at, created_by, datum, text, sent_email, email_result, note, pdf_path, net_amount, ust_percent, ust_amount, interest_percent, interest_amount, stage_fee, total_due, days_overdue)
        VALUES
        (:rechnung_id, :stufe, NOW(), :created_by, :datum, :text, :sent_email, :email_result, :note, :pdf_path, :net_amount, :ust_percent, :ust_amount, :interest_percent, :interest_amount, :stage_fee, :total_due, :days_overdue)";

    $stmt = $pdo->prepare($insertSql);
    $stmt->execute([
        ':rechnung_id' => $rechnung_id,
        ':stufe' => $stufe,
        ':created_by' => ($created_by !== '' ? $created_by : null),
        ':datum' => $datumForDb,
        ':text' => $db_text,
        ':sent_email' => $send_now ? 1 : 0,
        ':email_result' => ($email_result_input !== null && $email_result_input !== '' ? $email_result_input : null),
        ':note' => $note . ($auto_cron ? ' [auto_cron]' : ''),
        ':pdf_path' => $pdfPathForDb,
        ':net_amount' => $base_amount,
        ':ust_percent' => $ust_percent,
        ':ust_amount' => $ust_amount,
        ':interest_percent' => $interest_percent,
        ':interest_amount' => $interest_amount,
        ':stage_fee' => $stage_fee_amount,
        ':total_due' => $total_due,
        ':days_overdue' => $days_overdue
    ]);

    $mahnung_id = $pdo->lastInsertId();

    // update rechnungen.mahn_stufe
    $update = $pdo->prepare("UPDATE rechnungen SET mahn_stufe = :stufe WHERE id = :id");
    $update->execute([':stufe' => $stufe, ':id' => $rechnung_id]);

    // ---- compute robust PDF URL to return to client ----
    // Build safe URL via the serve_pdf endpoint
// Use the secure serve_pdf endpoint to avoid router/redirect loops.
// Ensure $pdfFilename contains only the file basename
    $pdfFilenameSafe = basename($pdfFilename);
    $pdfUrl = '/pages/serve_pdf.php?file=' . rawurlencode($pdfFilenameSafe);

    // Preferred: map filesystem path to DOCUMENT_ROOT if possible to create absolute URL
    if (!empty($_SERVER['DOCUMENT_ROOT']) && strpos($pdfFullPath, $_SERVER['DOCUMENT_ROOT']) === 0 && !empty($_SERVER['HTTP_HOST'])) {
        $relative = substr($pdfFullPath, strlen(rtrim($_SERVER['DOCUMENT_ROOT'], '/\\')));
        $relative = str_replace('\\', '/', $relative);
        if ($relative === '' || $relative[0] !== '/') $relative = '/' . $relative;
        $protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
        $pdfUrl = $protocol . '://' . $_SERVER['HTTP_HOST'] . $relative;
        // normalize simple '/../' sequences out (in case of odd docroot)
        $pdfUrl = preg_replace('#/[^/]+/\\.\\./#', '/', $pdfUrl);
    } else {
        // fallback remains relative (works if /pdf/ is inside public webroot)
        $pdfUrl = '/' . ltrim($pdfPathForDb, '/\\');
    }

    // ---- optionally send email now (do not abort on email errors) ----
    if ($send_now && $client_email) {
        try {
            // config/smtp.php must define getMailer() and use PHPMailer
            $smtpPath = __DIR__ . '/../config/smtp.php';
            if (!file_exists($smtpPath)) {
                log_msg("SMTP config not found: {$smtpPath}. Skipping email send.");
            } else {
                require_once $smtpPath;
                if (!function_exists('getMailer')) {
                    log_msg("getMailer() missing in config/smtp.php - cannot send email.");
                } else {
                    $mail = getMailer();
                    $mail->addAddress($client_email);
                    $mail->Subject = "Mahnung / Zahlungserinnerung: Rechnung " . $rechnungsnummer;
                    $mail->Body = "Sehr geehrte Damen und Herren,\n\nanbei die Mahnung zu Rechnung {$rechnungsnummer} (Stufe {$stufe}).\nBitte überweisen Sie den Betrag von " . number_format($total_due, 2) . " €.\n\nMit freundlichen Grüßen\n";
                    $mail->AltBody = strip_tags($mail->Body);
                    $mail->addAttachment($pdfFullPath, $pdfFilename);
                    $mail->send();
                    // mark sent
                    $pdo->prepare("UPDATE mahnungen SET sent_email = 1, email_result = :res WHERE id = :id")
                        ->execute([':res' => 'sent', ':id' => $mahnung_id]);
                }
            }
        } catch (Exception $e) {
            // write error, but continue
            $errtxt = 'email error: ' . $e->getMessage();
            log_msg("Email send failed for mahnung_id {$mahnung_id}: " . $errtxt);
            $pdo->prepare("UPDATE mahnungen SET sent_email = 0, email_result = :res WHERE id = :id")
                ->execute([':res' => $errtxt, ':id' => $mahnung_id]);
        }
    }

    // ---- success response ----
    ob_end_clean();
    echo json_encode([
        'success' => true,
        'mahnung_id' => $mahnung_id,
        'pdf' => $pdfUrl,
        'pdf_path_db' => $pdfPathForDb,
        'total_due' => $total_due
    ], JSON_PRETTY_PRINT);
    exit;

} catch (Exception $e) {
    // log and return error JSON
    ob_end_clean();
    $msg = $e->getMessage();
    log_msg("ERROR: " . $msg . " Trace: " . $e->getTraceAsString());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $msg,
        // remove trace in production; keep for debugging if needed
        'trace' => $e->getTraceAsString()
    ], JSON_PRETTY_PRINT);
    exit;
}
