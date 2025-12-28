<?php

$helpers = __DIR__ . '/helpers.php';
if (is_file($helpers)) require_once $helpers;
// small helper used throughout templates: safe echo with HTML escaping
if (!function_exists('e')) {
    function e($v) {
        echo htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
// load helpers (make path absolute to includes folder)
$helpers = __DIR__ . '/helpers.php';
if (is_file($helpers)) require_once $helpers;

// includes/header.php
// Minimal, self-contained header with <head> and navbar.
// Footer should close body/html.
//
// Enhancements: integrates seller auth (session + remember-me).
// - attempts to include ../config/db.php if $pdo not present
// - requires includes/auth.php (which must implement current_user($pdo))
// - honours NO_AUTH_REDIRECT constant to avoid auto-redirect loops

if (!isset($pageTitle)) $pageTitle = 'Vision L&T CRM';

// --- ensure $pdo available for auth checks (but don't fail if config missing) ---
if (!isset($pdo)) {
    $dbPath1 = __DIR__ . '/../config/db.php';
    $dbPath2 = __DIR__ . '/../../config/db.php'; // alternate in case of different include paths
    try {
        if (is_file($dbPath1)) {
            require_once $dbPath1;
        } elseif (is_file($dbPath2)) {
            require_once $dbPath2;
        }
    } catch (Throwable $e) {
        // Do not break header rendering if DB is not configured/available.
        // Expose a soft flag for templates to show a friendly notice if desired.
        $pdo = null;
        $db_boot_error = $e->getMessage();
        error_log('Header DB bootstrap error: ' . $db_boot_error);
    }
}

// Attempt to include auth helpers (no fatal if missing; header will still render)
$authPath = __DIR__ . '/auth.php';
if (is_file($authPath)) {
    @require_once $authPath;
}

// Determine current user (tries session then remember cookie inside current_user)
$current_user = null;
if (function_exists('current_user') && isset($pdo)) {
    // current_user will attempt remember-me login if session not present
    $current_user = current_user($pdo);
}

// If this header is included on a page that must skip auth redirect (diagnostic), define NO_AUTH_REDIRECT before including header.
if (!defined('NO_AUTH_REDIRECT')) {
    define('NO_AUTH_REDIRECT', false);
}

// If not allowed to skip and user is not authenticated -> redirect to login
if (!NO_AUTH_REDIRECT) {
    // Only redirect if we have PDO and auth helper available (else show header without redirect).
    if (! $current_user && isset($pdo) && function_exists('current_user')) {
        // Avoid redirecting to the same page (prevents loops) by redirecting to a stable login path.
        // Adjust the path if your login is in a different location.
        $loginPath = dirname($_SERVER['PHP_SELF']);
        // if included from /pages/* we want relative path to pages/login.php
        if (strpos($loginPath, '/pages') !== false) {
            $loginUrl = $loginPath . '/login.php';
        } else {
            // default to pages/login.php
            $loginUrl = (substr($loginPath, -1) === '/') ? $loginPath . 'pages/login.php' : $loginPath . '/pages/login.php';
        }
        // Use absolute-ish path if possible (avoid redirect back to same script)
        // If your site runs in a subfolder, you may want to change to '/Rechnung-app/pages/login.php'
        header('Location: ' . $loginUrl);
        exit;
    }
}

// ---------------- existing header logic (asset prefix, nav active) ----------------
$basePathForAssets = dirname($_SERVER['PHP_SELF']);
// ensure consistent relative path for assets when included from /pages/*
$assetPrefix = strpos($basePathForAssets, '/pages') !== false ? '../' : '';
// Helper to determine active nav item
$current = basename($_SERVER['PHP_SELF']);
function nav_active($needle, $current) {
    return ($needle === $current) ? 'active' : '';
}

?>
<!doctype html>
<html lang="de">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title><?=htmlspecialchars($pageTitle)?></title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="<?= $assetPrefix ?>assets/style.css" rel="stylesheet">
    <!-- Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <!-- Optional small custom CSS override -->
    <style>
        /* Keep small design tokens local and easy to override in your main CSS */
        .brand-animated {
            font-weight: 700;
            font-size: 1.25rem;
            background: linear-gradient(90deg, #ffffff, #93c5fd, #3b82f6, #06b6d4, #ffffff);
            background-size: 400% 400%;
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            display: inline-block;
            letter-spacing: .5px;
            text-transform: uppercase;
            animation: rotateText 8s linear infinite, gradientShift 6s ease-in-out infinite alternate;
            text-shadow: 0 0 8px rgba(59,130,246,0.3);
        }
        @keyframes rotateText { 0% { transform: rotateY(0deg); } 50% { transform: rotateY(180deg); } 100% { transform: rotateY(360deg); } }
        @keyframes gradientShift { 0% { background-position: 0% 50%; } 100% { background-position: 100% 50%; } }

        .navbar-nav .nav-link { color: rgba(255,255,255,.95); transition: color .15s ease, transform .15s ease; font-size: .95rem; }
        .navbar-nav .nav-link:hover { color: #fff; transform: translateY(-1px); }
        .navbar-nav .nav-link.active { color: #fff; font-weight: 600; }
        .navbar.sticky-top.scrolled { background: linear-gradient(90deg,#0b5ed7 0%,#1e40af 100%); box-shadow: 0 4px 14px rgba(0,0,0,.08); }
        /* Small responsive tweaks for brand image */
        .navbar-brand img { max-height:44px; width:auto; object-fit:contain; }
    </style>
</head>
<body>
<nav class="navbar navbar-expand-lg navbar-dark shadow-sm sticky-top"
     style="background: linear-gradient(90deg,#0d6efd 0%,#2563eb 50%,#0ea5e9 100%);">
    <div class="container-fluid">
        <!-- Brand -->
        <a class="navbar-brand d-flex align-items-center fw-semibold" href="<?= $assetPrefix ?>pages/dashboard.php">
            <img src="<?= $assetPrefix ?>assets/logo_white.png" alt="Vision L&T Logo" height="44" class="me-2 rounded-2 brand-animated">
            <span class="">Vision&nbsp;L&amp;T</span>
        </a>

        <!-- Mobile toggle -->
        <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse"
                data-bs-target="#navbarCRM" aria-controls="navbarCRM" aria-expanded="false"
                aria-label="Navigation umschalten">
            <span class="navbar-toggler-icon"></span>
        </button>

        <!-- Links -->
        <div class="collapse navbar-collapse" id="navbarCRM">
            <ul class="navbar-nav ms-auto mb-2 mb-lg-0 align-items-lg-center">
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('dashboard.php',$current) ?>" href="<?= $assetPrefix ?>pages/dashboard.php">
                        <i class="bi bi-speedometer2 me-1"></i>Dashboard
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('register_client.php',$current) ?>" href="<?= $assetPrefix ?>pages/register_client.php">
                        <i class="bi bi-person-plus me-1"></i>Kunde registrieren
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('clients.php',$current) ?>" href="<?= $assetPrefix ?>pages/clients.php">
                        <i class="bi bi-people me-1"></i>Kunden
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('rechnung.php',$current) ?>" href="<?= $assetPrefix ?>pages/rechnung.php">
                        <i class="bi bi-file-text me-1"></i>Rechnung
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('angebot.php',$current) ?>" href="<?= $assetPrefix ?>pages/angebot.php">
                        <i class="bi bi-file-earmark-text me-1"></i>Angebot
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('mahnung.php',$current) ?>" href="<?= $assetPrefix ?>pages/mahnung.php">
                        <i class="bi bi-exclamation-triangle me-1"></i>Mahnung
                    </a>
                </li>
                <li class="nav-item">
                    <a class="nav-link px-3 <?= nav_active('produkte.php',$current) ?>" href="<?= $assetPrefix ?>pages/produkte.php">
                        <i class="bi bi-box-seam me-1"></i>Produkte
                    </a>
                </li>
                <li class="nav-item">
                    <!-- fixed filepath and icon; single .php -->
                    <a class="nav-link px-3 <?= nav_active('lieferschein.php',$current) ?>" href="<?= $assetPrefix ?>pages/lieferschein.php">
                        <i class="bi bi-truck me-1"></i>Lieferscheine
                    </a>
                </li>

                <!-- Right side: auth -->
                <?php
// --- small helpers (add near top of header.php if not already defined) ---
if (!function_exists('e')) {
    function e($v) {
        echo htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
// page_url fallback: returns absolute-ish path to /pages/<file>
if (!function_exists('page_url')) {
    function page_url(string $file): string {
        // compute base path of the app (strip /pages/... if present)
        $script = str_replace('\\','/', $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '');
        if (strpos($script, '/pages/') !== false) {
            $base = substr($script, 0, strpos($script, '/pages'));
        } else {
            $dir = rtrim(dirname($script), '/');
            $base = ($dir === '/' ? '' : $dir);
        }
        if ($base === '/') $base = '';
        return rtrim($base, '/') . '/pages/' . ltrim($file, '/');
    }
}
?>

                <?php
                // small helpers (only define if missing)
                if (!function_exists('e')) {
                    function e($v) { echo htmlspecialchars((string)$v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }
                }
                if (!function_exists('page_url')) {
                    function page_url(string $file): string {
                        $script = str_replace('\\','/', $_SERVER['SCRIPT_NAME'] ?? $_SERVER['PHP_SELF'] ?? '');
                        if (strpos($script, '/pages/') !== false) {
                            $base = substr($script, 0, strpos($script, '/pages'));
                        } else {
                            $dir = rtrim(dirname($script), '/');
                            $base = ($dir === '/' ? '' : $dir);
                        }
                        if ($base === '/') $base = '';
                        return rtrim($base, '/') . '/pages/' . ltrim($file, '/');
                    }
                }
                ?>

                <!-- USER / AUTH AREA -->
                <?php if (!empty($current_user)): ?>
                    <li class="nav-item dropdown ms-2">
                        <a class="nav-link dropdown-toggle d-flex align-items-center" href="#" id="userMenu" role="button"
                           data-bs-toggle="dropdown" aria-expanded="false">
                            <i class="bi bi-person-circle me-2"></i>
                            <span class="d-none d-lg-inline"><?php e($current_user['name'] ?? $current_user['email'] ?? 'User') ?></span>
                        </a>
                        <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu">
                            <li><a class="dropdown-item" href="<?= htmlspecialchars(page_url('profile.php')) ?>"><i class="bi bi-person me-2"></i>Profil</a></li>
                            <li><a class="dropdown-item" href="<?= htmlspecialchars(page_url('settings.php')) ?>"><i class="bi bi-gear me-2"></i>Einstellungen</a></li>
                            <li><hr class="dropdown-divider"></li>
                            <li><a class="dropdown-item text-danger" href="<?= htmlspecialchars(page_url('logout.php')) ?>"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                        </ul>
                    </li>
                <?php else: ?>
                    <li class="nav-item ms-2">
                        <a class="btn btn-outline-light btn-sm px-3" href="<?= htmlspecialchars(page_url('login.php')) ?>">
                            <i class="bi bi-box-arrow-in-right me-1"></i>Login
                        </a>
                    </li>
                <?php endif; ?>



            </ul>
        </div>
    </div>

    <!-- Inline minimal styling & scroll script -->
    <script>
            document.addEventListener('DOMContentLoaded', function () {

            document.querySelectorAll('.csv-import-widget').forEach(function (widget) {

                const fileInput   = widget.querySelector('.csv-input');
                const chooseBtn   = widget.querySelector('.csv-choose-btn');
                const uploadBtn   = widget.querySelector('.csv-upload-btn');
                const fileNameEl  = widget.querySelector('.csv-file-name');
                const resultBox   = widget.querySelector('.csv-result');

                const importUrl   = widget.dataset.importUrl;
                const apiToken    = widget.dataset.apiToken;

                chooseBtn.addEventListener('click', () => fileInput.click());

                fileInput.addEventListener('change', () => {
                    fileNameEl.textContent =
                        fileInput.files.length ? fileInput.files[0].name : "Keine Datei ausgewählt";
                });

                uploadBtn.addEventListener('click', async () => {
                    resultBox.innerHTML = "";

                    if (!fileInput.files.length) {
                        resultBox.innerHTML =
                            `<div class="alert alert-warning">Bitte eine CSV Datei auswählen.</div>`;
                        return;
                    }

                    const formData = new FormData();
                    formData.append('csv_file', fileInput.files[0]);

                    const opts = { method: "POST", body: formData };

                    if (apiToken) {
                        opts.headers = { "X-API-TOKEN": apiToken };
                    }

                    uploadBtn.disabled = true;
                    const orig = uploadBtn.textContent;
                    uploadBtn.textContent = "Import läuft …";

                    resultBox.innerHTML = `<div class="alert alert-info">Import wird durchgeführt …</div>`;

                    try {
                        const res = await fetch(importUrl, opts);
                        const json = await res.json();

                        if (!json.success) {
                            resultBox.innerHTML =
                                `<div class="alert alert-danger">Fehler: ${json.error ?? 'Unbekannter Fehler'}</div>`;

                            if (json.errors && json.errors.length) {
                                resultBox.innerHTML +=
                                    `<pre class="small mt-2">${JSON.stringify(json.errors, null, 2)}</pre>`;
                            }
                            return;
                        }

                        resultBox.innerHTML =
                            `<div class="alert alert-success">
                        ✔ Import abgeschlossen!<br>
                        Neue Produkte: <strong>${json.imported}</strong><br>
                        Aktualisiert: <strong>${json.updated}</strong><br>
                        Fehler: <strong>${json.errors_count}</strong>
                    </div>`;

                        if (json.errors && json.errors.length) {
                            resultBox.innerHTML +=
                                `<pre class="small mt-2">${JSON.stringify(json.errors, null, 2)}</pre>`;
                        }

                    } catch (err) {
                        resultBox.innerHTML =
                            `<div class="alert alert-danger">Fehler: ${err.message}</div>`;
                    } finally {
                        uploadBtn.disabled = false;
                        uploadBtn.textContent = orig;
                    }

                });
            });

        });

    </script>
    <script>
        window.addEventListener('scroll', () => {
            const nav = document.querySelector('.navbar');
            if (!nav) return;
            if (window.scrollY > 10) nav.classList.add('scrolled');
            else nav.classList.remove('scrolled');
        });
    </script>
</nav>

<!-- Container start (pages can continue inside) -->
<main class="container-fluid" style="padding-top:18px;">
