<?php
include __DIR__ . '/../includes/header.php';
if (!isset($rel_path)) {
    $rel_path = '';
}
?>
<section class="hero-luxury rounded-4 p-4 p-lg-5 mb-5 overflow-hidden position-relative">
    <div class="hero-glow"></div>
    <div class="row align-items-center g-4 position-relative">
        <div class="col-lg-7">
            <span class="eyebrow-pill mb-3 d-inline-flex">Premium Print Studio • Wels</span>
            <h1 class="display-4 fw-bold mb-3">Wir bauen Markenauftritte, die sofort professionell wirken.</h1>
            <p class="lead text-secondary mb-4">Von individualisierten Textilien bis hin zu Geschäftsausstattung: alles aus einer Hand, mit klarem Design und zuverlässiger Lieferung.</p>
            <div class="d-flex flex-wrap gap-3">
                <a href="shop.php" class="btn btn-primary btn-lg px-4">Kollektion ansehen</a>
                <a href="contact.php" class="btn btn-outline-dark btn-lg px-4">Kostenlose Beratung</a>
            </div>
            <div class="d-flex flex-wrap gap-3 mt-4">
                <span class="metric-chip"><strong>24h</strong> Rückmeldung</span>
                <span class="metric-chip"><strong>5★</strong> Servicequalität</span>
                <span class="metric-chip"><strong>100%</strong> personalisierbar</span>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="glass-card p-4 rounded-4 h-100">
                <p class="text-uppercase fw-semibold small mb-3 text-primary">Warum VISION L&T?</p>
                <div class="d-flex flex-column gap-3">
                    <div class="feature-line"><i class="bi bi-check2-circle"></i>Design-Editor für präzise Personalisierung</div>
                    <div class="feature-line"><i class="bi bi-check2-circle"></i>Business-ready Qualität für Unternehmen</div>
                    <div class="feature-line"><i class="bi bi-check2-circle"></i>Transparente Preise ohne Überraschungen</div>
                    <div class="feature-line"><i class="bi bi-check2-circle"></i>Produktion und Beratung aus Österreich</div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="mb-5">
    <div class="d-flex justify-content-between align-items-end mb-3">
        <div>
            <p class="text-uppercase fw-semibold text-primary small mb-1">Highlights</p>
            <h2 class="fw-bold mb-0">Unsere Bestseller für starke Marken</h2>
        </div>
        <a href="shop.php" class="link-dark fw-semibold text-decoration-none">Alle Produkte <i class="bi bi-arrow-right"></i></a>
    </div>
    <div class="row g-4">
        <div class="col-md-4">
            <a href="product-detail.php?type=tshirt" class="text-decoration-none text-reset d-block h-100">
                <article class="showcase-card h-100">
                    <span class="showcase-icon"><i class="bi bi-palette2"></i></span>
                    <h3 class="h5 fw-bold mt-3">Textildruck</h3>
                    <p class="text-muted mb-0">Corporate Fashion, Event-Shirts und Merchandise mit edler Haptik.</p>
                </article>
            </a>
        </div>
        <div class="col-md-4">
            <a href="product-detail.php?type=stempel" class="text-decoration-none text-reset d-block h-100">
                <article class="showcase-card h-100">
                    <span class="showcase-icon"><i class="bi bi-grid-3x3-gap"></i></span>
                    <h3 class="h5 fw-bold mt-3">Stempel</h3>
                    <p class="text-muted mb-0">Präzise gefertigte Büro- und Firmenstempel mit langlebiger Qualität.</p>
                </article>
            </a>
        </div>
        <div class="col-md-4">
            <a href="shop.php" class="text-decoration-none text-reset d-block h-100">
                <article class="showcase-card h-100">
                    <span class="showcase-icon"><i class="bi bi-megaphone"></i></span>
                    <h3 class="h5 fw-bold mt-3">Werbeprodukte</h3>
                    <p class="text-muted mb-0">Markenartikel, Folien und Promotion-Material für Sichtbarkeit im Alltag.</p>
                </article>
            </a>
        </div>
    </div>
</section>

<section class="premium-cta rounded-4 p-4 p-lg-5">
    <div class="row align-items-center g-4">
        <div class="col-lg-8">
            <p class="text-uppercase fw-semibold small mb-2 text-primary">Nächster Schritt</p>
            <h2 class="fw-bold mb-2">Startklar für einen Premium-Webshop-Auftritt?</h2>
            <p class="text-muted mb-0">Lassen Sie Ihr nächstes Projekt von einem Team umsetzen, das Design und Produktion nahtlos verbindet.</p>
        </div>
        <div class="col-lg-4 text-lg-end">
            <a href="contact.php" class="btn btn-dark btn-lg px-4">Projekt starten</a>
        </div>
    </div>
</section>
<?php include __DIR__ . '/../includes/footer.php'; ?>
