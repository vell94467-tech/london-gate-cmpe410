<?php
$pageTitle = 'Contact Us - London Gate-KRD';
require_once __DIR__ . '/includes/auth.php';
require_once __DIR__ . '/includes/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = lg_sanitize($_POST['name'] ?? '');
    $email = lg_sanitize($_POST['email'] ?? '');
    $phone = lg_sanitize($_POST['phone'] ?? '');
    $subject = lg_sanitize($_POST['subject'] ?? '');
    $message = lg_sanitize($_POST['message'] ?? '');

    if (empty($name) || empty($message)) {
        $error = 'Name and message are required.';
    } else {
        $db = lg_getDB();
        $stmt = $db->prepare("INSERT INTO contact_requests (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$name, $email, $phone, $subject, $message]);
        $success = 'Your message has been sent successfully! We will contact you soon.';
    }
}

include __DIR__ . '/includes/header.php';
?>

    <section class="form-page">
        <div class="container">
            <div class="section-title">
                <h2>Contact Us</h2>
                <p>Get in touch with us for any inquiries or assistance</p>
            </div>

            <div class="contact-grid">
                <div>
                    <div class="contact-info-cards">
                        <div class="contact-card">
                            <div class="icon"><i class="fas fa-phone"></i></div>
                            <div>
                                <h4>Phone</h4>
                                <p><?= COMPANY_PHONE ?></p>
                            </div>
                        </div>
                        <div class="contact-card">
                            <div class="icon" style="background: linear-gradient(135deg, #25d366, #128c7e);"><i class="fab fa-whatsapp"></i></div>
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
                                <h4>Address</h4>
                                <p><?= COMPANY_ADDRESS ?></p>
                            </div>
                        </div>
                    </div>
                    <div class="map-container" style="margin-top: 20px;">
                        <iframe src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d25947.32413!2d<?= GOOGLE_MAP_LNG ?>!3d<?= GOOGLE_MAP_LAT ?>!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x0%3A0x0!2zMzbCsDExJzI4LjMiTiA0NMKwMDAnNDIuOCJF!5e0!3m2!1sen!2s!4v1" allowfullscreen="" loading="lazy"></iframe>
                    </div>
                </div>

                <div class="form-container">
                    <h2>Send us a Message</h2>
                    <p class="subtitle">We'll get back to you as soon as possible</p>

                    <?php if ($success): ?>
                        <div class="alert alert-success"><?= $success ?></div>
                    <?php endif; ?>
                    <?php if ($error): ?>
                        <div class="alert alert-danger"><?= $error ?></div>
                    <?php endif; ?>

                    <form method="POST">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-row">
                            <div class="form-group">
                                <label>Email</label>
                                <input type="email" name="email">
                            </div>
                            <div class="form-group">
                                <label>Phone</label>
                                <input type="text" name="phone">
                            </div>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject">
                        </div>
                        <div class="form-group">
                            <label>Message *</label>
                            <textarea name="message" required></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary" style="width:100%;">Send Message</button>
                    </form>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>
