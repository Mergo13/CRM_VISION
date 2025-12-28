<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include '../includes/header.php';
require '../config/db.php';

try {
    $stmt = $pdo->query("SELECT * FROM clients ORDER BY id DESC");
    $clients = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    echo "<div class='alert alert-danger'>Fehler beim Laden der Kunden: " . htmlspecialchars($e->getMessage()) . "</div>";
    $clients = [];
}
?>

<div class="container mt-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h2 class="text-primary">Kundenliste</h2>

        <!-- top button: create a new blank invoice -->
        <a href="rechnung_erstellen.php" class="btn btn-sm btn-success mb-1">
            <i class="bi bi-plus-circle"></i> Neue Rechnung
        </a>
    </div>

    <?php if (count($clients) === 0): ?>
        <div class="alert alert-warning">Keine Kunden gefunden.</div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table table-striped table-hover table-bordered align-middle">
                <thead class="table-light">
                <tr>
                    <th>Kundennummer</th>
                    <th>Firma</th>
                    <th>Name</th>
                    <th>Email</th>
                    <th>Adresse</th>
                    <th>PLZ</th>
                    <th>Ort</th>
                    <th>Telefon</th>
                    <th>ATU</th>
                    <th>Aktionen</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= htmlspecialchars($client['kundennummer']) ?></td>
                        <td><?= htmlspecialchars($client['firma'] ?? '') ?></td>
                        <td><?= htmlspecialchars($client['name']) ?></td>
                        <td><?= htmlspecialchars($client['email']) ?></td>
                        <td><?= htmlspecialchars($client['adresse']) ?></td>
                        <td><?= htmlspecialchars($client['plz']) ?></td>
                        <td><?= htmlspecialchars($client['ort']) ?></td>
                        <td><?= htmlspecialchars($client['telefon']) ?></td>
                        <td><?= htmlspecialchars($client['atu'] ?? '') ?></td>
                        <td class="text-center">
                            <!-- View details (read-only) -->
                            <a href="get_client.php?id=<?= $client['id'] ?>" class="btn btn-sm btn-info mb-1">
                                <i class="bi bi-eye"></i> Details
                            </a>

                            <!-- List invoices for this client -->
                            <a href="rechnungen.php?client_id=<?= $client['id'] ?>" class="btn btn-sm btn-secondary mb-1">
                                <i class="bi bi-file-text"></i> Rechnungen
                            </a>

                            <!-- Create invoice prefilled with this client -->
                            <a href="rechnung.php?client_id=<?= $client['id'] ?>" class="btn btn-sm btn-success mb-1">
                                <i class="bi bi-plus-circle"></i> Rechnung erstellen
                            </a>

                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<style>
    .table th, .table td {
        vertical-align: middle;
    }
    .btn i {
        margin-right: 4px;
    }
    form { margin: 0; } /* keep delete form inline */
</style>

<?php include '../includes/footer.php'; ?>
