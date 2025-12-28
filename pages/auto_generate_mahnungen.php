<?php
// file: pages/auto_generate_mahnungen.php
// Run from CLI (cron) or web (but prefer CLI). If run via web, consider protecting with a secret.

require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../vendor/autoload.php';
require_once __DIR__ . '/../vendor/setasign/fpdf/fpdf.php';
// Optional: mailer config (if defined)
if (file_exists(__DIR__ . '/../config/smtp.php')) { require_once __DIR__ . '/../config/smtp.php'; }
require_once __DIR__ . '/../config/app-config.php';

// CONFIG: whether the cron should attempt to send emails automatically
if (!defined('AUTO_SEND_EMAIL')) {
    define('AUTO_SEND_EMAIL', true);
}

// Logging helper
function cron_log($msg) {
    $line = '['.date('Y-m-d H:i:s').'] '.$msg."\n";
    $logFile = __DIR__ . '/../logs/mahnung_cron.log';
    @file_put_contents($logFile, $line, FILE_APPEND);
}

// Use PDO from config/db.php
$pdo = $GLOBALS['pdo'] ?? (isset($pdo) ? $pdo : null);
if (!$pdo) {
    throw new RuntimeException('PDO is not initialized. Ensure config/db.php is included correctly.');
}

$now = new DateTime('now');

// fetch invoices not paid
$sql = "SELECT r.*, c.name AS client_name, c.email AS client_email, c.firma
        FROM rechnungen r
        LEFT JOIN clients c ON c.id = r.client_id
        WHERE (r.status IS NULL OR LOWER(r.status) NOT IN ('bezahlt','paid'))";

$stmt = $pdo->query($sql);
$invoices = $stmt->fetchAll();

function getLatestStage(PDO $pdo, $rechnung_id) {
    $s = $pdo->prepare("SELECT stufe, created_at FROM mahnungen WHERE rechnung_id = ? ORDER BY created_at DESC LIMIT 1");
    $s->execute([$rechnung_id]);
    return $s->fetch();
}

function getDueDate(array $inv): ?DateTime {
    $cands = ['faelligkeit','fälligkeit','due_date','due','faellig_am'];
    foreach ($cands as $key) {
        if (!empty($inv[$key])) {
            try { return new DateTime($inv[$key]); } catch (Exception $e) { /* ignore */ }
        }
    }
    // fallback to invoice date
    $dcands = ['datum','date','created_at'];
    foreach ($dcands as $key) {
        if (!empty($inv[$key])) {
            try { return new DateTime($inv[$key]); } catch (Exception $e) { /* ignore */ }
        }
    }
    return null;
}

function threshold_for_stage(int $stage): int {
    // Map config thresholds (days after due date)
    $cfg = CRMConfig::$mahnung ?? [];
    switch ($stage) {
        case 0: return (int)($cfg['erinnerung_days'] ?? 7);
        case 1: return (int)($cfg['mahnung1_days'] ?? 14);
        case 2: return (int)($cfg['mahnung2_days'] ?? 21);
        case 3: return (int)($cfg['letzte_days'] ?? 30);
        default: return 99999;
    }
}

function createMahnungRecord(PDO $pdo, array $rechnung, int $stufe, bool $sendEmail=false) {
    // Calculate base amount
    $base_amount = 0.0;
    if (isset($rechnung['gesamt']) && is_numeric($rechnung['gesamt']) && $rechnung['gesamt'] !== '') $base_amount = (float)$rechnung['gesamt'];
    elseif (isset($rechnung['total']) && is_numeric($rechnung['total']) && $rechnung['total'] !== '') $base_amount = (float)$rechnung['total'];

    $isB2B = (!empty($rechnung['firma']));
    $interest_percent = $isB2B ? 10.73 : 4.00;
    $stage_fee_amount = $isB2B ? 40.00 : 3.00;
    $interest_amount = round(($interest_percent/100.0) * $base_amount, 2);
    $total_due = round($base_amount + $interest_amount + $stage_fee_amount, 2);

    // create PDF via FPDF (simple)
    $pdf = new FPDF('P','mm','A4');
    $pdf->AddPage();
    $pdf->SetFont('Arial','B',14);
    $pdf->Cell(0,7,'Mahnung / Zahlungserinnerung',0,1);
    $pdf->Ln(4);
    $txt = ($stufe==0) ? 'Zahlungserinnerung' : 'Mahnung Stufe '.$stufe;
    $pdf->SetFont('Arial','',10);
    $pdf->MultiCell(0,6,$txt."\n\nRechnung: ".($rechnung['rechnungsnummer'] ?? $rechnung['nummer'] ?? $rechnung['id']));
    $pdf->Ln(6);
    $pdf->Cell(120,6,'Netto Betrag',1,0);
    $pdf->Cell(0,6,number_format($base_amount,2,',','.').' €',1,1);
    $pdf->Cell(120,6,'Zinsen ('.$interest_percent.'%)',1,0);
    $pdf->Cell(0,6,number_format($interest_amount,2,',','.').' €',1,1);
    $pdf->Cell(120,6,'Mahngebuehr',1,0);
    $pdf->Cell(0,6,number_format($stage_fee_amount,2,',','.').' €',1,1);
    $pdf->Cell(120,8,'Total fällig',1,0);
    $pdf->Cell(0,8,number_format($total_due,2,',','.').' €',1,1);

    $pdfDir = realpath(__DIR__ . '/../pdf/Mahnungen') ?: (__DIR__ . '/../pdf/Mahnungen');
    if (!is_dir($pdfDir)) @mkdir($pdfDir,0755,true);
    $safeInvoice = preg_replace('/[^A-Za-z0-9_-]/','_', (string)($rechnung['rechnungsnummer'] ?? $rechnung['nummer'] ?? $rechnung['id']));
    $pdfFilename = "mahnung_{$safeInvoice}_stufe{$stufe}_".time().".pdf";
    $pdfFullPath = $pdfDir . DIRECTORY_SEPARATOR . $pdfFilename;
    $pdf->Output('F', $pdfFullPath);
    $pdfPathForDb = 'pdf/Mahnungen/' . $pdfFilename;

    // insert into table
    $insert = $pdo->prepare("INSERT INTO mahnungen (rechnung_id, stufe, created_at, datum, text, sent_email, email_result, note, pdf_path, net_amount, interest_percent, interest_amount, stage_fee, total_due, days_overdue)
                             VALUES (:rechnung_id, :stufe, NOW(), :datum, :text, :sent_email, :email_result, :note, :pdf_path, :net_amount, :interest_percent, :interest_amount, :stage_fee, :total_due, :days_overdue)");

    $sent_email_flag = 0;
    $email_result = null;

    $insert->execute([
        ':rechnung_id' => $rechnung['id'],
        ':stufe' => $stufe,
        ':datum' => $rechnung['datum'] ?? null,
        ':text' => '',
        ':sent_email' => $sent_email_flag,
        ':email_result' => $email_result,
        ':note' => 'created by cron',
        ':pdf_path' => $pdfPathForDb,
        ':net_amount' => $base_amount,
        ':interest_percent' => $interest_percent,
        ':interest_amount' => $interest_amount,
        ':stage_fee' => $stage_fee_amount,
        ':total_due' => $total_due,
        ':days_overdue' => null
    ]);

    $mahnung_id = $pdo->lastInsertId();

    // attempt to send email if requested and email provided
    if ($sendEmail && !empty($rechnung['client_email']) && function_exists('getMailer')) {
        try {
            $mail = getMailer();
            $mail->addAddress($rechnung['client_email']);
            $mail->Subject = 'Mahnung: Rechnung ' . ($rechnung['rechnungsnummer'] ?? $rechnung['nummer'] ?? $rechnung['id']);
            $mail->Body = 'Anbei die Mahnung zur Rechnung. Gesamt fällig: '.number_format($total_due,2,',','.').' €';
            $mail->addAttachment($pdfFullPath, $pdfFilename);
            $mail->send();
            $stmt = $pdo->prepare('UPDATE mahnungen SET sent_email = 1, email_result = :res WHERE id = :id');
            $stmt->execute([':res' => 'sent', ':id' => $mahnung_id]);
        } catch (Exception $e) {
            $stmt = $pdo->prepare('UPDATE mahnungen SET sent_email = 0, email_result = :res WHERE id = :id');
            $stmt->execute([':res' => 'error: '.$e->getMessage(), ':id' => $mahnung_id]);
        }
    }

    // update rechnungen: set status to 'mahnung' and current stage
    $u = $pdo->prepare("UPDATE rechnungen SET status = COALESCE(NULLIF(status,''),'mahnung'), mahn_stufe = :stufe WHERE id = :id AND (status IS NULL OR LOWER(status) NOT IN ('bezahlt','paid'))");
    $u->execute([':stufe' => $stufe, ':id' => $rechnung['id']]);

    return $mahnung_id;
}

// main loop
foreach ($invoices as $inv) {
    try {
        $due = getDueDate($inv);
        if (!$due) { cron_log('Skip (no due date) invoice ID='.$inv['id']); continue; }
        $daysOverdue = (int)$due->diff($now)->format('%r%a');
        if ($daysOverdue < 0) { // not yet due
            continue;
        }

        // Determine next stage based on thresholds
        $latest = getLatestStage($pdo, $inv['id']);
        $currentStage = $latest ? (int)$latest['stufe'] : -1; // -1 means none

        // Find the highest stage whose threshold is met
        $requiredStage = -1;
        for ($s=0; $s<=3; $s++) {
            if ($daysOverdue >= threshold_for_stage($s)) {
                $requiredStage = $s;
            }
        }
        if ($requiredStage <= $currentStage) {
            continue; // nothing to do
        }

        // Only create the immediate next stage to avoid skipping steps and mass emails
        $nextStage = $currentStage + 1;
        // Ensure its threshold is satisfied
        if ($daysOverdue >= threshold_for_stage($nextStage)) {
            createMahnungRecord($pdo, $inv, $nextStage, AUTO_SEND_EMAIL);
            cron_log("Created stage {$nextStage} for invoice ".($inv['rechnungsnummer'] ?? $inv['id'])." (daysOverdue={$daysOverdue})");
        }
    } catch (Exception $e) {
        cron_log('Error on invoice '.($inv['rechnungsnummer'] ?? $inv['id']).': '.$e->getMessage());
    }
}

cron_log('Run complete.');

echo "Done.\n";
