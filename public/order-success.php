<?php 
session_start();
include __DIR__ . '/../includes/header.php'; 

$order_number = isset($_SESSION['last_order']) ? $_SESSION['last_order'] : 'DEMO-123';
?>

<div class="container py-5 text-center">
    <div class="mb-4">
        <i class="bi bi-check-circle-fill text-success" style="font-size: 5rem;"></i>
    </div>
    <h1 class="display-4 fw-bold mb-3">Vielen Dank für Ihre Bestellung!</h1>
    <p class="lead mb-4">Ihre Bestellung <strong><?php echo htmlspecialchars($order_number); ?></strong> wurde erfolgreich entgegengenommen.</p>
    <p class="text-muted mb-5">Wir haben Ihnen eine Bestätigungs-E-Mail an Ihre Adresse gesendet. Sobald Ihre Artikel versandfertig sind, informieren wir Sie erneut.</p>
    
    <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
        <a href="shop.php" class="btn btn-primary btn-lg px-4 gap-3">Weiter einkaufen</a>
        <button onclick="window.print()" class="btn btn-outline-secondary btn-lg px-4">Seite drucken</button>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
