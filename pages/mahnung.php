<?php

// Load open invoices for the dropdown
global $pdo;
require_once __DIR__ . '/../config/db.php';
// Only fetch required fields and only unpaid/open invoices
$stmt = $pdo->query("SELECT id, rechnungsnummer FROM rechnungen WHERE status IS NULL OR status NOT IN ('bezahlt','paid')");
$rechnungen = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<!doctype html>
<html lang="de">
<head>

<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Mahnung erstellen</title>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
<style>
  .toolbar{background:linear-gradient(135deg,#6610f2,#6f42c1);color:#fff;border-radius:12px}
</style>
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
</head>
<body>
<div class="container my-4">
  <div class="p-4 mb-4 toolbar d-flex justify-content-between align-items-center">
    <h2 class="m-0"><i class="bi bi-bell me-2"></i>Mahnung / Zahlungserinnerung</h2>
    <div>
      <a href="/pages/mahnungen-list.php" class="btn btn-light"><i class="bi bi-list"></i> Zur Liste</a>
    </div>
  </div>

  <div id="result"></div>

  <form id="mForm" class="card shadow-sm" onsubmit="return submitMahnung(event)">
    <div class="card-body">
      <div class="row g-3">
        <!-- Rechnungsauswahl -->
        <div class="col-md-6">
            <label class="form-label">Rechnung</label>
            <select required name="rechnungsnummer" class="form-select">
                <option value="">Bitte wählen…</option>
                <?php foreach ($rechnungen as $r): ?>
                    <option value="<?= htmlspecialchars($r['rechnungsnummer']) ?>">
                        <?= htmlspecialchars($r['rechnungsnummer']) ?>
                    </option>
                <?php endforeach ?>
            </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Stufe</label>
          <select name="stufe" class="form-select">
            <option value="0">Zahlungserinnerung</option>
            <option value="1">Mahnung 1</option>
            <option value="2">letzte Mahnung</option>
          </select>
        </div>
        <div class="col-md-3">
          <label class="form-label">Zahlfrist (Tage)</label>
          <input name="due_days" type="number" min="3" value="7" class="form-control">
        </div>

        <!-- Basisdaten zur Speicherung in mahnungen -->
        <div class="col-md-3">
          <label class="form-label">Datum (Mahnung)</label>
          <input name="datum" type="date" class="form-control">
        </div>
        <div class="col-md-3">
          <label class="form-label">Erfasst von</label>
          <input name="created_by" type="text" class="form-control" placeholder="Ihr Name">
        </div>
        <div class="col-md-3">
          <label class="form-label">USt. %</label>
          <input name="ust_percent" type="number" step="0.01" min="0" class="form-control" placeholder="z. B. 0 oder 19">
        </div>
        <div class="col-md-3">
          <label class="form-label">Netto Betrag (optional)</label>
          <input name="net_amount" type="number" step="0.01" min="0" class="form-control" placeholder="automatisch aus Rechnung">
        </div>
        <div class="col-md-3">
          <label class="form-label">Verzugszins %</label>
          <input name="interest_percent" type="number" step="0.01" min="0" class="form-control" placeholder="auto">
        </div>
        <div class="col-md-3">
          <label class="form-label">Mahnpauschale</label>
          <input name="stage_fee" type="number" step="0.01" min="0" class="form-control" placeholder="auto">
        </div>
        <div class="col-md-3">
          <label class="form-label">Tage überfällig</label>
          <input name="days_overdue" type="number" min="0" class="form-control" placeholder="auto" />
        </div>
        <div class="col-md-6">
          <label class="form-label">Text (Erläuterung)</label>
          <textarea name="text" class="form-control" rows="2" placeholder="Standardtext wird verwendet, wenn leer"></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">Notiz (intern)</label>
          <textarea name="note" class="form-control" rows="2"></textarea>
        </div>
        <div class="col-md-6">
          <label class="form-label">E-Mail Ergebnis (optional)</label>
          <input name="email_result" type="text" class="form-control" placeholder="z. B. queued/sent/failed">
        </div>
        <div class="col-md-6 form-check mt-4">
          <input class="form-check-input" type="checkbox" value="1" id="sendNow" name="send_now">
          <label class="form-check-label" for="sendNow">PDF nach Erstellung per E‑Mail versenden (falls E‑Mail vorhanden)</label>
          <div class="form-text">Nur anhaken, wenn sofort versendet werden soll. Das Feld „sent_email“ wird entsprechend gesetzt.</div>
        </div>
      </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
      <button type="reset" class="btn btn-outline-secondary">Zurücksetzen</button>
      <button type="submit" class="btn btn-primary"><i class="bi bi-bell"></i> Mahnung erstellen</button>
    </div>
  </form>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
async function submitMahnung(e){
  e.preventDefault();
  const form = document.getElementById('mForm');
  const fd = new FormData(form);
  try {
    const res = await fetch('/pages/mahnung_speichern.php', { method:'POST', body: fd });
    const json = await res.json();
    const box = document.getElementById('result');
    if (json && json.success) {
      const link = json.pdf || json.pdf_path_db || '';
      box.innerHTML = `<div class="alert alert-success">Erfolgreich erstellt. ${link?(`<a target="_blank" href="${link}">PDF öffnen</a>`):''}</div>`;
    } else {
      box.innerHTML = `<div class="alert alert-danger">Fehler: ${(json && json.error) ? json.error : 'Unbekannt'}</div>`;
    }
  } catch(err){
    document.getElementById('result').innerHTML = `<div class="alert alert-danger">Fehler: ${err.message}</div>`;
  }
  return false;
}
</script>
</body>
</html>
