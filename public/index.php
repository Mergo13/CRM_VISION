<?php 
include __DIR__ . '/../includes/header.php'; 

// Ensure $rel_path is defined
if (!isset($rel_path)) {
    $rel_path = '';
}
?>
    <section class="py-5 text-center bg-light rounded-3 mb-4">
        <div class="container py-5">
            <h1 class="display-4 fw-bold text-dark">Welcome to Print Studio (VISION L&T)</h1>
            <p class="col-lg-8 mx-auto fs-5 text-muted">Wir sind eine kreative Werbeagentur, die sich auf die ganzheitliche Vermarktung und Stärkung von Marken spezialisiert hat. Von der Strategie über das Design bis hin zur Umsetzung bieten wir unseren Kunden alles aus einer Hand.</p>
            <div class="d-grid gap-2 d-sm-flex justify-content-sm-center">
                <a href="shop.php" class="btn btn-primary btn-lg px-4 gap-3">Explore Shop</a>
                <a href="about.php" class="btn btn-outline-secondary btn-lg px-4">Learn More</a>
            </div>
        </div>
    </section>

    <section class="py-5">
        <div class="container">
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title fw-bold">Textildruck</h5>
                            <p class="card-text">Hochwertiger Textildruck mit eigenen Designs, Text oder Fotos.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title fw-bold">Stempel erstellen</h5>
                            <p class="card-text">Schnell und einfach Firmenstempel oder Stempel für den Privatgebrauch bestellen!</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card h-100 border-0 shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title fw-bold">Klebefolien</h5>
                            <p class="card-text">Individuelle Schriftzüge & Buchstaben als Aufkleber produzieren lassen.</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <section class="py-5 bg-light rounded-3">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="display-5 fw-bold mb-4">Werbeagentur</h2>
                    <p class="lead">Wir bieten Ihnen professionelle Lösungen für Ihre Markenpräsenz.</p>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Corporate Identity</li>
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Grafikdesign</li>
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Webdesign</li>
                        <li class="mb-2"><i class="bi bi-check2-circle text-primary me-2"></i> Social Media Marketing</li>
                    </ul>
                </div>
                <div class="col-lg-6">
                    <img src="<?php echo $rel_path; ?>assets/images/promo.jpg" class="img-fluid rounded shadow" alt="Werbeagentur">
                </div>
            </div>
        </div>
    </section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
