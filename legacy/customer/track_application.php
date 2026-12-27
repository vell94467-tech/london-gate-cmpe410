<?php
$pageTitle = 'Track Application - London Gate-KRD';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

$result = null;
$input = $_GET['ref'] ?? '';
$referenceError = !is_string($input) || mb_strlen(trim($input)) > 50
    ? 'Enter a reference number of up to 50 characters.' : null;
$lookupRef = $referenceError ? '' : trim($input);
$ref = lg_sanitize($lookupRef);

if ($lookupRef !== '') {
    $db = lg_getDB();

    // A processed visa contains the current status of the original inquiry.
    $stmt = $db->prepare("SELECT applicant_name, reference_number, country, visa_type, application_status AS status, created_at FROM visas WHERE reference_number = ? ORDER BY id DESC LIMIT 1");
    $stmt->execute([$lookupRef]);
    $result = $stmt->fetch();

    // New inquiries are trackable before a processed visa record is created.
    if (!$result) {
        $stmt = $db->prepare("SELECT applicant_name, reference_number, country, visa_type, status, created_at FROM visa_requests WHERE reference_number = ? ORDER BY id DESC LIMIT 1");
        $stmt->execute([$lookupRef]);
        $result = $stmt->fetch();
    }
}

include __DIR__ . '/../includes/header.php';
?>

    <section class="form-page">
        <div class="container">
            <div class="form-container application-tracking" style="max-width: 600px;">
                <h2>🔍 Track Your Application</h2>
                <p class="subtitle">Enter your reference number to check the status of your application</p>

                <form method="GET">
                    <div class="form-group">
                        <label for="tracking-reference">Reference Number</label>
                        <input id="tracking-reference" type="text" name="ref" value="<?= $ref ?>" placeholder="e.g., REF-A1B2C3D4" required maxlength="50" aria-invalid="<?= $referenceError ? 'true' : 'false' ?>" <?= $referenceError ? 'aria-describedby="tracking-error"' : '' ?>>
                    </div>
                    <button type="submit" class="btn btn-primary" style="width:100%;">Track Application</button>
                </form>

                <?php if ($referenceError): ?>
                    <div id="tracking-error" class="alert alert-warning" role="alert" style="margin-top: 20px;"><?= $referenceError ?></div>
                <?php endif; ?>

                <?php if ($lookupRef !== '' && !$result): ?>
                    <div class="alert alert-warning" role="alert" style="margin-top: 20px;">
                        <strong>Not Found!</strong> No application found with reference number: <?= $ref ?>
                    </div>
                <?php endif; ?>

                <?php if ($result): ?>
                    <div class="track-result status-<?= $result['status'] ?>" style="margin-top: 20px;">
                        <h3 style="margin-bottom: 15px;">Application Details</h3>
                        <table style="width:100%;">
                            <tr>
                                <td><strong>Applicant:</strong></td>
                                <td><?= lg_sanitize($result['applicant_name']) ?></td>
                            </tr>
                            <tr>
                                <td><strong>Reference:</strong></td>
                                <td><?= lg_sanitize($result['reference_number']) ?></td>
                            </tr>
                            <?php if (!empty($result['country'])): ?>
                            <tr>
                                <td><strong>Country:</strong></td>
                                <td><?= lg_sanitize($result['country']) ?></td>
                            </tr>
                            <?php endif; ?>
                            <?php if (!empty($result['visa_type'])): ?>
                            <tr>
                                <td><strong>Visa Type:</strong></td>
                                <td><?= ucfirst(lg_sanitize($result['visa_type'])) ?></td>
                            </tr>
                            <?php endif; ?>
                            <tr>
                                <td><strong>Status:</strong></td>
                                <td>
                                    <span class="status-badge status-<?= $result['status'] ?>">
                                        <?= ucfirst($result['status']) ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td><strong>Submitted:</strong></td>
                                <td><?= date('M d, Y', strtotime($result['created_at'])) ?></td>
                            </tr>
                        </table>

                        <?php if ($result['status'] === 'new' || $result['status'] === 'pending'): ?>
                            <p style="margin-top: 15px; color: #856404;"><i class="fas fa-clock"></i> Your application is being reviewed. We will contact you soon.</p>
                        <?php elseif ($result['status'] === 'processing'): ?>
                            <p style="margin-top: 15px; color: #0c5460;"><i class="fas fa-spinner fa-spin"></i> Your application is currently being processed.</p>
                        <?php elseif ($result['status'] === 'approved'): ?>
                            <p style="margin-top: 15px; color: #155724;"><i class="fas fa-check-circle"></i> Congratulations! Your application has been approved.</p>
                        <?php elseif ($result['status'] === 'rejected'): ?>
                            <p style="margin-top: 15px; color: #721c24;"><i class="fas fa-times-circle"></i> Unfortunately, your application was rejected. Please contact us for more details.</p>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>
