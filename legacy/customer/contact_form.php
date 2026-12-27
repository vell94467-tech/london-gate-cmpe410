<?php
$pageTitle = 'Contact Us - London Gate-KRD';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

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

        // Notify owner via WhatsApp
        $waLink = lg_notifyOwnerWhatsApp('Contact Message', [
            'Name' => $name,
            'Phone' => $phone,
            'Subject' => $subject,
            'Message' => $message
        ]);

        $success = 'Message sent successfully! We will get back to you soon.';
        $success .= ' <a href="https://wa.me/' . preg_replace('/[^0-9]/', '', COMPANY_PHONE) . '" target="_blank" class="btn btn-sm" style="background:#25d366;color:white;margin-left:10px;"><i class="fab fa-whatsapp"></i> Chat with us on WhatsApp</a>';
    }
}

include __DIR__ . '/../includes/header.php';
?>

    <section class="form-page">
        <div class="container">
            <div class="form-container">
                <h2>📬 Contact Us</h2>
                <p class="subtitle">Have a question? Send us a message!</p>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Name *</label>
                            <input type="text" name="name" required>
                        </div>
                        <div class="form-group">
                            <label>Phone</label>
                            <input type="text" name="phone">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Email</label>
                        <input type="email" name="email">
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
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
