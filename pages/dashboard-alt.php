<?php
include '../includes/header.php';
require '../config/db.php';

// --- Fetch stats safely ---
$kundenCount    = 0;
$openInvoices   = 0;
$mahnungenCount = 0;
$umsatz         = 0.0;

if (isset($pdo)) {
    $kundenCount    = (int)$pdo->query("SELECT COUNT(*) FROM clients")->fetchColumn();
    $openInvoices   = (int)$pdo->query("SELECT COUNT(*) FROM rechnungen WHERE status='offen'")->fetchColumn();
    $mahnungenCount = (int)$pdo->query("SELECT COUNT(*) FROM mahnungen")->fetchColumn();
    $umsatz         = (float)$pdo->query("SELECT SUM(betrag) FROM rechnungen WHERE status='bezahlt'")->fetchColumn();
}
?>

<h2 class="mb-4">Dashboard</h2>

<div class="row g-3 mb-4">

    <!-- Kunden Card -->
    <div class="col-md-3">
        <div class="card text-white bg-primary h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-people"></i> Kunden</h5>
                <p class="card-text display-6"><?= number_format($kundenCount, 0) ?></p>
            </div>
        </div>
    </div>

    <!-- Offene Rechnungen Card -->
    <div class="col-md-3">
        <div class="card text-white bg-warning h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-file-text"></i> Offene Rechnungen</h5>
                <p class="card-text display-6"><?= number_format($openInvoices, 0) ?></p>
            </div>
        </div>
    </div>

    <!-- Mahnungen Card -->
    <div class="col-md-3">
        <div class="card text-white bg-danger h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-exclamation-triangle"></i> Mahnungen</h5>
                <p class="card-text display-6"><?= number_format($mahnungenCount, 0) ?></p>
            </div>
        </div>
    </div>

    <!-- Umsatz Card -->
    <div class="col-md-3">
        <div class="card text-white bg-success h-100">
            <div class="card-body">
                <h5 class="card-title"><i class="bi bi-currency-euro"></i> Umsatz</h5>
                <p class="card-text display-6"><?= number_format($umsatz, 2) ?> €</p>
            </div>
        </div>
    </div>

</div>

<!-- Charts Section -->
<div class="row g-3">
    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title">Umsatz</h5>
                <canvas id="chartUmsatz" height="150"></canvas>
            </div>
        </div>
    </div>

    <div class="col-md-6">
        <div class="card h-100">
            <div class="card-body">
                <h5 class="card-title">Mahnungen</h5>
                <canvas id="chartMahnungen" height="150"></canvas>
            </div>
        </div>
    </div>
</div>

<script src="../assets/js/dashboard.js"></script>

<?php include '../includes/footer.php'; ?>
