<?php
session_start();
require_once __DIR__ . '/../../config/database.php';

// Simple Admin Auth Check (Demo)
if (!isset($_SESSION['admin_id'])) {
    // For demo, if no admin logged in, we check if we should login or redirect
    // header('Location: login.php');
}

$db = get_db_connection();
$stats = [
    'orders' => 0,
    'revenue' => 0,
    'customers' => 0,
    'products' => 0
];

if ($db) {
    $stats['orders'] = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
    $stats['revenue'] = $db->query("SELECT SUM(total_amount) FROM orders")->fetchColumn();
    $stats['customers'] = $db->query("SELECT COUNT(*) FROM customers")->fetchColumn();
    $stats['products'] = $db->query("SELECT COUNT(*) FROM products")->fetchColumn();
    
    $recent_orders = $db->query("SELECT o.*, c.first_name, c.last_name FROM orders o JOIN customers c ON o.customer_id = c.id ORDER BY o.created_at DESC LIMIT 5")->fetchAll();
}

$rel_path = '../';
include __DIR__ . '/../../includes/header.php';
?>

<div class="row">
    <div class="col-md-3">
        <div class="list-group shadow-sm mb-4">
            <a href="index.php" class="list-group-item list-group-item-action active">Dashboard</a>
            <a href="orders.php" class="list-group-item list-group-item-action">Bestellungen</a>
            <a href="products.php" class="list-group-item list-group-item-action">Produkte</a>
            <a href="customers.php" class="list-group-item list-group-item-action">Kunden</a>
            <a href="employees.php" class="list-group-item list-group-item-action">Mitarbeiter</a>
        </div>
    </div>
    
    <div class="col-md-9">
        <h1 class="h2 mb-4">Admin Dashboard</h1>
        
        <div class="row g-4 mb-4">
            <div class="col-md-3">
                <div class="card bg-primary text-white shadow-sm border-0">
                    <div class="card-body">
                        <h6 class="card-title text-uppercase small opacity-75">Bestellungen</h6>
                        <h2 class="mb-0"><?php echo $stats['orders']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-success text-white shadow-sm border-0">
                    <div class="card-body">
                        <h6 class="card-title text-uppercase small opacity-75">Umsatz</h6>
                        <h2 class="mb-0"><?php echo number_format((float)$stats['revenue'], 2, ',', '.'); ?> €</h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-info text-white shadow-sm border-0">
                    <div class="card-body">
                        <h6 class="card-title text-uppercase small opacity-75">Kunden</h6>
                        <h2 class="mb-0"><?php echo $stats['customers']; ?></h2>
                    </div>
                </div>
            </div>
            <div class="col-md-3">
                <div class="card bg-warning text-dark shadow-sm border-0">
                    <div class="card-body">
                        <h6 class="card-title text-uppercase small opacity-75">Produkte</h6>
                        <h2 class="mb-0"><?php echo $stats['products']; ?></h2>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="card shadow-sm border-0 mb-4">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">Letzte Bestellungen</h5>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th>Order #</th>
                            <th>Kunde</th>
                            <th>Betrag</th>
                            <th>Status</th>
                            <th>Datum</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recent_orders)): ?>
                            <tr><td colspan="6" class="text-center py-4">Keine Bestellungen vorhanden.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recent_orders as $order): ?>
                                <tr>
                                    <td class="fw-bold"><?php echo htmlspecialchars($order['order_number']); ?></td>
                                    <td><?php echo htmlspecialchars($order['first_name'] . ' ' . $order['last_name']); ?></td>
                                    <td><?php echo number_format($order['total_amount'], 2, ',', '.'); ?> €</td>
                                    <td>
                                        <span class="badge bg-<?php echo $order['status'] == 'pending' ? 'warning' : 'success'; ?>">
                                            <?php echo ucfirst($order['status']); ?>
                                        </span>
                                    </td>
                                    <td><?php echo date('d.m.Y H:i', strtotime($order['created_at'])); ?></td>
                                    <td class="text-end">
                                        <a href="order-detail.php?id=<?php echo $order['id']; ?>" class="btn btn-sm btn-outline-primary">Details</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
