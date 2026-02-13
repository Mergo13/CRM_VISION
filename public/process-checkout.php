<?php
session_start();
require_once __DIR__ . '/../config/database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: checkout.php');
    exit;
}

$db = get_db_connection();
if (!$db) {
    die("Datenbankverbindung fehlgeschlagen.");
}

$cart = isset($_SESSION['cart']) ? $_SESSION['cart'] : [];
if (empty($cart)) {
    header('Location: cart.php');
    exit;
}

// 1. Calculate total
$total = 0;
foreach ($cart as $item) {
    $price = isset($item['price']) ? (float)$item['price'] : 0.0;
    $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
    $total += $price * $quantity;
}

try {
    $db->beginTransaction();

    // 2. Create or update customer (Guest checkout logic)
    $stmt = $db->prepare("INSERT INTO customers (first_name, last_name, email) VALUES (?, ?, ?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)");
    $stmt->execute([$_POST['first_name'], $_POST['last_name'], $_POST['email']]);
    $customer_id = $db->lastInsertId();

    // 3. Save address
    $stmt = $db->prepare("INSERT INTO addresses (customer_id, address_line1, city, postal_code, country) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$customer_id, $_POST['address'], $_POST['city'], $_POST['zip'], 'Germany']);

    // 4. Create Order
    $order_number = 'ORD-' . strtoupper(uniqid('', true));
    $stmt = $db->prepare("INSERT INTO orders (customer_id, order_number, total_amount, payment_method, status) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$customer_id, $order_number, $total, $_POST['payment_method'], 'pending']);
    $order_id = $db->lastInsertId();

    // 5. Save Order Items
    $stmt = $db->prepare("INSERT INTO order_items (order_id, product_name, quantity, price, design_file, customization_data) VALUES (?, ?, ?, ?, ?, ?)");
    foreach ($cart as $item) {
        $product_type = isset($item['product_type']) ? (string)$item['product_type'] : 'unbekannt';
        $model = isset($item['model']) ? (string)$item['model'] : 'standard';
        $quantity = isset($item['quantity']) ? (int)$item['quantity'] : 0;
        $price = isset($item['price']) ? (float)$item['price'] : 0.0;
        $design_file = isset($item['design_file']) ? (string)$item['design_file'] : null;
        $options = isset($item['options']) ? $item['options'] : [];

        $stmt->execute([
            $order_id,
            ucfirst($product_type) . ' (' . $model . ')',
            $quantity,
            $price,
            $design_file,
            json_encode($options)
        ]);
    }

    $db->commit();

    // 6. Payment Processing Placeholder
    $payment_method = $_POST['payment_method'];
    if ($payment_method === 'paypal') {
        // Redirect to PayPal
    } elseif ($payment_method === 'stripe') {
        // Redirect to Stripe Checkout
    }

    // For demo: Clear cart and show success
    $_SESSION['cart'] = [];
    $_SESSION['last_order'] = $order_number;
    
    header('Location: order-success.php');

} catch (Exception $e) {
    $db->rollBack();
    die("Fehler bei der Bestellung: " . $e->getMessage());
}
