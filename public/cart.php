<?php 
session_start();
require_once __DIR__ . '/../config/database.php';
include __DIR__ . '/../includes/header.php'; 

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
$total = 0;
?>

<div class="container py-5">
    <h1 class="mb-4">Ihr Warenkorb</h1>

    <?php if (empty($cart)): ?>
        <div class="alert alert-info">
            Ihr Warenkorb ist leer. <a href="shop.php">Jetzt stöbern!</a>
        </div>
    <?php else: ?>
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>Produkt</th>
                                    <th>Preis</th>
                                    <th>Anzahl</th>
                                    <th>Gesamt</th>
                                    <th></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($cart as $item): 
                                    $price = isset($item['price']) ? (float)$item['price'] : 0.0;
                                    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                                    $item_total = $price * $quantity;
                                    $total += $item_total;
                                    
                                    $product_type = isset($item['product_type']) ? (string)$item['product_type'] : 'Unbekannt';
                                    $model = isset($item['model']) ? (string)$item['model'] : 'Standard';
                                    $item_id = isset($item['id']) ? (string)$item['id'] : '';
                                ?>
                                    <tr>
                                        <td>
                                            <div class="d-flex align-items-center">
                                                <?php if (isset($item['design_file']) && $item['design_file']): ?>
                                                    <img src="uploads/designs/<?php echo htmlspecialchars((string)$item['design_file']); ?>" class="rounded border me-3" style="width: 60px; height: 60px; object-fit: cover;">
                                                <?php endif; ?>
                                                <div>
                                                    <h6 class="mb-0"><?php echo ucfirst(htmlspecialchars($product_type)); ?></h6>
                                                    <small class="text-muted">Modell: <?php echo htmlspecialchars($model); ?></small>
                                                    <?php if (isset($item['options']['size']) && $item['options']['size']): ?>
                                                        <br><small class="text-muted">Größe: <?php echo strtoupper(htmlspecialchars((string)$item['options']['size'])); ?></small>
                                                    <?php endif; ?>
                                                    <?php if (isset($item['options']['color']) && $item['options']['color']): ?>
                                                        <br><small class="text-muted">Farbe: <?php echo htmlspecialchars((string)$item['options']['color']); ?></small>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </td>
                                        <td><?php echo number_format($price, 2, ',', '.'); ?> €</td>
                                        <td style="width: 120px;">
                                            <input type="number" class="form-control form-control-sm" value="<?php echo $quantity; ?>" min="1" onchange="updateQuantity('<?php echo htmlspecialchars($item_id); ?>', this.value)">
                                        </td>
                                        <td class="fw-bold"><?php echo number_format($item_total, 2, ',', '.'); ?> €</td>
                                        <td class="text-end">
                                            <button class="btn btn-sm btn-outline-danger" onclick="removeFromCart('<?php echo htmlspecialchars($item_id); ?>')">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
            
            <div class="col-lg-4">
                <div class="card shadow-sm sticky-top" style="top: 2rem;">
                    <div class="card-body">
                        <h5 class="card-title mb-4">Zusammenfassung</h5>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Zwischensumme</span>
                            <span><?php echo number_format($total, 2, ',', '.'); ?> €</span>
                        </div>
                        <div class="d-flex justify-content-between mb-2">
                            <span>Versand</span>
                            <span class="text-success">Kostenlos</span>
                        </div>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold h5">Gesamtbetrag</span>
                            <span class="fw-bold h5"><?php echo number_format($total, 2, ',', '.'); ?> €</span>
                        </div>
                        <div class="d-grid gap-2">
                            <a href="checkout.php" class="btn btn-primary btn-lg">Zur Kasse gehen</a>
                            <a href="shop.php" class="btn btn-link btn-sm">Weiter einkaufen</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
