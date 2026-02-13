<?php 
require_once __DIR__ . '/../config/database.php';
$db = get_db_connection();

// Define fallback products if database connection fails
$fallback_products = [
    ['name' => 'Stempel', 'type' => 'stempel', 'description' => 'modico Stempelsystem - moderne Bürostempel, Taschenstempel & Zubehör.', 'image_url' => 'assets/images/stempel.jpg', 'price' => 19.90],
    ['name' => 'Textildruck', 'type' => 'tshirt', 'description' => 'Hochwertige T-Shirts von Malfini - personalisierbar mit Text und Logo.', 'image_url' => 'assets/images/tshirt.jpg', 'price' => 12.50],
    ['name' => 'Klebefolien', 'type' => 'bags', 'description' => 'Schriftzüge, Logos & Aufkleber für diverse Oberflächen.', 'image_url' => 'assets/images/bags.jpg', 'price' => 5.00],
    ['name' => 'Werbeartikel', 'type' => 'werbeartikels', 'description' => 'Kugelschreiber, Feuerzeuge & weitere Werbeartikel.', 'image_url' => 'assets/images/promo.jpg', 'price' => 1.50]
];

$products = [];
if ($db) {
    try {
        $query = "SELECT * FROM products WHERE status = 1";
        $params = [];

        if (isset($_GET['category'])) {
            $query .= " AND category_id = ?";
            $params[] = $_GET['category'];
        }

        if (isset($_GET['search'])) {
            $query .= " AND (name LIKE ? OR description LIKE ? OR sku LIKE ?)";
            $search = "%" . $_GET['search'] . "%";
            $params[] = $search;
            $params[] = $search;
            $params[] = $search;
        }

        $sort = isset($_GET['sort']) ? $_GET['sort'] : 'name_asc';
        switch ($sort) {
            case 'name_desc': $query .= " ORDER BY name DESC"; break;
            case 'price_asc': $query .= " ORDER BY price ASC"; break;
            case 'price_desc': $query .= " ORDER BY price DESC"; break;
            default: $query .= " ORDER BY name ASC";
        }

        $stmt = $db->prepare($query);
        $stmt->execute($params);
        $products = $stmt->fetchAll();
    } catch (PDOException $e) {
        $products = $fallback_products;
    }
} else {
    $products = $fallback_products;
}

include __DIR__ . '/../includes/header.php'; 

// Ensure $rel_path is defined (should be in header.php)
if (!isset($rel_path)) {
    $rel_path = '';
}

// Add rel_path to product images
foreach ($products as &$p) {
    if (strpos($p['image_url'], 'http') === false && strpos($p['image_url'], $rel_path) !== 0) {
        $p['image_url'] = $rel_path . $p['image_url'];
    }
}
unset($p);
?>
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1>Unsere Produkte & Dienstleistungen</h1>
        <div class="d-flex gap-2">
            <form class="d-flex" action="shop.php" method="GET">
                <input class="form-control me-2" type="search" name="search" placeholder="Suchen..." value="<?php echo htmlspecialchars(isset($_GET['search']) ? $_GET['search'] : ''); ?>">
                <button class="btn btn-outline-primary" type="submit">Suchen</button>
            </form>
            <select class="form-select w-auto" onchange="location = this.value;">
                <option value="shop.php">Alle Kategorien</option>
                <?php
                if ($db) {
                    $cats = $db->query("SELECT * FROM categories")->fetchAll();
                    foreach ($cats as $cat) {
                        $selected = (isset($_GET['category']) && $_GET['category'] == $cat['id']) ? 'selected' : '';
                        echo "<option value='shop.php?category={$cat['id']}' {$selected}>" . htmlspecialchars($cat['name']) . "</option>";
                    }
                }
                ?>
            </select>
            <select class="form-select w-auto" onchange="location.href='shop.php?' + new URLSearchParams({...Object.fromEntries(new URLSearchParams(location.search)), sort: this.value}).toString();">
                <option value="name_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'name_asc') ? 'selected' : ''; ?>>Name A-Z</option>
                <option value="name_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'name_desc') ? 'selected' : ''; ?>>Name Z-A</option>
                <option value="price_asc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_asc') ? 'selected' : ''; ?>>Preis aufsteigend</option>
                <option value="price_desc" <?php echo (isset($_GET['sort']) && $_GET['sort'] == 'price_desc') ? 'selected' : ''; ?>>Preis absteigend</option>
            </select>
        </div>
    </div>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-4 g-4">
        <?php foreach ($products as $product): ?>
        <div class="col">
            <div class="card h-100 shadow-sm product-card">
                <div class="img-wrapper">
                    <img src="<?php echo htmlspecialchars($product['image_url']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                </div>
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title"><?php echo htmlspecialchars($product['name']); ?></h5>
                    <p class="text-primary fw-bold mb-1"><?php echo number_format($product['price'], 2, ',', '.'); ?> €</p>
                    <p class="card-text text-muted small flex-grow-1"><?php echo htmlspecialchars($product['description']); ?></p>
                    <a href="product-detail.php?type=<?php echo htmlspecialchars($product['type']); ?>" class="btn btn-primary mt-auto">Personalisieren</a>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
        
        <div class="col">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">Großformatdruck</h5>
                    <p class="card-text text-muted small">Pläne, Poster, Banner & Leinwände bis zu A0 und darüber hinaus.</p>
                    <a href="contact.php" class="btn btn-outline-primary mt-auto">Anfragen</a>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">Scannen</h5>
                    <p class="card-text text-muted small">Großformatscan bis zu 36 Zoll (915 mm) für exzellente Farbscans.</p>
                    <a href="contact.php" class="btn btn-outline-primary mt-auto">Anfragen</a>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">Laminieren</h5>
                    <p class="card-text text-muted small">Kaschieren & Laminieren von Großformaten für Schutz und Glanz.</p>
                    <a href="contact.php" class="btn btn-outline-primary mt-auto">Anfragen</a>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="card h-100 shadow-sm">
                <div class="card-body d-flex flex-column">
                    <h5 class="card-title">Offsetdruck</h5>
                    <p class="card-text text-muted small">Geeignet für große Auflagen wie Flyer, Broschüren & Visitenkarten.</p>
                    <a href="contact.php" class="btn btn-outline-primary mt-auto">Anfragen</a>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
