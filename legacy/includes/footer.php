    <!-- Footer -->
    <footer class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-col">
                    <h3><i class="fas fa-plane-departure"></i> <?= APP_NAME ?></h3>
                    <p>Your trusted travel partner for flights, visas, hotels, and more. We make your journey seamless and memorable.</p>
                </div>
                <div class="footer-col">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="<?= APP_URL ?>">Home</a></li>
                        <li><a href="<?= APP_URL ?>/services.php">Services</a></li>
                        <li><a href="<?= APP_URL ?>/about.php">About Us</a></li>
                        <li><a href="<?= APP_URL ?>/contact.php">Contact</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Services</h4>
                    <ul>
                        <li><a href="<?= APP_URL ?>/customer/book_ticket.php">Flight Tickets</a></li>
                        <li><a href="<?= APP_URL ?>/customer/visa_services.php">Visa Processing</a></li>
                        <li><a href="<?= APP_URL ?>/customer/hotel_booking.php">Hotel Booking</a></li>
                        <li><a href="<?= APP_URL ?>/customer/track_application.php">Track Application</a></li>
                    </ul>
                </div>
                <div class="footer-col">
                    <h4>Contact Us</h4>
                    <ul class="contact-info">
                        <li><i class="fas fa-phone"></i> <?= COMPANY_PHONE ?></li>
                        <li><i class="fas fa-envelope"></i> <?= COMPANY_EMAIL ?></li>
                        <li><i class="fas fa-map-marker-alt"></i> <?= COMPANY_ADDRESS ?></li>
                    </ul>
                    <div class="social-links">
                        <a href="https://wa.me/9647501874006" target="_blank"><i class="fab fa-whatsapp"></i></a>
                        <a href="#"><i class="fab fa-facebook-f"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                    </div>
                </div>
            </div>
            <div class="footer-bottom">
                <p>&copy; <?= date('Y') ?> <?= APP_NAME ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="<?= APP_URL ?>/assets/js/app.js"></script>
</body>
</html>
