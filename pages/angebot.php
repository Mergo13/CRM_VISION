<?php
// pages/angebot.php — Neues Angebot erstellen mit Kunden- und Produktauswahl
error_reporting(E_ALL);
ini_set('display_errors', '1');

global $pdo;
require_once __DIR__ . '/../config/db.php';

$clients = [];
$products = [];
$db_error = null;

try {
    // Clients laden (Firma + Name zur Anzeige)
    $clients = $pdo->query("SELECT id, firma, name FROM clients ORDER BY firma, name")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $db_error = $e->getMessage(); $clients = []; }

try {
    // Produkte mit einfachem Preis (ggf. Staffelpreise später ergänzen)
    $products = $pdo->query("SELECT id, name, preis FROM produkte ORDER BY name ASC")->fetchAll(PDO::FETCH_ASSOC);
} catch (Throwable $e) { $products = []; }

$today = date('Y-m-d');
// Vorschau der Angebotsnummer (serverseitige Vorschau; tatsächliche Nummer generiert der Server beim Speichern)
try {
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM angebote WHERE datum = ?');
    $stmt->execute([$today]);
    $countToday = (int)$stmt->fetchColumn();
} catch (Throwable $e) { $countToday = 0; }
$defaultNum = 'A-' . date('dm') . '-' . str_pad((string)($countToday + 1), 4, '0', STR_PAD_LEFT);
?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Angebot erstellen</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
</head>
<body>
<div class="container my-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary"><i class="bi bi-file-earmark-plus me-2"></i>Neues Angebot erstellen</h2>
        <div>
            <a href="/pages/angeboten-list.php" class="btn btn-outline-secondary"><i class="bi bi-list"></i> Zur Liste</a>
        </div>
    </div>

    <?php if ($db_error): ?>
        <div class="alert alert-danger">DB-Fehler: <?= htmlspecialchars($db_error) ?></div>
    <?php endif; ?>

    <form id="angebotForm" class="card shadow-sm">
        <div class="card-header bg-light fw-bold">Kunde</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-6">
                    <label for="client_id" class="form-label">Bestehenden Kunden wählen</label>
                    <select name="client_id" id="client_id" class="form-select">
                        <option value="">— Kunde auswählen —</option>
                        <?php foreach ($clients as $c): $label = trim(($c['firma'] ?? '') . ' ' . ($c['name'] ?? '')); ?>
                            <option value="<?= (int)$c['id'] ?>"><?= htmlspecialchars($label ?: ('Kunde #' . (int)$c['id'])) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <div class="form-text">Oder neuen Kunden anlegen:</div>
                </div>
                <div class="col-md-6 align-self-end">
                    <button id="toggleNewClient" type="button" class="btn btn-outline-primary btn-sm">
                        <i class="bi bi-person-plus"></i> Neuen Kunden erfassen
                    </button>
                </div>
            </div>
            <div id="newClientBox" class="row g-3 mt-2" style="display:none">
                <div class="col-md-6">
                    <label class="form-label">Firma</label>
                    <input name="firma" class="form-control" placeholder="Firma">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Name</label>
                    <input name="name" class="form-control" placeholder="Name">
                </div>
                <div class="col-md-6">
                    <label class="form-label">E-Mail</label>
                    <input name="email" type="email" class="form-control" placeholder="E-Mail">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Telefon</label>
                    <input name="telefon" class="form-control" placeholder="Telefon">
                </div>
                <div class="col-md-12">
                    <label class="form-label">Adresse</label>
                    <input name="adresse" class="form-control" placeholder="Adresse">
                </div>
                <div class="col-md-4">
                    <label class="form-label">PLZ</label>
                    <input name="plz" class="form-control" placeholder="PLZ">
                </div>
                <div class="col-md-8">
                    <label class="form-label">Ort</label>
                    <input name="ort" class="form-control" placeholder="Ort">
                </div>
                <div class="col-md-6">
                    <label class="form-label">ATU</label>
                    <input name="atu" class="form-control" placeholder="USt-IdNr / ATU">
                </div>
            </div>
        </div>

        <div class="card-header bg-light fw-bold">Details</div>
        <div class="card-body">
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label">Angebotsnummer (Vorschau)</label>
                    <input class="form-control" value="<?= htmlspecialchars($defaultNum) ?>" readonly>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Datum</label>
                    <input type="date" name="datum" class="form-control" value="<?= htmlspecialchars($today) ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Gültig bis</label>
                    <input type="date" name="gueltig_bis" class="form-control" value="<?= htmlspecialchars(date('Y-m-d', strtotime($today.' +14 days'))) ?>">
                </div>
            </div>
            <div class="row g-3 mt-1">
                <div class="col-md-4">
                    <label class="form-label">Status</label>
                    <select name="status" class="form-select">
                        <option value="offen" selected>Offen</option>
                        <option value="angenommen">Angenommen</option>
                        <option value="abgelehnt">Abgelehnt</option>
                    </select>
                    <div class="form-text">Wählen Sie den Status des Angebots.</div>
                </div>
            </div>
        </div>

        <div class="card-header bg-light fw-bold">Positionen</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered align-middle" id="posTable">
                    <thead>
                    <tr>
                        <th style="min-width:280px">Produkt</th>
                        <th style="width:120px">Menge</th>
                        <th style="width:160px">Einzelpreis (€)</th>
                        <th style="width:160px">Gesamt (€)</th>
                        <th style="width:80px">Aktion</th>
                    </tr>
                    </thead>
                    <tbody id="posBody">
                    </tbody>
                </table>
            </div>
            <button id="btnAddRow" type="button" class="btn btn-sm btn-success"><i class="bi bi-plus-circle"></i> Zeile hinzufügen</button>
        </div>
        <div class="card-footer d-flex justify-content-between align-items-center">
            <div class="fw-bold">Summe: <span id="summe">0,00 €</span></div>
            <div>
                <button id="btnSave" type="submit" class="btn btn-primary">Angebot erzeugen</button>
            </div>
        </div>
    </form>
</div>

<script>
(function(){
  const products = <?php echo json_encode($products, JSON_UNESCAPED_UNICODE); ?>;

  const posBody = document.getElementById('posBody');
  const sumEl = document.getElementById('summe');
  const clientSelect = document.getElementById('client_id');
  const newClientBox = document.getElementById('newClientBox');
  const toggleNewClient = document.getElementById('toggleNewClient');

  function formatMoney(n){
    const x = Number(n||0);
    return x.toFixed(2).replace('.', ',') + ' €';
  }

  function recalcRow(tr){
    const qty = parseFloat(tr.querySelector('.menge').value || '0');
    const price = parseFloat(tr.querySelector('.preis').value || '0');
    const total = qty * price;
    tr.querySelector('.zeilensumme').textContent = (total||0).toFixed(2).replace('.', ',');
    return total;
  }

  function recalcTotal(){
    let total = 0;
    posBody.querySelectorAll('tr').forEach(tr => { total += recalcRow(tr); });
    sumEl.textContent = formatMoney(total);
  }

  function productOptionsHTML(){
    let html = '<option value="">— Produkt wählen —</option>';
    for (const p of products){
      const price = (p.preis==null?0:Number(p.preis));
      html += `<option value="${String(p.id)}" data-price="${price}">${escapeHtml(p.name||('Produkt #'+p.id))}</option>`;
    }
    return html;
  }

  function addRow(){
    const tr = document.createElement('tr');
    tr.innerHTML = `
      <td>
        <select name="product_id[]" class="form-select product">
          ${productOptionsHTML()}
        </select>
      </td>
      <td>
        <input name="menge[]" type="number" min="0" step="0.01" class="form-control menge" value="1">
      </td>
      <td>
        <input name="preis[]" type="number" min="0" step="0.01" class="form-control preis" value="0.00">
      </td>
      <td class="text-end align-middle"><span class="zeilensumme">0,00</span> €</td>
      <td><button type="button" class="btn btn-sm btn-danger btn-remove"><i class="bi bi-x"></i></button></td>
    `;
    posBody.appendChild(tr);
  }

  function escapeHtml(s){
    if (s==null) return '';
    return String(s).replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;','\'':'&#39;'}[c]));
  }

  // Initial one row
  addRow();
  recalcTotal();

  document.getElementById('btnAddRow').addEventListener('click', addRow);

  posBody.addEventListener('change', e => {
    const t = e.target;
    const tr = t.closest('tr');
    if (t.classList.contains('product')){
      const sel = t.options[t.selectedIndex];
      const price = parseFloat(sel.getAttribute('data-price') || '0');
      tr.querySelector('.preis').value = price.toFixed(2);
      recalcRow(tr); recalcTotal();
    }
  });
  posBody.addEventListener('input', e => {
    const t = e.target;
    if (t.classList.contains('menge') || t.classList.contains('preis')){
      const tr = t.closest('tr');
      recalcRow(tr); recalcTotal();
    }
  });
  posBody.addEventListener('click', e => {
    if (e.target.closest('.btn-remove')){
      e.preventDefault();
      const tr = e.target.closest('tr');
      tr.remove(); recalcTotal();
    }
  });

  toggleNewClient.addEventListener('click', function(){
    const visible = newClientBox.style.display !== 'none';
    newClientBox.style.display = visible ? 'none' : '';
    if (!visible){ clientSelect.value = ''; }
  });

  document.getElementById('angebotForm').addEventListener('submit', async function(ev){
    ev.preventDefault();
    // Validate at least one position with a product
    const rows = Array.from(posBody.querySelectorAll('tr'));
    if (!rows.length){ alert('Bitte mindestens eine Position hinzufügen.'); return; }
    const hasProduct = rows.some(tr => (tr.querySelector('.product').value||'') !== '');
    if (!hasProduct){ alert('Bitte ein Produkt auswählen.'); return; }

    const fd = new FormData(this);
    try{
        const res = await fetch('/pages/angebot_speichern.php', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: fd
        });

        const text = await res.text();   // ← always safe
        let json;

        try {
            json = JSON.parse(text);
        } catch (e) {
            console.error('SERVER RESPONSE:', text);
            alert('Serverfehler – siehe Konsole');
            return;
        }

        if (json && json.success){
        alert('Angebot gespeichert.');
        if (json.pdf_path){ window.open(json.pdf_path, '_blank'); }
      } else {
        alert((json && json.error) ? json.error : 'Fehler beim Speichern.');
      }
    } catch (e){
      alert('Fehler: ' + (e && e.message ? e.message : e));
    }
  });
})();
</script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>