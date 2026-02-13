<?php 
include __DIR__ . '/../includes/header.php'; 

// Ensure $rel_path is defined
if (!isset($rel_path)) {
    $rel_path = '';
}
?>
    <div class="row">
        <div class="col-lg-8">
            <h1 class="mb-4">Vision L&T - Print Studio</h1>
            <p class="lead text-muted">Wir sind eine kreative Werbeagentur aus Wels, die sich auf die ganzheitliche Vermarktung und Stärkung von Marken spezialisiert hat.</p>
            <p>Von der Strategie über das Design bis hin zur Umsetzung bieten wir unseren Kunden alles aus einer Hand. Unser Ziel ist es, Ihre Visionen in beeindruckende Druckergebnisse und starke Markenidentitäten zu verwandeln.</p>
            
            <h3 class="mt-5 mb-3">Unsere Kernkompetenzen</h3>
            <div class="row g-4 mb-4">
                <div class="col-md-6">
                    <div class="p-3 border rounded shadow-sm">
                        <h5>Druckservice</h5>
                        <ul class="list-unstyled small mb-0">
                            <li><i class="bi bi-dot"></i> Textildruck</li>
                            <li><li><i class="bi bi-dot"></i> Stempelservice</li>
                            <li><i class="bi bi-dot"></i> Großformatdruck</li>
                            <li><i class="bi bi-dot"></i> Offset- & Digitaldruck</li>
                        </ul>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="p-3 border rounded shadow-sm">
                        <h5>Werbeagentur</h5>
                        <ul class="list-unstyled small mb-0">
                            <li><i class="bi bi-dot"></i> Corporate Identity</li>
                            <li><i class="bi bi-dot"></i> Grafik- & Webdesign</li>
                            <li><i class="bi bi-dot"></i> Social Media Betreuung</li>
                            <li><i class="bi bi-dot"></i> Werbemittel</li>
                        </ul>
                    </div>
                </div>
            </div>

            <a href="shop.php" class="btn btn-primary btn-lg">Entdecken Sie unsere Produkte</a>
        </div>
        <div class="col-lg-4 d-none d-lg-block">
            <div class="card shadow border-0">
                <div class="card-body">
                    <h5 class="card-title">Öffnungszeiten</h5>
                    <p class="card-text mb-1">Montag - Donnerstag:</p>
                    <p class="fw-bold">08:00 - 18:00</p>
                    <hr>
                    <p class="card-text mb-1">Freitag:</p>
                    <p class="fw-bold">08:00 - 14:00</p>
                </div>
            </div>
            <img src="<?php echo $rel_path; ?>assets/images/about-us.jpg" alt="About Us" class="img-fluid rounded shadow mt-4">
        </div>
    </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
