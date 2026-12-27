<?php
$pageTitle = 'Book a Flight - London Gate-KRD';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = lg_sanitize($_POST['name'] ?? '');
    $phone = lg_sanitize($_POST['phone'] ?? '');
    $route = lg_sanitize($_POST['route'] ?? '');
    $travel_date = lg_sanitize($_POST['travel_date'] ?? '');
    $passengers = (int)($_POST['passengers'] ?? 1);
    $notes = lg_sanitize($_POST['notes'] ?? '');

    if (empty($name) || empty($phone) || empty($route) || empty($travel_date)) {
        $error = 'Please fill in all required fields.';
    } else {
        $db = lg_getDB();
        $stmt = $db->prepare("INSERT INTO ticket_requests (name, phone, route, travel_date, passengers, notes) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $route, $travel_date, $passengers, $notes]);

        $waLink = lg_notifyOwnerWhatsApp('Flight Ticket', [
            'Name' => $name,
            'Phone' => $phone,
            'Route' => $route,
            'Travel Date' => $travel_date,
            'Passengers' => $passengers
        ]);

        $success = 'Your ticket request has been submitted successfully! We will contact you shortly.<br><br><a href="' . $waLink . '" target="_blank" class="btn btn-primary" style="background:#25d366;border-color:#25d366;"><i class="fab fa-whatsapp"></i> Contact Us on WhatsApp Now</a>';
    }
}

include __DIR__ . '/../includes/header.php';
?>

    <section class="form-page">
        <div class="container">
            <div class="form-container">
                <h2>✈️ Book a Flight</h2>
                <p class="subtitle">Fill in the details below and we'll find the best flights for you</p>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="name" required placeholder="Your full name">
                        </div>
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="text" name="phone" required placeholder="e.g., 0750 123 4567">
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Route *</label>
                        <input type="text" name="route" required placeholder="e.g., Erbil → Istanbul → London">
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Travel Date *</label>
                            <input type="date" name="travel_date" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label>Number of Passengers</label>
                            <select name="passengers">
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Additional Notes</label>
                        <textarea name="notes" placeholder="Preferred airline, class, or any special requirements..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Submit Booking Request</button>
                </form>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
