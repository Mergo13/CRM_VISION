<footer class="app-footer mt-5 text-white">
    <div class="container py-4 d-flex flex-wrap justify-content-between align-items-center">
        <!-- Left: Company Info -->
        <div class="col-md-6 mb-3 mb-md-0">
            <img src="<?= $assetPrefix ?>assets/logo_white.png" alt="Vision L&T Logo" height="40" class="me-2 mb-2">
            <p class="mb-1 fw-semibold">© <?= date('Y') ?> Vision L&amp;T e.U.</p>
            <p class="mb-0 small">
                Roseggerstraße 11, 4600 Wels<br>
                <a href="mailto:info@vision-lt.de" class="link-light text-decoration-none">office@vision-lt.at</a> •
                <a href="tel:+493012345678" class="link-light text-decoration-none">+43 (0) 7242 63 2 39</a>
            </p>
        </div>
    </div>
</footer>


<!-- Animated gradient background -->
<style>
    .app-footer {
        background: linear-gradient(270deg, #0d6efd, #2563eb, #0ea5e9);
        background-size: 600% 600%;
        animation: footerGradientShift 10s ease infinite;
        box-shadow: 0 -2px 14px rgba(0, 0, 0, 0.1);
        font-family: "Inter", system-ui, sans-serif;
    }

    @keyframes footerGradientShift {
        0% { background-position: 0% 50%; }
        50% { background-position: 100% 50%; }
        100% { background-position: 0% 50%; }
    }

    .footer-link {
        color: rgba(255,255,255,0.9);
        margin-left: 1rem;
        text-decoration: none;
        font-size: 0.95rem;
        transition: opacity .2s, transform .2s;
    }
    .footer-link:hover {
        opacity: 1;
        transform: translateY(-2px);
        text-decoration: underline;
    }

    .footer-social .social-link {
        color: rgba(255,255,255,0.9);
        margin-left: .75rem;
        font-size: 1.25rem;
        transition: transform .2s, color .2s;
    }
    .footer-social .social-link:hover {
        color: #fff;
        transform: scale(1.1);
    }

    @media (max-width: 768px) {
        .app-footer .container {
            text-align: center;
        }
        .footer-link {
            margin: 0 .5rem;
        }
    }
</style>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
