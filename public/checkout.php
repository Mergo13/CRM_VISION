<?php 
session_start();
require_once __DIR__ . '/../config/database.php';
include __DIR__ . '/../includes/header.php'; 

if (!isset($_SESSION['cart']) || empty($_SESSION['cart'])) {
    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'];
$total = 0;
foreach ($cart as $item) {
    $price = isset($item['price']) ? (float)$item['price'] : 0.0;
    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
    $total += $price * $quantity;
}
?>

<div class="container py-5">
    <h1 class="mb-4">Checkout</h1>
    
    <form action="process-checkout.php" method="POST">
        <div class="row">
            <div class="col-lg-8">
                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Versandinformationen</h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Vorname</label>
                                <input type="text" name="first_name" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Nachname</label>
                                <input type="text" name="last_name" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">E-Mail</label>
                                <input type="email" name="email" class="form-control" required>
                            </div>
                            <div class="col-12">
                                <label class="form-label">Straße & Hausnummer</label>
                                <input type="text" name="address" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">PLZ</label>
                                <input type="text" name="zip" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Stadt</label>
                                <input type="text" name="city" class="form-control" required>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card shadow-sm mb-4">
                    <div class="card-body">
                        <h5 class="card-title mb-3">Zahlungsmethode</h5>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="paypal" value="paypal" checked>
                            <label class="form-check-label" for="paypal">
                                PayPal
                            </label>
                        </div>
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="radio" name="payment_method" id="stripe" value="stripe">
                            <label class="form-check-label" for="stripe">
                                Kreditkarte (Stripe)
                            </label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="payment_method" id="bank" value="bank">
                            <label class="form-check-label" for="bank">
                                Banküberweisung
                            </label>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-lg-4">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h5 class="card-title mb-4">Ihre Bestellung</h5>
                        <?php foreach ($cart as $item): 
                            $price = isset($item['price']) ? (float)$item['price'] : 0.0;
                            $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
                            $product_type = isset($item['product_type']) ? (string)$item['product_type'] : 'unbekannt';
                        ?>
                            <div class="d-flex justify-content-between mb-2">
                                <span><?php echo $quantity; ?>x <?php echo ucfirst(htmlspecialchars($product_type)); ?></span>
                                <span><?php echo number_format($price * $quantity, 2, ',', '.'); ?> €</span>
                            </div>
                        <?php endforeach; ?>
                        <hr>
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fw-bold">Gesamtbetrag</span>
                            <span class="fw-bold h5"><?php echo number_format($total, 2, ',', '.'); ?> €</span>
                        </div>
                        <button type="submit" class="btn btn-success btn-lg w-100">Jetzt zahlungspflichtig bestellen</button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
