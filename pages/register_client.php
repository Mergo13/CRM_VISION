<?php
include '../includes/header.php';
try {
    require '../config/db.php';
} catch (Throwable $e) {
    $db_error = $e->getMessage();
}

error_reporting(E_ALL);
ini_set('display_errors', 1);

if (isset($db_error)) {
    echo "<div class='container mt-4'><div class='alert alert-danger'>Datenbankverbindung fehlgeschlagen. Bitte prüfen Sie die Konfiguration in config/app-config.php. <br><small>" . htmlspecialchars($db_error) . "</small></div></div>";
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $lastId = (int)$pdo->query("SELECT COALESCE(MAX(id),0) FROM clients")->fetchColumn();
        $kundennummer = 'KUND-' . str_pad(($lastId + 1), 4, '0', STR_PAD_LEFT);

        $stmt = $pdo->prepare("
            INSERT INTO clients (
                kundennummer, name, email, adresse, plz, ort, telefon, firma, atu
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)
        ");
        $stmt->execute([
            $kundennummer,
            $_POST['name'] ?? '',
            $_POST['email'] ?? null,
            $_POST['adresse'] ?? null,
            $_POST['plz'] ?? null,
            $_POST['ort'] ?? null,
            $_POST['telefon'] ?? null,
            $_POST['firma'] ?? null,
            $_POST['atu'] ?? null
        ]);

        echo "<div class='alert alert-success shadow-sm mt-3'>✅ Kunde erfolgreich gespeichert! Kundennummer: <strong>" . htmlspecialchars($kundennummer) . "</strong></div>";
    } catch (Throwable $e) {
        echo "<div class='alert alert-danger shadow-sm mt-3'>Fehler beim Speichern des Kunden: " . htmlspecialchars($e->getMessage()) . "</div>";
    }
}
?>

<div class="container mt-4">
    <div class="card shadow-sm p-4">
        <h2 class="mb-4 text-primary">Kunde registrieren</h2>

        <form method="POST" class="row g-3">
            <div class="col-md-6">
                <label class="form-label">Name</label>
                <input type="text" name="name" class="form-control rounded-pill border-primary" placeholder="Max Mustermann" required>
            </div>

            <div class="col-md-6">
                <label class="form-label">Email</label>
                <input type="email" name="email" class="form-control rounded-pill border-primary" placeholder="max@example.com">
            </div>

            <div class="col-md-6">
                <label class="form-label">Adresse</label>
                <input type="text" name="adresse" class="form-control rounded-pill border-primary" placeholder="Musterstraße 1">
            </div>

            <div class="col-md-2">
                <label class="form-label">PLZ</label>
                <input type="text" name="plz" class="form-control rounded-pill border-primary" placeholder="1010">
            </div>

            <div class="col-md-4">
                <label class="form-label">Ort</label>
                <input type="text" name="ort" class="form-control rounded-pill border-primary" placeholder="Wien">
            </div>

            <div class="col-md-6">
                <label class="form-label">Telefon</label>
                <input type="text" name="telefon" class="form-control rounded-pill border-primary" placeholder="+43 660 1234567">
            </div>

            <div class="col-md-6">
                <label class="form-label">Firma</label>
                <input type="text" name="firma" class="form-control rounded-pill border-primary" placeholder="Musterfirma GmbH">
            </div>

            <div class="col-md-6">
                <label class="form-label">ATU Nummer</label>
                <input type="text" name="atu" class="form-control rounded-pill border-primary" placeholder="ATU12345678">
            </div>

            <div class="col-12 mt-3">
                <button type="submit" class="btn btn-primary btn-lg shadow-sm">💾 Speichern</button>
            </div>
        </form>
    </div>
</div>

<!-- Optional: Custom CSS for extra beauty -->
<style>
    .card {
        border-radius: 15px;
    }
    input.form-control:focus {
        box-shadow: 0 0 0 0.2rem rgba(13, 110, 253, 0.25);
    }
    .btn:hover {
        transform: scale(1.02);
        transition: 0.2s;
    }
</style>

<?php include '../includes/footer.php'; ?>
