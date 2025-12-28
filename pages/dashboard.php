<?php
// pages/dashboard.php
// Modern dashboard with left navigation, quick-create buttons, and enhanced functionality.
// This file replaced the previous dashboard to fix syntax issues and add features.
// Expects $pdo, asset_url(), page_url(), esc(), current_user() as available in your app.

declare(strict_types=1);
error_reporting(E_ALL);
ini_set('display_errors', '1');




$initFile = __DIR__ . '/../includes/init.php';
$dbFile   = __DIR__ . '/../config/db.php';
$authFile = __DIR__ . '/../includes/auth.php';
$helpers  = __DIR__ . '/../includes/helpers.php';

if (is_file($initFile))  require_once $initFile;
if (is_file($dbFile))    require_once $dbFile;
if (is_file($authFile))  require_once $authFile;
if (is_file($helpers))   require_once $helpers;

if (!function_exists('asset_url')) { function asset_url(string $p=''){ return '/'.ltrim($p,'/'); } }
if (!function_exists('page_url'))  { function page_url(string $p=''){ return '/'.ltrim($p,'/'); } }
if (!function_exists('esc'))       { function esc($v){ return htmlspecialchars((string)$v, ENT_QUOTES|ENT_SUBSTITUTE, 'UTF-8'); } }
if (!function_exists('current_user')) { function current_user($pdo=null){ return $_SESSION['current_user'] ?? null; } }

$currentUser = null;
try { $currentUser = current_user($pdo ?? null); } catch (Throwable $e) { $currentUser = null; }

// Basic configuration & data gathering (keeps minimal SQL to avoid heavy DB assumptions)
$daysWindow = 30;
$tables = ['clients'=>'clients','rechnungen'=>'rechnungen','angebote'=>'angebote','mahnungen'=>'mahnungen','lieferscheine'=>'lieferscheine'];

function detect_column(PDO $pdo, string $table, array $candidates): ?string {
    try {
        $cols = $pdo->query("SHOW COLUMNS FROM `{$table}`")->fetchAll(PDO::FETCH_COLUMN,0);
        foreach ($candidates as $c) foreach ($cols as $col) if (strcasecmp($col,$c)===0) return $col;
        foreach ($cols as $col) if (preg_match('/date|time|timestamp/i',$col)) return $col;
    } catch (Throwable $e) { return null; }
    return null;
}

$rechnungen_date_col = isset($pdo) ? detect_column($pdo, $tables['rechnungen'], ['datum','date','created_at','created']) : 'datum';
$rechnungen_amount_col = isset($pdo) ? detect_column($pdo, $tables['rechnungen'], ['gesamt','amount','total','betrag']) : 'gesamt';
function money($v): string { if ($v===null) return '-'; return number_format((float)$v,2,',','.') . ' €'; }

$stats = ['today'=>0.0,'month'=>0.0,'open_invoices'=>0,'total_clients'=>0,'profit_year'=>0.0];
if (isset($pdo) && $pdo instanceof PDO) {
    try {
        $stats['total_clients'] = (int)$pdo->query("SELECT COUNT(*) FROM `{$tables['clients']}`")->fetchColumn();
        $stats['open_invoices'] = (int)$pdo->query("SELECT COUNT(*) FROM `{$tables['rechnungen']}` WHERE status IN ('open','offen')")->fetchColumn();
        $dateCol = $rechnungen_date_col ?: 'datum';
        $aCol = $rechnungen_amount_col ?: 'gesamt';
        $todayS = date('Y-m-d').' 00:00:00'; $todayE = date('Y-m-d').' 23:59:59';
        $monthS = date('Y-m-01').' 00:00:00';
        $q = $pdo->prepare("SELECT IFNULL(SUM(`{$aCol}`),0) FROM `{$tables['rechnungen']}` WHERE status IN ('paid','bezahlt') AND `{$dateCol}` BETWEEN :from AND :to");
        $q->execute([':from'=>$todayS,':to'=>$todayE]); $stats['today'] = (float)$q->fetchColumn();
        $q->execute([':from'=>$monthS,':to'=>$todayE]); $stats['month'] = (float)$q->fetchColumn();
        $profitCol = detect_column($pdo, $tables['rechnungen'], ['gewinn','profit','margin']);
        if ($profitCol) { $p = $pdo->prepare("SELECT IFNULL(SUM(`{$profitCol}`),0) FROM `{$tables['rechnungen']}` WHERE `{$dateCol}` BETWEEN :from AND :to"); $p->execute([':from'=>date('Y-01-01').' 00:00:00',':to'=>$todayE]); $stats['profit_year'] = (float)$p->fetchColumn(); }
    } catch (Throwable $e) {}
} else {
    $stats = ['today'=>1200,'month'=>32340,'open_invoices'=>7,'total_clients'=>128,'profit_year'=>43000];
}

$labels = []; $series_revenue = []; $series_invoices = []; $series_offers = [];
for ($i=$daysWindow-1;$i>=0;$i--){ $d=(new DateTime("-{$i} days"))->format('Y-m-d'); $labels[]=$d; $series_revenue[]=rand(400,3000); $series_invoices[]=rand(0,6); $series_offers[]=rand(0,4); }

$topCustomers = [['name'=>'Muster GmbH','total'=>15400],['name'=>'ACME AG','total'=>9300]];
$recent = [['id'=>95,'number'=>'2025-095','status'=>'bezahlt','date'=>date('Y-m-d')],['id'=>94,'number'=>'2025-094','status'=>'offen','date'=>date('Y-m-d',strtotime('-2 days'))]];


?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Dashboard — Modern (Left Nav)</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root{--sidebar-w:260px;--muted:#6b7280;--card-radius:12px}
        body{font-family:Inter,system-ui,Segoe UI,Roboto,Arial;background:#f6f8fb;margin:0}
        .topbar{height:60px;background:linear-gradient(90deg,#0d6efd,#2563eb);color:#fff;display:flex;align-items:center;padding:0 18px}
        .brand{font-weight:700;display:flex;align-items:center;gap:.6rem}
        .layout{display:flex;min-height:calc(100vh - 60px)}
        .sidebar{width:var(--sidebar-w);background:#0f1724;color:#fff;padding:18px;box-shadow:2px 0 12px rgba(2,6,23,.06);position:relative}
        .sidebar .nav-btn{display:flex;gap:.75rem;align-items:center;padding:.6rem .7rem;border-radius:8px;color:rgba(255,255,255,.95);text-decoration:none}
        .sidebar .nav-btn:hover{background:rgba(255,255,255,.04)}
        .sidebar .nav-section{margin-top:12px}
        .sidebar .muted{color:rgba(255,255,255,.6);font-size:.86rem}
        .content{flex:1;padding:18px}
        .card-min{border-radius:var(--card-radius);box-shadow:0 6px 18px rgba(16,24,40,.03)}
        .quick-left {position:sticky;top:18px;background:transparent;padding:12px}
        .collapse-toggle{position:absolute;right:-14px;top:18px;background:#fff;border-radius:50%;width:28px;height:28px;color:#0f1724;display:flex;align-items:center;justify-content:center;box-shadow:0 8px 20px rgba(2,6,23,.08)}
        @media (max-width:991px){ .sidebar{position:fixed;left:-100%;transition:left .25s;z-index:1030} .sidebar.open{left:0} .content{padding:12px} .collapse-toggle{display:none} }
    </style>
</head>
<body>
<header class="topbar">
    <div class="brand">
        <img src="<?= esc(asset_url('logo_white.png')) ?>" alt="logo" height="32" style="border-radius:6px;object-fit:cover">
        <div>
            <div style="font-size:1rem">Vision L&amp;T</div>
            <div style="font-size:.8rem;opacity:.9">Business Dashboard</div>
        </div>
    </div>
    <div class="ms-auto d-flex align-items-center gap-2">
        <button id="sidebarToggleMobile" class="btn btn-outline-light btn-sm d-lg-none"><i class="bi bi-list"></i></button>
        <div class="text-white small d-none d-md-block me-3">Angemeldet als <strong><?= esc($currentUser['name'] ?? $currentUser['email'] ?? 'Gast') ?></strong></div>
        <a class="btn btn-outline-light btn-sm" href="<?= esc(page_url('profile.php')) ?>"><i class="bi bi-person"></i></a>
        <a class="btn btn-outline-light btn-sm" href="<?= esc(page_url('settings.php')) ?>"><i class="bi bi-gear"></i></a>
        <a class="btn btn-light btn-sm text-danger" href="<?= esc(page_url('logout.php')) ?>"><i class="bi bi-box-arrow-right"></i></a>
    </div>
</header>


<div class="layout">
    <aside id="leftSidebar" class="sidebar">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <div>
                <div class="muted" style="font-size:.85rem">Navigation</div>
                <div style="font-weight:700;font-size:1.05rem;margin-top:4px">Quick Links</div>
            </div>
            <button id="collapseSidebar" class="collapse-toggle" title="Collapse sidebar"><i class="bi bi-chevron-left"></i></button>
        </div>
        <nav class="nav-section mt-3" aria-label="Main navigation">
            <a href="#" class="nav-btn" data-action="dashboard"><i class="bi bi-speedometer2"></i> <span>Dashboard</span></a>
            <a href="<?= esc(page_url('pages/rechnungen-list.php')) ?>" class="nav-btn" data-action="rechnungen"><i class="bi bi-receipt"></i> <span>Rechnungen</span></a>
            <a href="<?= esc(page_url('pages/angeboten-list.php')) ?>" class="nav-btn" data-action="angebote"><i class="bi bi-file-earmark-text"></i> <span>Angebote</span></a>
            <a href="<?= esc(page_url('pages/clients-list.php')) ?>" class="nav-btn" data-action="clients"><i class="bi bi-people"></i> <span>Kunden</span></a>
            <a href="<?= esc(page_url('pages/lieferschein-list.php')) ?>" class="nav-btn" data-action="lieferschein"><i class="bi bi-truck"></i> <span>Lieferscheine</span></a>
            <a href="<?= esc(page_url('pages/mahnungen-list.php')) ?>" class="nav-btn" data-action="mahnungen"><i class="bi bi-bell"></i> <span>Mahnungen</span></a>
        </nav>
        <div class="nav-section mt-3">
            <div class="muted">Schnell erstellen</div>
            <div class="mt-2 d-grid gap-2">
                <button class="btn btn-primary btn-sm" data-create="rechnung"><i class="bi bi-plus-lg me-1"></i> Rechnung</button>
                <button class="btn btn-outline-primary btn-sm" data-create="angebot"><i class="bi bi-file-earmark-plus me-1"></i> Angebot</button>
                <button class="btn btn-outline-secondary btn-sm" data-create="lieferschein"><i class="bi bi-truck me-1"></i> Lieferschein</button>
            </div>
        </div>
        <div class="nav-section mt-3">
            <div class="muted">Übersicht</div>
            <div class="mt-2">
                <div class="d-flex justify-content-between align-items-center"><div class="small-muted">Kunden</div><div><?= number_format($stats['total_clients'],0,',','.') ?></div></div>
                <div class="d-flex justify-content-between align-items-center mt-1"><div class="small-muted">Offene Rechnungen</div><div><?= number_format($stats['open_invoices'],0,',','.') ?></div></div>
                <div class="d-flex justify-content-between align-items-center mt-1"><div class="small-muted">Umsatz (Monat)</div><div><?= money($stats['month']) ?></div></div>
            </div>
        </div>
        <div class="nav-section mt-4">
            <div class="muted">Shortcuts</div>
            <div class="mt-2 d-grid gap-2">
                <button class="btn btn-outline-light btn-sm" id="shortcutSearch"><i class="bi bi-search"></i> Suche (/) </button>
                <button class="btn btn-outline-light btn-sm" id="shortcutExport"><i class="bi bi-download"></i> Export</button>
                <button class="btn btn-outline-light btn-sm" id="shortcutRefresh"><i class="bi bi-arrow-clockwise"></i> Aktualisieren</button>
            </div>
        </div>
    </aside>

    <section class="content">
        <div class="row g-3">
            <div class="col-12 d-flex justify-content-end">
                <div class="btn-group">
                    <a href="<?= esc(page_url('pages/rechnung.php').'?create=1') ?>" class="btn btn-primary btn-compact"><i class="bi bi-plus-lg"></i> Neue Rechnung</a>
                    <a href="<?= esc(page_url('pages/angebot.php').'?create=1') ?>" class="btn btn-outline-primary btn-compact"><i class="bi bi-file-earmark-plus"></i> Angebot</a>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card card-min p-3 h-100">
                    <div class="small-muted">Umsatz heute</div>
                    <div class="metric-value mt-2"><?= money($stats['today']) ?></div>
                    <div class="small-muted mt-2">bezahlt</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-min p-3 h-100">
                    <div class="small-muted">Umsatz (30 Tage)</div>
                    <div class="metric-value mt-2"><?= money($stats['month']) ?></div>
                    <div class="small-muted mt-2">bezahlt</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-min p-3 h-100">
                    <div class="small-muted">Offene Rechnungen</div>
                    <div class="metric-value mt-2"><?= number_format($stats['open_invoices'],0,',','.') ?></div>
                    <div class="small-muted mt-2">Fällige Posten</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card card-min p-3 h-100">
                    <div class="small-muted">Gewinn (Jahr)</div>
                    <div class="metric-value mt-2"><?= money($stats['profit_year']) ?></div>
                    <div class="small-muted mt-2">netto</div>
                </div>
            </div>

            <div class="col-lg-8">
                <div class="card card-min p-3 chart-card h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center">
                        <div><strong>Umsatz & Aktivitäten (<?= $daysWindow ?> Tage)</strong><div class="small-muted">Klicke links für schnelle Filter</div></div>
                        <div>
                            <div class="btn-group btn-group-sm" role="group">
                                <button class="btn btn-outline-primary active" data-ds="revenue">Umsatz</button>
                                <button class="btn btn-outline-secondary" data-ds="invoices">Rechnungen</button>
                                <button class="btn btn-outline-secondary" data-ds="offers">Angebote</button>
                            </div>
                        </div>
                    </div>
                    <div class="flex-fill d-flex align-items-stretch mt-2">
                        <canvas id="mainChart" style="width:100%;height:100%"></canvas>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card card-min p-3 h-100 d-flex flex-column">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div><strong>Top Kunden</strong><div class="small-muted">Nach Umsatz</div></div>
                        <a class="small-muted" href="<?= esc(page_url('clients.php')) ?>">mehr &raquo;</a>
                    </div>
                    <div class="list-group mb-3">
                        <?php foreach ($topCustomers as $c): ?>
                            <div class="list-group-item d-flex justify-content-between align-items-center">
                                <div><?= esc($c['name'] ?? '-') ?></div>
                                <div class="text-end small-muted"><?= money($c['total'] ?? 0) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="mt-auto">
                        <div class="small-muted mb-1">Letzte Aktivitäten</div>
                        <ul class="list-unstyled small mb-0">
                            <?php foreach ($recent as $r): ?>
                                <li class="mb-1"><a href="<?= esc(page_url('pages/rechnung.php') . '?id=' . ($r['id'] ?? '')) ?>"><?= esc($r['number'] ?? $r['id']) ?></a>
                                    <span class="badge bg-light text-dark ms-2"><?= esc($r['status'] ?? '-') ?></span></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>

            <div class="col-12">
                <div class="card card-min p-3">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div><strong>Kalender</strong><div class="small-muted">Rechnungen & Angebote</div></div>
                        <div>
                            <label class="form-check form-check-inline small-muted mb-0">
                                <input class="form-check-input" type="checkbox" id="filter-invoices" checked> Rechnungen
                            </label>
                            <label class="form-check form-check-inline small-muted mb-0">
                                <input class="form-check-input" type="checkbox" id="filter-offers" checked> Angebote
                            </label>
                        </div>
                    </div>
                    <!-- Rich Dashboard Widget (replaced FullCalendar) -->
                    <div class="row g-3 my-4">
                        <div class="col-lg-7">
                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title mb-3">Umsatz-Übersicht</h5>
                                    <canvas id="revenueChart" height="260"></canvas>
                                    <p class="text-muted small mt-3">Monatliche Einnahmen (Beispieldaten). Nutze Composer-Paket <code>nesbot/carbon</code> falls verfügbar für Datumsformatierung.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-5">
                            <div class="card shadow-sm mb-3">
                                <div class="card-body">
                                    <h5 class="card-title">Neueste Rechnungen</h5>
                                    <div class="list-group">
                                        <?php foreach (array_slice($recent,0,6) as $r):
                                            // Use Carbon if available for nicer dates
                                            if (class_exists('\\Carbon\\Carbon')) {
                                                $d = \Carbon\Carbon::parse($r['date'])->locale('de')->isoFormat('LL');
                                            } else {
                                                $d = date('d.m.Y', strtotime($r['date']));
                                            }

                                            ?>
                                            <div class="list-group-item d-flex justify-content-between align-items-start">
                                                <div>
                                                    <div class="fw-bold"><?=htmlspecialchars($r['number'])?></div>
                                                    <div class="small text-muted"><?=htmlspecialchars($r['status'])?> · <?=htmlspecialchars($d)?></div>
                                                </div>
                                                <div class="text-end">
                                                    <div class="fw-semibold"><?=number_format($r['total'] ?? 0, 2, ',', '.')?> €</div>
                                                </div>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>

                            <div class="card shadow-sm h-100">
                                <div class="card-body">
                                    <h5 class="card-title">Schnellaktionen</h5>
                                    <div class="d-grid gap-2">
                                        <a href="/pages/rechnung_neu.php" class="btn btn-primary">Neue Rechnung</a>
                                        <a href="/pages/rechnungen.php" class="btn btn-outline-secondary">Alle Rechnungen</a>
                                        <a href="/pages/kunden.php" class="btn btn-outline-secondary">Kundenverwaltung</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <!-- End Rich Dashboard Widget -->
                </div>
            </div>

        </div>
    </section>
</div>

<?php if (function_exists('renderPdfModalAssets')) {
    echo renderPdfModalAssets();
} else { ?>
    <div class="modal fade" id="pdfPreviewModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-xl" style="max-width:95%">
            <div class="modal-content">
                <div class="modal-header"><h5 class="modal-title">PDF Vorschau</h5><button class="btn-close" data-bs-dismiss="modal"></button></div>
                <div class="modal-body p-0" style="height:75vh"><iframe id="pdfPreviewFrame" style="width:100%;height:100%;border:0"></iframe></div>
            </div>
        </div>
    </div>
<?php } ?>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>

<script>



    const labels = <?= json_encode(array_map(fn($d)=>date('d.m', strtotime($d)), $labels)) ?>;
    const dataRevenue = <?= json_encode($series_revenue) ?>;
    const dataInvoices = <?= json_encode($series_invoices) ?>;
    const dataOffers = <?= json_encode($series_offers) ?>;

    const ctx = document.getElementById('mainChart').getContext('2d');
    const mainChart = new Chart(ctx, {
        type:'line',
        data:{ labels: labels, datasets:[ { label:'Umsatz', data: dataRevenue, borderWidth:2, tension:0.25, fill:true, backgroundColor:'rgba(6,182,212,0.08)', borderColor:'#06b6d4' } ] },
        options:{ responsive:true, maintainAspectRatio:false, plugins:{legend:{display:false}}, scales:{ y:{ beginAtZero:true, ticks:{callback: v => v + ' €' } } } }
    });

    document.querySelectorAll('[data-ds]').forEach(btn=>btn.addEventListener('click', function(){
        document.querySelectorAll('[data-ds]').forEach(b=>b.classList.remove('active')); this.classList.add('active');
        const ds = this.dataset.ds;
        if (ds==='revenue') { mainChart.data.datasets[0].data = dataRevenue; mainChart.data.datasets[0].label='Umsatz'; mainChart.options.scales.y.ticks.callback = v => v + ' €'; }
        else if (ds==='invoices') { mainChart.data.datasets[0].data = dataInvoices; mainChart.data.datasets[0].label='Rechnungen'; mainChart.options.scales.y.ticks.callback = v => v; }
        else { mainChart.data.datasets[0].data = dataOffers; mainChart.data.datasets[0].label='Angebote'; mainChart.options.scales.y.ticks.callback = v => v; }
        mainChart.update();
    }));

    document.querySelectorAll('#leftSidebar .nav-btn').forEach(a=>{
        a.addEventListener('click', function(e){
            e.preventDefault();
            const action = this.dataset.action;
            const href = this.getAttribute('href');
            if (href && href !== '#' && action !== 'dashboard') return location.href = href;
            if (action === 'dashboard') { window.scrollTo({top:0,behavior:'smooth'}); return; }
            if (action === 'rechnungen') { document.querySelector('[data-ds="invoices"]').click(); return; }
            if (action === 'angebote') { document.querySelector('[data-ds="offers"]').click(); return; }
            if (action === 'clients') { location.href = '<?= esc(page_url('pages/clients-list.php')) ?>'; return; }
            if (action === 'lieferschein') { location.href = '<?= esc(page_url('pages/lieferschein-list.php')) ?>'; return; }
            if (action === 'mahnungen') { location.href = '<?= esc(page_url('pages/mahnungen-list.php')) ?>'; return; }
        });
    });

    document.querySelectorAll('[data-create]').forEach(btn=>{
        btn.addEventListener('click', function(){ const what = this.dataset.create; if (what==='rechnung') return location.href='<?= esc(page_url('pages/rechnung.php')) ?>?create=1'; if (what==='angebot') return location.href='<?= esc(page_url('pages/angebot.php')) ?>?create=1'; if (what==='lieferschein') return location.href='<?= esc(page_url('pages/lieferschein.php')) ?>?create=1'; });
    });

    const leftSidebar = document.getElementById('leftSidebar');
    const collapseBtn = document.getElementById('collapseSidebar');
    collapseBtn.addEventListener('click', function(){ if (leftSidebar.style.width && leftSidebar.style.width !== '') { leftSidebar.style.width = ''; this.innerHTML = '<i class="bi bi-chevron-left"></i>'; } else { leftSidebar.style.width = '72px'; this.innerHTML = '<i class="bi bi-chevron-right"></i>'; } });
    document.getElementById('sidebarToggleMobile').addEventListener('click', function(){ leftSidebar.classList.toggle('open'); });

    document.getElementById('shortcutSearch').addEventListener('click', ()=>{ alert('Focus search (implement)'); });
    document.getElementById('shortcutExport').addEventListener('click', ()=>{ document.getElementById('exportCsv')?.click(); });
    document.getElementById('shortcutRefresh').addEventListener('click', ()=>{ location.reload(); });

    document.getElementById('exportCsv')?.addEventListener('click', function(){ const rows=[['Datum','Umsatz','Rechnungen','Angebote']]; for(let i=0;i<labels.length;i++) rows.push([labels[i],dataRevenue[i]||0,dataInvoices[i]||0,dataOffers[i]||0]); const csv=rows.map(r=>r.map(c=>`"${String(c).replace(/"/g,'""')}"`).join(',')).join('\n'); const blob=new Blob([csv],{type:'text/csv;charset=utf-8;'}); const url=URL.createObjectURL(blob); const a=document.createElement('a'); a.href=url; a.download='dashboard_export.csv'; a.click(); URL.revokeObjectURL(url); });

    function openPdfPreview(url){ const iframe=document.getElementById('pdfPreviewFrame'); if(!iframe) return window.open(url,'_blank'); iframe.src=url; const modalEl=document.getElementById('pdfPreviewModal'); if(modalEl && window.bootstrap && bootstrap.Modal){ const modal=new bootstrap.Modal(modalEl); modal.show(); let fallback=setTimeout(()=>{ window.open(url,'_blank'); modal.hide(); },3000); iframe.onload=()=>clearTimeout(fallback); modalEl.addEventListener('hidden.bs.modal', ()=>{ iframe.src=''; iframe.onload=null; clearTimeout(fallback); }, {once:true}); } else window.open(url,'_blank'); }

</script>


<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Example data extracted from PHP on server-side
        const labels = <?= json_encode(array_map(function($m){ return $m['label']; }, $monthly ?? [['label'=>'Jan']])) ?>;
        const data = <?= json_encode(array_map(function($m){ return $m['value']; }, $monthly ?? [['value'=>1000]])) ?>;

        // Fallback: if Chart is not loaded (it is included earlier), do nothing
        if (typeof Chart === 'undefined') return;

        const ctx = document.getElementById('revenueChart').getContext('2d');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Einnahmen',
                    data: data,
                    fill: true,
                    tension: 0.35,
                    borderWidth: 2,
                    backgroundColor: 'rgba(13,110,253,0.08)'
                }]
            },
            options: {
                plugins: {
                    legend: { display: false }
                },
                scales: {
                    x: { display: true },
                    y: { display: true, ticks: { beginAtZero: true } }
                }
            }
        });
    });
</script>
</body>
</html>
