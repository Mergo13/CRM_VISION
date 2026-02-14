<?php
if (!isset($rel_path)) {
    $rel_path = (basename(getcwd()) === 'public') ? '' : 'public/';
}

$current_page = basename(parse_url($_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH) ?: 'index.php');

$nav_items = [
    'index.php' => ['label' => 'Home', 'icon' => 'bi-house-door'],
    'shop.php' => ['label' => 'Produkte', 'icon' => 'bi-grid'],
    'cart.php' => ['label' => 'Warenkorb', 'icon' => 'bi-bag'],
    'about.php' => ['label' => 'Über uns', 'icon' => 'bi-stars'],
    'contact.php' => ['label' => 'Kontakt', 'icon' => 'bi-chat-dots']
];
?>
<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>VISION L&T · Premium Print Studio</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <script src="https://cdnjs.cloudflare.com/ajax/libs/fabric.js/5.3.1/fabric.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/svg.js/3.2.0/svg.min.js"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">
    <link rel="stylesheet" href="<?php echo $rel_path; ?>assets/css/style.css">
</head>
<body>
    <div class="page-shell">
        <header class="site-header sticky-top">
            <div class="container">
                <nav class="navbar navbar-expand-lg">
                    <a class="navbar-brand" href="<?php echo $rel_path; ?>index.php">
                        <span class="brand-mark">VL</span>
                        <span class="brand-text">VISION L&T</span>
                    </a>
                    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                        <span class="navbar-toggler-icon"></span>
                    </button>
                    <div class="collapse navbar-collapse" id="navbarNav">
                        <ul class="navbar-nav ms-auto align-items-lg-center gap-lg-2">
                            <?php foreach ($nav_items as $file => $item): ?>
                                <?php $active = $current_page === $file ? 'active' : ''; ?>
                                <li class="nav-item">
                                    <a class="nav-link <?php echo $active; ?>" href="<?php echo $rel_path . $file; ?>">
                                        <i class="bi <?php echo $item['icon']; ?> me-1"></i><?php echo $item['label']; ?>
                                        <?php if ($file === 'cart.php'): ?>
                                            <span id="cart-count" class="badge rounded-pill bg-danger ms-1" style="display: none;">0</span>
                                        <?php endif; ?>
                                    </a>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </nav>
            </div>
        </header>
        <main class="site-main py-5">
            <div class="container">
