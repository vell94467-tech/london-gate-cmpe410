<?php
$pageTitle = 'Our Services - London Gate-KRD';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';
include __DIR__ . '/includes/header.php';
?>

    <section class="section">
        <div class="container">
            <div class="section-title">
                <h2>Our Services</h2>
                <p>Comprehensive travel solutions tailored to your needs</p>
            </div>

            <div class="services-grid">
                <div class="service-card">
                    <div class="icon"><i class="fas fa-plane"></i></div>
                    <h3>✈️ Flight Tickets</h3>
                    <p>Book domestic and international flights with all major airlines. Competitive prices, flexible booking options, and instant confirmation.</p>
                    <br>
                    <a href="<?= APP_URL ?>/customer/book_ticket.php" class="btn btn-primary btn-sm">Book Flight</a>
                </div>

                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #ff6b35, #ffab76);"><i class="fas fa-passport"></i></div>
                    <h3>🛂 Visa Processing</h3>
                    <p>Fast and reliable visa processing for all countries. Tourist visas, business visas, work permits, and student visas handled professionally.</p>
                    <br>
                    <a href="<?= APP_URL ?>/customer/visa_services.php" class="btn btn-secondary btn-sm">Apply for Visa</a>
                    <a href="<?= APP_URL ?>/customer/visa_guide.html" class="btn btn-outline btn-sm" style="margin-top:8px;">Browse All Visas</a>
                </div>

                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #28a745, #51cf66);"><i class="fas fa-hotel"></i></div>
                    <h3>🏨 Hotel Booking</h3>
                    <p>Find and book the best hotels worldwide. From budget-friendly accommodations to luxury resorts, we have options for every traveler.</p>
                    <br>
                    <a href="<?= APP_URL ?>/customer/hotel_booking.php" class="btn btn-success btn-sm">Book Hotel</a>
                </div>

                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #6f42c1, #a855f7);"><i class="fas fa-money-bill-wave"></i></div>
                    <h3>💰 Money Transfer</h3>
                    <p>International money transfer services at competitive exchange rates. Fast, secure, and reliable transfers to over 100 countries.</p>
                    <br>
                    <a href="<?= APP_URL ?>/contact.php" class="btn btn-outline btn-sm">Contact Us</a>
                </div>

                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #17a2b8, #38d9a9);"><i class="fas fa-car"></i></div>
                    <h3>🚗 Airport Transfers</h3>
                    <p>Comfortable and reliable airport transfer services. Pre-book your ride for a stress-free arrival and departure experience.</p>
                    <br>
                    <a href="<?= APP_URL ?>/contact.php" class="btn btn-outline btn-sm">Contact Us</a>
                </div>

                <div class="service-card">
                    <div class="icon" style="background: linear-gradient(135deg, #e83e8c, #f78da7);"><i class="fas fa-umbrella-beach"></i></div>
                    <h3>🏖️ Tour Packages</h3>
                    <p>Curated tour packages for popular destinations. Group tours, honeymoon packages, and custom itineraries available.</p>
                    <br>
                    <a href="<?= APP_URL ?>/contact.php" class="btn btn-outline btn-sm">Contact Us</a>
                </div>
            </div>
        </div>
    </section>

    <section class="stats-section">
        <div class="container">
            <div class="section-title" style="color: #fff;">
                <h2 style="color: #fff;">Why Choose Us?</h2>
            </div>
            <div class="stats-grid">
                <div class="stat-item">
                    <h3><i class="fas fa-shield-alt"></i></h3>
                    <p>Licensed & Certified</p>
                </div>
                <div class="stat-item">
                    <h3><i class="fas fa-headset"></i></h3>
                    <p>24/7 Support</p>
                </div>
                <div class="stat-item">
                    <h3><i class="fas fa-tag"></i></h3>
                    <p>Best Prices</p>
                </div>
                <div class="stat-item">
                    <h3><i class="fas fa-bolt"></i></h3>
                    <p>Fast Processing</p>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
