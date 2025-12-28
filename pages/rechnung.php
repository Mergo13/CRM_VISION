<?php
// pages/rechnung.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/header.php';
try {
    require '../config/db.php';
} catch (Throwable $e) {
    $db_error = $e->getMessage();
}

// Prepare defaults in case DB is unavailable
$selectedClient = null;
$clients = [];
$products = [];

if (!isset($db_error) && isset($pdo)) {
    // Load optional client preselection
    if (isset($_GET['client_id']) && is_numeric($_GET['client_id'])) {
        try {
            $stmt = $pdo->prepare("SELECT * FROM clients WHERE id = ?");
            $stmt->execute([$_GET['client_id']]);
            $selectedClient = $stmt->fetch(PDO::FETCH_ASSOC);
        } catch (Throwable $e) {
            $selectedClient = null;
        }
    }

    // Clients for select
    try {
        $clients = $pdo->query("SELECT id, firma, name FROM clients ORDER BY firma , name ASC")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) { $clients = []; }

    // Products (price from product_preise if available)
    // Products (price from product_preise if available)
// Products with Staffelpreise:
// - Wenn es eine Staffel mit Menge = 1 gibt → diesen Preis verwenden
// - Sonst den Preis der kleinsten Staffelmenge
// - Sonst p.preis (Basispreis aus produkte)
// - Sonst 0
    // Products (price from product_preise if available)
    try {
        $products = $pdo->query("
            SELECT p.id,
                   p.name,
                   COALESCE(
                       p.preis,
                       (SELECT pp.preis
                        FROM produkt_preise pp
                        WHERE pp.produkt_id = p.id
                        ORDER BY pp.menge ASC
                        LIMIT 1)
                   ) AS preis
            FROM produkte p
            ORDER BY p.name ASC
        ")->fetchAll(PDO::FETCH_ASSOC);
    } catch (Throwable $e) {
        $products = [];
    }

    // ✅ NEU: alle Staffelpreise laden
    $priceTiers = [];
    try {
        $stmt = $pdo->query("
            SELECT produkt_id, menge, preis
            FROM produkt_preise
            ORDER BY produkt_id ASC, menge ASC
        ");
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        foreach ($rows as $r) {
            $pid = (int)$r['produkt_id'];
            if (!isset($priceTiers[$pid])) {
                $priceTiers[$pid] = [];
            }
            $priceTiers[$pid][] = [
                'qty'   => (int)$r['menge'],
                'price' => (float)$r['preis'],
            ];
        }
    } catch (Throwable $e) {
        $priceTiers = [];
    }

 // if (!isset($db_error) && isset($pdo))


} // <-- this line was missing


// Hint for today's number (server-side hint only; server is authoritative)
$today = date('Y-m-d');
$countToday = 0;
if (!isset($db_error) && isset($pdo)) {
    try {
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM rechnungen WHERE datum = ?");
        $stmt->execute([$today]);
        $countToday = (int)$stmt->fetchColumn();
    } catch (Throwable $e) {
        $countToday = 0;
    }
}
$nextSeq = $countToday + 1;
$defaultRechnungsnummer = 'R-' . date('dm', strtotime($today)) . '-' . str_pad((string)$nextSeq, 4, '0', STR_PAD_LEFT);
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Neue Rechnung erstellen</h2>
        <a href="rechnung.php" class="btn btn-secondary"><i class="bi bi-arrow-left"></i> Zurück</a>
    </div>

    <?php if (isset($db_error)): ?>
        <div class="alert alert-danger">Datenbankfehler: <?= htmlspecialchars($db_error) ?>. Bitte prüfen Sie config/app-config.php und Ihre MySQL-Verbindung.</div>
    <?php endif; ?>

    <div id="saveResult"></div>

    <form id="invoiceForm" action="rechnung_speichern.php" method="POST" class="mb-5" <?= isset($db_error) ? 'data-db-error="1"' : '' ?>>
        <!-- Client -->
        <div class="card mb-4">
            <div class="card-header bg-light"><strong>Kundendaten</strong></div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label">Kundenauswahl</label>
                    <select id="kunde_option" class="form-select" onchange="toggleClientFields(this.value)">
                        <option value="select" selected>Vorhandenen Kunden auswählen</option>
                        <option value="new">Neuen Kunden manuell eingeben</option>
                    </select>
                </div>

                <div id="existing-client" class="mb-3">
                    <label class="form-label">Kunde auswählen</label>
                    <select name="client_id" class="form-select">
                        <option value="">-- Bitte wählen --</option>
                        <?php foreach ($clients as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= ($selectedClient && $selectedClient['id']==$c['id'])?'selected':'' ?>>
                                <?= htmlspecialchars($c['firma'] ?: $c['name']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div id="new-client" class="row g-3" style="display:none;">
                    <div class="col-md-6"><input type="text" name="firma" class="form-control" placeholder="Firma"></div>
                    <div class="col-md-6"><input type="text" name="name" class="form-control" placeholder="Name"></div>
                    <div class="col-md-6"><input type="email" name="email" class="form-control" placeholder="E-Mail"></div>
                    <div class="col-md-6"><input type="text" name="telefon" class="form-control" placeholder="Telefon"></div>
                    <div class="col-md-12"><input type="text" name="adresse" class="form-control" placeholder="Adresse"></div>
                    <div class="col-md-4"><input type="text" name="plz" class="form-control" placeholder="PLZ"></div>
                    <div class="col-md-4"><input type="text" name="ort" class="form-control" placeholder="Ort"></div>
                    <div class="col-md-4"><input type="text" name="atu" class="form-control" placeholder="ATU"></div>
                </div>
            </div>
        </div>

        <!-- Invoice details -->
        <div class="card mb-4">
            <div class="card-header bg-light"><strong>Rechnungsdetails</strong></div>
            <div class="card-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Rechnungsnummer (automatisch)</label>
                    <input type="text" name="rechnungsnummer" class="form-control" value="<?= htmlspecialchars($defaultRechnungsnummer) ?>" >
                </div>
                <div class="col-md-6">
                    <label class="form-label">Datum</label>
                    <input type="date" id="datumField" name="datum" class="form-control" value="<?= date('Y-m-d') ?>">
                </div>
            </div>
        </div>

        <!-- Products -->
        <div class="card mb-4">
            <div class="card-header bg-light d-flex justify-content-between align-items-center">
                <strong>Produkte</strong>
                <button type="button" class="btn btn-sm btn-success" onclick="addProductRow()">+ Produkt</button>
            </div>
            <div class="card-body">
                <table class="table table-bordered align-middle" id="productTable">
                    <thead>
                    <tr><th>Produkt</th><th style="width:100px">Menge</th><th style="width:140px">Einzelpreis (€)</th><th style="width:140px">Gesamt (€)</th><th style="width:80px">Aktion</th></tr>
                    </thead>
                    <tbody id="productRows"></tbody>
                </table>
                <div class="text-end"><strong>Gesamtsumme: € <span id="totalAmount">0.00</span></strong></div>
            </div>
        </div>

        <!-- Status -->
        <div class="mb-3">
            <select name="status" class="form-select w-25">
                <option value="offen">Offen</option>
                <option value="bezahlt">Bezahlt</option>
            </select>
        </div>

        <!-- Option: QR-Code einfügen -->
        <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="includeQr" name="include_qr" value="1" checked>
            <label class="form-check-label" for="includeQr">QR-Code in PDF einfügen</label>
        </div>

        <button type="submit" class="btn btn-primary">💾 Rechnung speichern</button>
    </form>
</div>




<script>
    function toggleClientFields(option) {
        document.getElementById('new-client').style.display = option==='new' ? 'flex' : 'none';
        document.getElementById('existing-client').style.display = option==='new' ? 'none' : 'block';
    }

    const products = <?= json_encode($products, JSON_UNESCAPED_UNICODE) ?>;
    const priceTiers = <?= json_encode($priceTiers) ?>;


    // Staffelpreis ermitteln: höchste Staffelmenge <= qty
    function getTierPrice(productId, qty) {
        qty = parseFloat(qty) || 0;
        const tiers = priceTiers[productId] || [];
        let price = null;

        for (let i = 0; i < tiers.length; i++) {
            if (qty >= tiers[i].qty) {
                // dieser Staffelpreis gilt für diese Menge
                price = tiers[i].price;
            } else {
                // da nach menge ASC sortiert ist, können wir abbrechen
                break;
            }
        }

        if (price === null) {
            // Fallback: Basispreis aus products[]
            const p = products.find(p => String(p.id) === String(productId));
            if (p && p.preis != null) {
                return parseFloat(p.preis) || 0;
            }
            return 0;
        }

        return price;
    }



    function addProductRow() {
        const tbody = document.getElementById('productRows');
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>
                <select name="product_id[]" class="form-select mb-2" onchange="updatePrice(this)">
                    <option value="">-- Produkt wählen --</option>
                    <option value="manual">Manuell eingeben</option>
                    ${products.map(p => `<option value="${p.id}" data-price="${p.preis || 0}">${p.name}</option>`).join('')}

                </select>
                <input type="text" name="product_manual[]" class="form-control mb-2" placeholder="Produkt manuell eingeben" style="display:none">
                <textarea name="product_desc[]" class="form-control" placeholder="Produktbeschreibung (optional)" style="display:none"></textarea>
            </td>
            <td><input type="number" name="menge[]" class="form-control" min="1" value="1" onchange="calculateRowTotal(this)"></td>
            <td><input type="number" name="preis[]" class="form-control" step="0.01" onchange="calculateRowTotal(this)"></td>
            <td><input type="text" name="gesamt[]" class="form-control total-field" readonly></td>
            <td><button type="button" class="btn btn-sm btn-danger" onclick="removeRow(this)">✖</button></td>
        `;
        tbody.appendChild(row);
    }

    function updatePrice(select) {
        const row = select.closest('tr');
        const manualInput = row.querySelector('input[name="product_manual[]"]');
        const descInput = row.querySelector('textarea[name="product_desc[]"]');
        const priceInput = row.querySelector('input[name="preis[]"]');
        const qtyInput = row.querySelector('input[name="menge[]"]');

        if (select.value === 'manual') {
            manualInput.style.display = 'block';
            descInput.style.display = 'block';
            priceInput.value = '0';
            priceInput.readOnly = false;
        } else {
            manualInput.style.display = 'none';
            descInput.style.display = 'none';
            priceInput.readOnly = true;

            const productId = select.value;
            const qty = parseFloat(qtyInput.value) || 1;

            // ✅ Staffelpreis für aktuelle Menge holen
            const tierPrice = getTierPrice(productId, qty);
            priceInput.value = tierPrice.toFixed(2);
        }
        calculateRowTotal(priceInput);
    }


    function calculateRowTotal(input) {
        const row = input.closest('tr');
        const qtyInput = row.querySelector('input[name="menge[]"]');
        const priceInput = row.querySelector('input[name="preis[]"]');
        const select = row.querySelector('select[name="product_id[]"]');

        const qty = parseFloat(qtyInput.value) || 0;

        // ✅ Nur bei echten Produkten (nicht "manual") Staffel anwenden
        if (select && select.value && select.value !== 'manual') {
            const productId = select.value;
            const tierPrice = getTierPrice(productId, qty);
            priceInput.value = tierPrice.toFixed(2);
        }

        const price = parseFloat(priceInput.value) || 0;
        row.querySelector('input[name="gesamt[]"]').value = (qty * price).toFixed(2);
        updateTotalSum();
    }


    function updateTotalSum() {
        let total = 0;
        document.querySelectorAll('.total-field').forEach(el => total += parseFloat(el.value)||0);
        document.getElementById('totalAmount').textContent = total.toFixed(2);
    }

    function removeRow(btn) { btn.closest('tr').remove(); updateTotalSum(); }

    // ---------- AJAX submit & inline preview ----------
    document.addEventListener('DOMContentLoaded', function() {
        // Füge initial eine Produktzeile hinzu
        try { addProductRow(); } catch (e) {}

        const form = document.getElementById('invoiceForm');
        const saveResult = document.getElementById('saveResult');
        const submitBtn = form.querySelector('button[type="submit"]');

        form.addEventListener('submit', async function(e) {
            e.preventDefault();
            saveResult.innerHTML = '';
            submitBtn.disabled = true;
            const origText = submitBtn.innerHTML;
            submitBtn.innerHTML = 'Speichere…';

            try {
                const formData = new FormData(form);
                // AJAX request
                const res = await fetch(form.action, {
                    method: form.method,
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                    credentials: 'same-origin'
                });

                const ct = res.headers.get('content-type') || '';
                if (ct.indexOf('application/json') !== -1) {
                    const data = await res.json();
                    if (data.success) {
                        const alert = document.createElement('div');
                        alert.className = 'alert alert-success d-flex justify-content-between align-items-center';
                        alert.innerHTML = `✅ Rechnung gespeichert!`;

                        const controls = document.createElement('div');

                        const openBtn = document.createElement('a');
                        openBtn.className = 'btn btn-sm btn-primary ms-2';
                        openBtn.href = data.pdf_path;
                        openBtn.target = '_blank';
                        openBtn.textContent = '📄 PDF in neuem Tab öffnen';
                        controls.appendChild(openBtn);

                        const toggleBtn = document.createElement('button');
                        toggleBtn.type = 'button';
                        toggleBtn.className = 'btn btn-sm btn-secondary ms-2';
                        toggleBtn.textContent = 'Vorschau anzeigen';
                        controls.appendChild(toggleBtn);

                        alert.appendChild(controls);
                        saveResult.appendChild(alert);

                        const iframeWrap = document.createElement('div');
                        iframeWrap.style.marginTop = '12px';
                        iframeWrap.style.display = 'none';
                        iframeWrap.id = 'pdfIframeWrap';
                        iframeWrap.innerHTML = `<iframe src="${data.pdf_path}" style="width:100%;height:800px;border:1px solid #ddd"></iframe>`;
                        saveResult.appendChild(iframeWrap);

                        toggleBtn.addEventListener('click', () => {
                            iframeWrap.style.display = iframeWrap.style.display === 'none' ? 'block' : 'none';
                            if (iframeWrap.style.display === 'block') iframeWrap.scrollIntoView({behavior:'smooth', block:'start'});
                        });
                    } else {
                        const err = document.createElement('div');
                        err.className = 'alert alert-danger';
                        err.textContent = data.error || 'Fehler beim Speichern.';
                        saveResult.appendChild(err);
                    }
                } else {
                    const txt = await res.text();
                    console.error('Non-JSON response:', txt);
                    const warn = document.createElement('div');
                    warn.className = 'alert alert-warning';
                    warn.textContent = 'Serverantwort kein JSON — siehe Konsole.';
                    saveResult.appendChild(warn);
                }
            } catch (err) {
                console.error(err);
                const errNode = document.createElement('div');
                errNode.className = 'alert alert-danger';
                errNode.textContent = 'Fehler beim Speichern: ' + (err.message || err);
                saveResult.appendChild(errNode);
            } finally {
                submitBtn.disabled = false;
                submitBtn.innerHTML = origText;
            }
        });
    });
</script>

<?php include '../includes/footer.php'; ?>
