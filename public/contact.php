<?php include __DIR__ . '/../includes/header.php'; ?>
    <div class="row justify-content-center">
        <div class="col-md-10">
            <h1 class="mb-5 text-center">Kontaktieren Sie uns</h1>
            
            <div class="row g-5">
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 h-100">
                        <div class="card-body p-4">
                            <h4 class="mb-4">Nachricht senden</h4>
                            <form action="send_contact.php" method="POST">
                                <div class="mb-3">
                                    <label for="name" class="form-label">Name:</label>
                                    <input type="text" id="name" name="name" class="form-control" required placeholder="Ihr Name">
                                </div>
                                <div class="mb-3">
                                    <label for="email" class="form-label">Email:</label>
                                    <input type="email" id="email" name="email" class="form-control" required placeholder="ihre@email.at">
                                </div>
                                <div class="mb-3">
                                    <label for="message" class="form-label">Nachricht:</label>
                                    <textarea id="message" name="message" class="form-control" rows="5" placeholder="Wie können wir Ihnen helfen?"></textarea>
                                </div>
                                <div class="d-grid">
                                    <button type="submit" class="btn btn-primary btn-lg">Nachricht senden</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                
                <div class="col-lg-6">
                    <div class="card shadow-sm border-0 bg-dark text-white p-4 h-100">
                        <h4 class="mb-4">Kontakt Details</h4>
                        <div class="mb-4">
                            <h5><i class="bi bi-geo-alt me-2 text-primary"></i> Adresse</h5>
                            <p>VISION L&T<br>Linzer Straße 120<br>4600 Wels, Österreich</p>
                        </div>
                        <div class="mb-4">
                            <h5><i class="bi bi-telephone me-2 text-primary"></i> Telefon</h5>
                            <p><a href="tel:+43724263239" class="text-white text-decoration-none">07242 / 63 2 39</a></p>
                        </div>
                        <div class="mb-4">
                            <h5><i class="bi bi-envelope me-2 text-primary"></i> E-Mail</h5>
                            <p><a href="mailto:office@vision-lt.at" class="text-white text-decoration-none">office@vision-lt.at</a></p>
                        </div>
                        <div class="mt-auto">
                            <h5><i class="bi bi-clock me-2 text-primary"></i> Öffnungszeiten</h5>
                            <p class="mb-1">Mo - Do: 08:00 - 18:00</p>
                            <p>Fr: 08:00 - 14:00</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
<?php include __DIR__ . '/../includes/footer.php'; ?>
