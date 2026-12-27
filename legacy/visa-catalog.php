<?php
$pageTitle = 'Our Visa Services - London Gate-KRD';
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
    <section class="hero" style="background: linear-gradient(135deg, #003366 0%, #004d99 100%); padding: 60px 0;">
        <div class="container">
            <h1 style="color: white; margin-bottom: 10px;">Our Visa Services</h1>
            <p style="color: rgba(255,255,255,0.9); font-size: 18px;">Browse our comprehensive range of visa services for 50+ countries worldwide. Select any visa to view pricing, processing time, validity, and required documents.</p>
        </div>
    </section>

    <!-- Visa Catalog Section -->
    <section class="section">
        <div class="container">
            <!-- Search & Filter -->
            <div style="margin-bottom: 40px;">
                <div style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center; margin-bottom: 25px;">
                    <div style="flex: 1; min-width: 250px;">
                        <input type="text" id="visaSearch" placeholder="🔍 Search by country..." style="padding: 12px 15px; border: 2px solid #003366; border-radius: 5px; width: 100%; font-size: 14px;">
                    </div>
                </div>
                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                    <button onclick="filterVisas('all')" class="category-filter active" style="padding: 10px 15px; background: #003366; color: white; border: none; border-radius: 20px; cursor: pointer; font-weight: 600; transition: all 0.3s;">All visas</button>
                    <?php foreach ($categoryLabels as $key => $label): 
                        $shortLabel = strpos($label, ' ') ? substr($label, strpos($label, ' ') + 1) : $label;
                    ?>
                        <button onclick="filterVisas('<?= $key ?>')" class="category-filter" style="padding: 10px 15px; background: #f0f0f0; color: #333; border: none; border-radius: 20px; cursor: pointer; font-weight: 500; transition: all 0.3s;"><?= $shortLabel ?></button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Visa Categories -->
            <?php foreach ($categoryLabels as $category => $categoryLabel): 
                $categoryVisas = array_filter($allVisas, fn($v) => $v['category'] === $category);
                if (empty($categoryVisas)) continue;
            ?>
                <div class="visa-category" data-category="<?= $category ?>">
                    <h3 style="margin: 40px 0 25px; padding-bottom: 15px; border-bottom: 3px solid #003366; color: #003366; font-size: 22px; font-weight: 700;">
                        <?= $categoryLabel ?>
                    </h3>
                    
                    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 20px; margin-bottom: 20px;">
                        <?php foreach ($categoryVisas as $visa): ?>
                            <div class="visa-card visa-item" data-country="<?= strtolower($visa['country']) ?>" style="background: white; border-radius: 10px; overflow: hidden; box-shadow: 0 2px 8px rgba(0,0,0,0.1); transition: all 0.3s ease; cursor: pointer;">
                                <!-- Header -->
                                <div style="background: linear-gradient(135deg, #003366 0%, #004d99 100%); color: white; padding: 20px;">
                                    <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 10px;">
                                        <div>
                                            <h4 style="margin: 0; font-size: 18px; font-weight: 600;"><?= htmlspecialchars($visa['country']) ?></h4>
                                            <p style="margin: 5px 0 0; font-size: 13px; opacity: 0.9;"><?= htmlspecialchars($visa['visa_type']) ?></p>
                                        </div>
                                        <span style="font-size: 24px; opacity: 0.7;">↗</span>
                                    </div>
                                </div>

                                <!-- Content -->
                                <div style="background: white; padding: 20px;">
                                    <!-- Price Box -->
                                    <?php if (!empty($visa['price']) && $visa['price'] != 'Contact us'): ?>
                                        <div style="background: linear-gradient(135deg, #003366 0%, #004d99 100%); color: white; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 15px;">
                                            <p style="font-size: 12px; margin: 0; opacity: 0.9;">Price</p>
                                            <h3 style="margin: 5px 0 0; font-size: 24px; font-weight: 700;"><?= htmlspecialchars($visa['price']) ?></h3>
                                        </div>
                                    <?php else: ?>
                                        <div style="background: linear-gradient(135deg, #ff9800 0%, #ffb74d 100%); color: white; padding: 15px; border-radius: 8px; text-align: center; margin-bottom: 15px; font-weight: 600;">
                                            <?= htmlspecialchars($visa['price'] ?? 'Contact us') ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Details Grid -->
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px; font-size: 13px;">
                                        <div>
                                            <p style="margin: 0; color: #666; font-size: 11px; text-transform: uppercase; font-weight: 600;">Processing</p>
                                            <p style="margin: 5px 0 0; color: #333; font-weight: 500;"><?= htmlspecialchars($visa['processing_time'] ?? 'N/A') ?></p>
                                        </div>
                                        <div>
                                            <p style="margin: 0; color: #666; font-size: 11px; text-transform: uppercase; font-weight: 600;">Validity</p>
                                            <p style="margin: 5px 0 0; color: #333; font-weight: 500;"><?= htmlspecialchars($visa['validity'] ?? 'N/A') ?></p>
                                        </div>
                                        <div>
                                            <p style="margin: 0; color: #666; font-size: 11px; text-transform: uppercase; font-weight: 600;">Max Stay</p>
                                            <p style="margin: 5px 0 0; color: #333; font-weight: 500;"><?= htmlspecialchars($visa['max_stay'] ?? 'N/A') ?></p>
                                        </div>
                                    </div>

                                    <!-- Alert Notice -->
                                    <?php if (!empty($visa['alert_note'])): ?>
                                        <div style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 12px; border-radius: 4px; margin-bottom: 15px; font-size: 13px; color: #856404;">
                                            <strong>⚠️ Alert:</strong> <?= htmlspecialchars($visa['alert_note']) ?>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Notes -->
                                    <?php if (!empty($visa['note'])): ?>
                                        <p style="font-size: 13px; color: #666; font-style: italic; margin: 0 0 15px; padding: 12px; background: #f5f5f5; border-radius: 4px;">
                                            <?= htmlspecialchars($visa['note']) ?>
                                        </p>
                                    <?php endif; ?>

                                    <!-- Required Documents -->
                                    <?php if (isset($visaDocuments[$visa['id']]) && !empty($visaDocuments[$visa['id']])): ?>
                                        <div style="margin-bottom: 15px;">
                                            <p style="margin: 0 0 8px; color: #666; font-size: 12px; text-transform: uppercase; font-weight: 600;">Required Documents</p>
                                            <ul style="margin: 0; padding: 0 0 0 20px; font-size: 12px; color: #555; line-height: 1.8;">
                                                <?php foreach (array_slice($visaDocuments[$visa['id']], 0, 5) as $doc): ?>
                                                    <li><?= htmlspecialchars($doc) ?></li>
                                                <?php endforeach; ?>
                                                <?php if (count($visaDocuments[$visa['id']]) > 5): ?>
                                                    <li style="color: #003366; font-weight: 600;">+ <?= count($visaDocuments[$visa['id']]) - 5 ?> more</li>
                                                <?php endif; ?>
                                            </ul>
                                        </div>
                                    <?php endif; ?>

                                    <!-- Contact Buttons -->
                                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                                        <a href="https://wa.me/9647501874006?text=Hi%20I'm%20interested%20in%20<?= urlencode($visa['country']) ?>%20<?= urlencode($visa['visa_type']) ?>" target="_blank" class="btn" style="background: #25D366; color: white; text-decoration: none; padding: 10px; border-radius: 5px; text-align: center; font-size: 12px; border: none; cursor: pointer; font-weight: 600; transition: all 0.3s;">
                                            <i class="fab fa-whatsapp"></i> WhatsApp
                                        </a>
                                        <a href="mailto:info@londongate-travel.com?subject=<?= urlencode($visa['country']) ?>%20<?= urlencode($visa['visa_type']) ?>" class="btn" style="background: #EA4335; color: white; text-decoration: none; padding: 10px; border-radius: 5px; text-align: center; font-size: 12px; border: none; cursor: pointer; font-weight: 600; transition: all 0.3s;">
                                            <i class="fas fa-envelope"></i> Email
                                        </a>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endforeach; ?>

            <!-- CTA Section -->
            <div style="background: linear-gradient(135deg, #003366 0%, #004d99 100%); color: white; padding: 40px; border-radius: 10px; text-align: center; margin-top: 50px;">
                <h3 style="margin: 0 0 15px; font-size: 24px;">Ready to Apply?</h3>
                <p style="margin: 0 0 20px; opacity: 0.9; font-size: 16px;">Contact us or start your visa application now</p>
                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <a href="<?= APP_URL ?>/customer/visa_services.php" class="btn" style="background: white; color: #003366; text-decoration: none; padding: 12px 30px; border-radius: 5px; font-weight: 600; cursor: pointer; border: none;">
                        Apply Now
                    </a>
                    <a href="<?= APP_URL ?>/contact.php" class="btn" style="background: rgba(255,255,255,0.2); color: white; text-decoration: none; padding: 12px 30px; border-radius: 5px; font-weight: 600; cursor: pointer; border: 2px solid white;">
                        Contact Us
                    </a>
                </div>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/includes/footer.php'; ?>

<script>
function filterVisas(category) {
    // Update active button
    document.querySelectorAll('.category-filter').forEach(btn => btn.classList.remove('active'));
    event.target.classList.add('active');
    
    // Show/hide categories
    document.querySelectorAll('.visa-category').forEach(cat => {
        if (category === 'all' || cat.dataset.category === category) {
            cat.style.display = 'block';
        } else {
            cat.style.display = 'none';
        }
    });
    
    // Reset search
    document.getElementById('visaSearch').value = '';
}

// Search functionality
document.getElementById('visaSearch')?.addEventListener('keyup', function(e) {
    const query = e.target.value.toLowerCase();
    
    // Show all categories first
    document.querySelectorAll('.visa-category').forEach(cat => cat.style.display = 'block');
    
    // Filter visas
    document.querySelectorAll('.visa-item').forEach(visa => {
        const country = visa.dataset.country.toLowerCase();
        if (query === '' || country.includes(query)) {
            visa.style.display = 'block';
        } else {
            visa.style.display = 'none';
        }
    });
    
    // Hide categories with no visible visas
    document.querySelectorAll('.visa-category').forEach(cat => {
        const visibleCount = cat.querySelectorAll('.visa-item:not([style*="display: none"])').length;
        if (visibleCount === 0) {
            cat.style.display = 'none';
        }
    });
});

// Add hover effects
document.querySelectorAll('.visa-card').forEach(card => {
    card.addEventListener('mouseenter', function() {
        this.style.transform = 'translateY(-5px)';
        this.style.boxShadow = '0 8px 20px rgba(0,0,0,0.15)';
    });
    card.addEventListener('mouseleave', function() {
        this.style.transform = 'translateY(0)';
        this.style.boxShadow = '0 2px 8px rgba(0,0,0,0.1)';
    });
});

// Add active button styling
document.querySelectorAll('.category-filter').forEach(btn => {
    btn.addEventListener('click', function() {
        if (this.classList.contains('active')) {
            this.style.background = '#003366';
            this.style.color = 'white';
        } else {
            this.style.background = '#f0f0f0';
            this.style.color = '#333';
        }
    });
});
</script>
