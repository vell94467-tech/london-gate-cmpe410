<?php
$pageTitle = 'Visa Services - Professional Visa Solutions';
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/sidebar.php';

// Load visas from JSON
$visasFile = __DIR__ . '/visas_data.json';
$visas = [];
$visasByCategory = [];

if (file_exists($visasFile)) {
    $data = json_decode(file_get_contents($visasFile), true);
    $visas = $data['visas'] ?? [];
    
    // Group by category
    foreach ($visas as $visa) {
        $cat = $visa['g'] ?? 'other';
        if (!isset($visasByCategory[$cat])) {
            $visasByCategory[$cat] = [];
        }
        $visasByCategory[$cat][] = $visa;
    }
}

// Check if user is company (optional feature)
$isCompany = false;
$showCompanyPrice = isset($_GET['view']) && $_GET['view'] === 'company';

?>

<style>
/* Professional Visa Display Styles */
:root {
    --primary: #1A3A52;
    --accent: #C8A882;
    --secondary: #2C5A7B;
    --text: #34495E;
    --text-light: #7F8C8D;
    --border: #D5DCE3;
    --bg: #F7F9FC;
}

body {
    background: var(--bg);
}

.visa-page-container {
    max-width: 1200px;
    margin: 0 auto;
    padding: 30px 20px;
}

.page-header {
    text-align: center;
    margin-bottom: 50px;
    padding-bottom: 30px;
    border-bottom: 2px solid var(--accent);
}

.page-header h1 {
    color: var(--primary);
    font-size: 36px;
    margin-bottom: 10px;
    font-weight: 700;
    letter-spacing: -0.5px;
}

.page-header p {
    color: var(--text-light);
    font-size: 16px;
    max-width: 600px;
    margin: 0 auto;
    line-height: 1.6;
}

.pricing-toggle {
    text-align: center;
    margin-bottom: 30px;
}

.toggle-btn {
    background: var(--white);
    border: 2px solid var(--primary);
    color: var(--primary);
    padding: 10px 20px;
    border-radius: 6px;
    cursor: pointer;
    font-weight: 600;
    margin: 0 5px;
    transition: all 0.3s;
}

.toggle-btn.active {
    background: var(--primary);
    color: var(--white);
}

.toggle-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(26, 58, 82, 0.15);
}

.category-section {
    margin-bottom: 50px;
}

.category-title {
    font-size: 22px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 25px;
    padding-bottom: 12px;
    border-bottom: 3px solid var(--accent);
    display: flex;
    align-items: center;
    gap: 10px;
}

.visa-grid {
    display: grid;
    grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
    gap: 24px;
    margin-bottom: 40px;
}

.visa-card {
    background: var(--white);
    border: 1px solid var(--border);
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 2px 12px rgba(26, 58, 82, 0.08);
    transition: all 0.3s;
    border-top: 4px solid var(--accent);
}

.visa-card:hover {
    transform: translateY(-8px);
    box-shadow: 0 8px 24px rgba(26, 58, 82, 0.12);
    border-top-color: var(--primary);
}

.visa-card-header {
    padding: 20px;
    text-align: center;
    border-bottom: 1px solid var(--border);
    background: linear-gradient(135deg, rgba(26, 58, 82, 0.03) 0%, rgba(200, 168, 130, 0.03) 100%);
}

.visa-flag {
    font-size: 42px;
    margin-bottom: 10px;
    display: block;
}

.visa-country {
    font-size: 18px;
    font-weight: 700;
    color: var(--primary);
    margin-bottom: 4px;
}

.visa-type {
    font-size: 12px;
    color: var(--text-light);
    text-transform: uppercase;
    letter-spacing: 0.5px;
    font-weight: 600;
}

.visa-card-body {
    padding: 20px;
}

.visa-info-row {
    display: flex;
    align-items: flex-start;
    gap: 12px;
    margin-bottom: 14px;
    font-size: 13px;
}

.visa-info-label {
    font-weight: 700;
    color: var(--primary);
    min-width: 60px;
    text-transform: uppercase;
    font-size: 11px;
    letter-spacing: 0.3px;
}

.visa-info-value {
    color: var(--text);
    line-height: 1.5;
    flex: 1;
}

.visa-price-box {
    background: linear-gradient(135deg, #f7f9fc 0%, #f0f3f8 100%);
    padding: 16px;
    border-radius: 8px;
    margin: 16px 0;
    text-align: center;
    border-left: 3px solid var(--accent);
}

.price-label {
    font-size: 11px;
    text-transform: uppercase;
    color: var(--text-light);
    letter-spacing: 0.5px;
    font-weight: 600;
    margin-bottom: 6px;
}

.price-value {
    font-size: 24px;
    font-weight: 700;
    color: var(--primary);
}

.price-note {
    font-size: 10px;
    color: var(--text-light);
    margin-top: 4px;
}

.document-list {
    margin-top: 16px;
    padding-top: 16px;
    border-top: 1px solid var(--border);
}

.document-list-title {
    font-size: 12px;
    font-weight: 700;
    color: var(--primary);
    text-transform: uppercase;
    letter-spacing: 0.3px;
    margin-bottom: 10px;
}

.documents {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
}

.doc-badge {
    background: #E8F1F7;
    color: var(--primary);
    padding: 4px 10px;
    border-radius: 4px;
    font-size: 11px;
    font-weight: 600;
    white-space: nowrap;
}

.card-footer {
    padding: 16px 20px;
    border-top: 1px solid var(--border);
    background: #f7f9fc;
    display: flex;
    gap: 10px;
}

.btn-small {
    flex: 1;
    padding: 10px 12px;
    border: none;
    border-radius: 6px;
    cursor: pointer;
    font-size: 12px;
    font-weight: 600;
    transition: all 0.3s;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
}

.btn-apply {
    background: var(--primary);
    color: var(--white);
}

.btn-apply:hover {
    background: #0F2437;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(26, 58, 82, 0.2);
}

.btn-info {
    background: var(--accent);
    color: var(--white);
}

.btn-info:hover {
    background: #B8956D;
    transform: translateY(-2px);
    box-shadow: 0 4px 12px rgba(200, 168, 130, 0.2);
}

.empty-state {
    text-align: center;
    padding: 60px 20px;
    color: var(--text-light);
}

.empty-state h3 {
    color: var(--text);
    margin-bottom: 10px;
}

@media (max-width: 768px) {
    .visa-grid {
        grid-template-columns: 1fr;
    }

    .category-title {
        font-size: 18px;
    }

    .page-header h1 {
        font-size: 28px;
    }

    .card-footer {
        flex-direction: column;
    }
}
</style>

<div class="visa-page-container">
    <!-- Page Header -->
    <div class="page-header">
        <h1>✈️ Visa Services</h1>
        <p>Professional visa solutions for your international travel. Browse our comprehensive range of visa services with transparent pricing and fast processing.</p>
    </div>

    <!-- Pricing View Toggle (Optional) -->
    <div class="pricing-toggle">
        <span style="color: var(--text-light); font-weight: 600; margin-right: 20px;">View Pricing:</span>
        <a href="?view=customer" class="toggle-btn <?php echo !$showCompanyPrice ? 'active' : ''; ?>">
            👤 Customer Pricing
        </a>
        <a href="?view=company" class="toggle-btn <?php echo $showCompanyPrice ? 'active' : ''; ?>">
            🏢 Company Pricing
        </a>
    </div>

    <!-- Display all visas grouped by category -->
    <?php if (empty($visas)): ?>
        <div class="empty-state">
            <h3>No Visa Services Available</h3>
            <p>We're currently updating our visa services. Please check back soon.</p>
        </div>
    <?php else: ?>
        <?php foreach ($visasByCategory as $category => $categoryVisas): ?>
            <div class="category-section">
                <div class="category-title">
                    <!-- Category emoji based on type -->
                    <?php 
                    $categoryEmojis = [
                        'schengen' => '🇪🇺',
                        'gulf' => '🌴',
                        'uk' => '🇬🇧',
                        'americas' => '🌎',
                        'asia' => '🌏',
                        'africa' => '🌍'
                    ];
                    $emoji = $categoryEmojis[$category] ?? '🌐';
                    ?>
                    <?php echo $emoji; ?> 
                    <?php 
                    $categoryNames = [
                        'schengen' => 'Schengen Europe',
                        'gulf' => 'Gulf Countries',
                        'uk' => 'United Kingdom',
                        'americas' => 'Americas',
                        'asia' => 'Asia',
                        'africa' => 'Africa'
                    ];
                    echo $categoryNames[$category] ?? ucfirst($category);
                    ?>
                </div>

                <div class="visa-grid">
                    <?php foreach ($categoryVisas as $visa): ?>
                        <div class="visa-card">
                            <!-- Card Header -->
                            <div class="visa-card-header">
                                <span class="visa-flag"><?php echo $visa['flag'] ?? '🌐'; ?></span>
                                <div class="visa-country"><?php echo htmlspecialchars($visa['name'] ?? ''); ?></div>
                                <div class="visa-type"><?php echo htmlspecialchars($visa['type'] ?? ''); ?></div>
                            </div>

                            <!-- Card Body -->
                            <div class="visa-card-body">
                                <!-- Processing Time -->
                                <?php if (!empty($visa['proc'])): ?>
                                    <div class="visa-info-row">
                                        <div class="visa-info-label">⏱️ Process</div>
                                        <div class="visa-info-value"><?php echo htmlspecialchars($visa['proc']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <!-- Validity -->
                                <?php if (!empty($visa['val'])): ?>
                                    <div class="visa-info-row">
                                        <div class="visa-info-label">📅 Valid</div>
                                        <div class="visa-info-value"><?php echo htmlspecialchars($visa['val']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <!-- Stay Duration -->
                                <?php if (!empty($visa['stay'])): ?>
                                    <div class="visa-info-row">
                                        <div class="visa-info-label">🏨 Stay</div>
                                        <div class="visa-info-value"><?php echo htmlspecialchars($visa['stay']); ?></div>
                                    </div>
                                <?php endif; ?>

                                <!-- Price -->
                                <div class="visa-price-box">
                                    <div class="price-label">
                                        <?php echo $showCompanyPrice ? '💼 Company Price' : '👤 Customer Price'; ?>
                                    </div>
                                    <div class="price-value">
                                        <?php 
                                        if ($showCompanyPrice && !empty($visa['coPrice'])) {
                                            echo htmlspecialchars($visa['coPrice']);
                                        } else {
                                            echo htmlspecialchars($visa['price'] ?? 'Contact Us');
                                        }
                                        ?>
                                    </div>
                                    <?php if (!empty($visa['price']) && !empty($visa['coPrice']) && $showCompanyPrice): ?>
                                        <div class="price-note">
                                            Save <?php echo htmlspecialchars($visa['price']); ?> per application
                                        </div>
                                    <?php endif; ?>
                                </div>

                                <!-- Multiple Entry Option Badge -->
                                <?php if (!empty($visa['multi'])): ?>
                                    <div style="text-align: center; margin-top: 10px;">
                                        <span style="display: inline-block; background: #E8F7E8; color: #27AE60; padding: 6px 12px; border-radius: 4px; font-size: 11px; font-weight: 600;">
                                            ✓ Multiple Entry Option Available
                                        </span>
                                    </div>
                                <?php endif; ?>

                                <!-- Document List -->
                                <?php if (!empty($visa['docs']) && is_array($visa['docs']) && count($visa['docs']) > 0): ?>
                                    <div class="document-list">
                                        <div class="document-list-title">📋 Required Documents</div>
                                        <div class="documents">
                                            <?php foreach ($visa['docs'] as $doc): ?>
                                                <span class="doc-badge"><?php echo htmlspecialchars($doc); ?></span>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>

                            <!-- Card Footer -->
                            <div class="card-footer">
                                <a href="#" class="btn-small btn-apply">Apply Now</a>
                                <a href="#" class="btn-small btn-info">Details</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>
