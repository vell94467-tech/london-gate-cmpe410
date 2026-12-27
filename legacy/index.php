<?php
$pageTitle = 'London Gate-KRD - Your Trusted Travel Partner';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

// Fetch visa services for display
$db = lg_getDB();
$stmt = $db->query("SELECT * FROM visa_services WHERE is_active = 1 AND is_deleted = 0 ORDER BY category, country");
$allVisas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get documents for each visa
$visaDocuments = [];
if (!empty($allVisas)) {
    $stmt = $db->query("SELECT service_id, document_name FROM visa_service_documents");
    $allDocs = $stmt->fetchAll(PDO::FETCH_ASSOC);
    foreach ($allDocs as $doc) {
        $visaDocuments[$doc['service_id']][] = $doc['document_name'];
    }
}

// Category labels
$categoryLabels = [
    'gulf' => '🌍 GULF COUNTRIES',
    'schengen' => '🇪🇺 SCHENGEN & EUROPE',
    'europe' => '🏰 EUROPE',
    'uk' => '🇬🇧 UNITED KINGDOM',
    'americas' => '🌎 AMERICAS',
    'asia' => '🌏 ASIA',
    'africa' => '🌍 AFRICA',
    'pacific' => '🏝️ PACIFIC'
];

include __DIR__ . '/includes/header.php';
?>

    <!-- Hero Section -->
    <section class="hero">
        <div class="container">
            <h1>Your Journey Begins<br>With Us</h1>
            <p>Book flights, process visas, reserve hotels — all in one place. Trusted by thousands of travelers across Iraq and beyond.</p>
            <div class="hero-buttons">
                <a href="<?= APP_URL ?>/customer/book_ticket.php" class="btn btn-primary">✈️ Book a Flight</a>
                <a href="<?= APP_URL ?>/customer/visa_services.php" class="btn btn-secondary">🛂 Apply for Visa</a>
                <a href="<?= APP_URL ?>/customer/hotel_booking.php" class="btn btn-outline" style="color:#fff;border-color:#fff;">🏨 Book Hotel</a>
            </div>
        </div>
    </section>

    <!-- Services Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Our Services</h2>
                <p>We offer comprehensive travel solutions for all your needs</p>
            </div>
            <div class="services-grid">
                <div class="service-card">
                    <div class="icon"><i class="fas fa-plane"></i></div>
                    <h3>Flight Tickets</h3>
                    <p>Domestic and international flights at competitive prices. All major airlines covered.</p>
                    <br>
                    <a href="<?= APP_URL ?>/customer/book_ticket.php" class="btn btn-primary btn-sm">Book Now</a>
                </div>
                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #ff6b35, #ffab76);"><i class="fas fa-passport"></i></div>
                    <h3>Visa Processing</h3>
                    <p>Fast and reliable visa processing for all countries. Tourist, business, and work visas.</p>
                    <br>
                    <a href="<?= APP_URL ?>/customer/visa_services.php" class="btn btn-secondary btn-sm">Apply Now</a>
                </div>
                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #28a745, #51cf66);"><i class="fas fa-hotel"></i></div>
                    <h3>Hotel Booking</h3>
                    <p>Find the best hotels worldwide at unbeatable prices. From budget to luxury.</p>
                    <br>
                    <a href="<?= APP_URL ?>/customer/hotel_booking.php" class="btn btn-success btn-sm">Find Hotels</a>
                </div>
                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #6f42c1, #a855f7);"><i class="fas fa-money-bill-wave"></i></div>
                    <h3>Money Transfer</h3>
                    <p>Safe and fast international money transfer services at the best exchange rates.</p>
                    <br>
                    <a href="<?= APP_URL ?>/contact.php" class="btn btn-outline btn-sm">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

    <!-- Visa Catalog Section removed -->

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="container">
            <div class="stats-grid">
                <div class="stat-item">
                    <h3>5000+</h3>
                    <p>Tickets Booked</p>
                </div>
                <div class="stat-item">
                    <h3>2000+</h3>
                    <p>Visas Processed</p>
                </div>
                <div class="stat-item">
                    <h3>50+</h3>
                    <p>Countries Covered</p>
                </div>
                <div class="stat-item">
                    <h3>98%</h3>
                    <p>Client Satisfaction</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Track Application Section -->
    <section class="section" style="background: var(--gray-light);">
        <div class="container">
            <div class="section-title">
                <h2>Track Your Application</h2>
                <p>Enter your reference number to check your application status</p>
            </div>
            <div class="form-container" style="max-width: 500px;">
                <form action="<?= APP_URL ?>/customer/track_application.php" method="GET">
                    <div class="form-group">
                        <input type="text" name="ref" placeholder="Enter Reference Number (e.g., REF-A1B2C3D4)" required>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Track Now</button>
                </form>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Get In Touch</h2>
                <p>Have questions? We're here to help you plan your perfect trip</p>
            </div>
            <div class="contact-grid">
                <div class="contact-info-cards">
                    <div class="contact-card">
                        <div class="icon"><i class="fas fa-phone"></i></div>
                        <div>
                            <h4>Call Us</h4>
                            <p><?= COMPANY_PHONE ?></p>
                        </div>
                    </div>
                    <div class="contact-card">
                        <div class="icon"><i class="fab fa-whatsapp"></i></div>
                        <div>
                            <h4>WhatsApp</h4>
                            <p><a href="https://wa.me/9647501874006" target="_blank"><?= COMPANY_PHONE ?></a></p>
                        </div>
                    </div>
                    <div class="contact-card">
                        <div class="icon"><i class="fas fa-envelope"></i></div>
                        <div>
                            <h4>Email</h4>
                            <p><?= COMPANY_EMAIL ?></p>
                        </div>
                    </div>
                    <div class="contact-card">
                        <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                        <div>
                            <h4>Location</h4>
                            <p><?= COMPANY_ADDRESS ?></p>
                        </div>
                    </div>
                </div>
                <div class="map-container">
                    <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d25947.32413!2d<?= GOOGLE_MAP_LNG ?>!3d<?= GOOGLE_MAP_LAT ?>!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzbCsDExJzI4LjMiTiA0NMKwMDAnNDIuOCJF!5e0!3m2!1sen!2s!4v1" allowfullscreen="" loading="lazy"></iframe>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
