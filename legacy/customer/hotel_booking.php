<?php
$pageTitle = 'Hotel Booking - London Gate-KRD';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = lg_sanitize($_POST['name'] ?? '');
    $phone = lg_sanitize($_POST['phone'] ?? '');
    $city = lg_sanitize($_POST['city'] ?? '');
    $country = lg_sanitize($_POST['country'] ?? '');
    $check_in = lg_sanitize($_POST['check_in'] ?? '');
    $check_out = lg_sanitize($_POST['check_out'] ?? '');
    $rooms = (int)($_POST['rooms'] ?? 1);
    $guests = (int)($_POST['guests'] ?? 1);
    $notes = lg_sanitize($_POST['notes'] ?? '');

    if (empty($name) || empty($city) || empty($check_in) || empty($check_out)) {
        $error = 'Please fill in all required fields.';
    } else {
        $db = lg_getDB();
        $stmt = $db->prepare("INSERT INTO hotel_requests (name, phone, city, country, check_in, check_out, rooms, guests, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $phone, $city, $country, $check_in, $check_out, $rooms, $guests, $notes]);

        $waLink = lg_notifyOwnerWhatsApp('Hotel Booking', [
            'Name' => $name,
            'Phone' => $phone,
            'City' => "$city, $country",
            'Check-in' => $check_in,
            'Check-out' => $check_out,
            'Rooms' => $rooms
        ]);

        $success = 'Your hotel booking request has been submitted! We will contact you with the best options.<br><br><a href="' . $waLink . '" target="_blank" class="btn btn-primary" style="background:#25d366;border-color:#25d366;"><i class="fab fa-whatsapp"></i> Contact Us on WhatsApp Now</a>';
    }
}

include __DIR__ . '/../includes/header.php';
?>

    <section class="form-page">
        <div class="container">
            <div class="form-container">
                <h2>🏨 Hotel Booking</h2>
                <p class="subtitle">Tell us where you want to stay and we'll find the perfect hotel</p>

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
                            <input type="text" name="name" required placeholder="Guest name">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" placeholder="e.g., 0750 123 4567">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>City *</label>
                            <input type="text" name="city" required placeholder="e.g., Istanbul">
                        </div>
                        <div class="form-group">
                            <label>Country</label>
                            <input type="text" name="country" placeholder="e.g., Turkey">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Check-in Date *</label>
                            <input type="date" name="check_in" required min="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="form-group">
                            <label>Check-out Date *</label>
                            <input type="date" name="check_out" required min="<?= date('Y-m-d') ?>">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Number of Rooms</label>
                            <select name="rooms">
                                <?php for ($i = 1; $i <= 10; $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                        <div class="form-group">
                            <label>Number of Guests</label>
                            <select name="guests">
                                <?php for ($i = 1; $i <= 20; $i++): ?>
                                    <option value="<?= $i ?>"><?= $i ?></option>
                                <?php endfor; ?>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Special Requests</label>
                        <textarea name="notes" placeholder="Star rating preference, amenities, budget range..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-success" style="width:100%;">Submit Booking Request</button>
                </form>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
