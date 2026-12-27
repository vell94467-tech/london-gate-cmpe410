<?php
$pageTitle = 'Visa Services - London Gate-KRD';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

// Get database connection
$db = lg_getDB();

// Get all active visa services organized by category
$stmt = $db->query("
    SELECT * FROM visa_services 
    WHERE is_active = 1 AND is_deleted = 0 
    ORDER BY category, country, visa_type
");
$allVisas = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Group visas by country (consolidate multiple visa types per country)
$visasByCountry = [];
$countryMetadata = []; // Store metadata for each country (flag, category, etc)

foreach ($allVisas as $visa) {
    $country = $visa['country'];
    
    if (!isset($visasByCountry[$country])) {
        $visasByCountry[$country] = [];
        // Store country metadata on first encounter
        $countryMetadata[$country] = [
            'flag_emoji' => $visa['flag_emoji'],
            'category' => $visa['category'],
            'id' => $visa['id']  // Use first id as primary
        ];
    }
    
    $visasByCountry[$country][] = $visa;
}

// Group visas by category
$visasByCategory = [];
$categoryLabels = [
    'gulf' => '🌴 Gulf Countries',
    'schengen' => '🇪🇺 Schengen Europe',
    'europe' => '🇬🇧 United Kingdom',
    'americas' => '🌎 Americas',
    'asia' => '🌏 Asia',
    'africa' => '🌍 Africa',
    'pacific' => '🌊 Pacific'
];

foreach ($allVisas as $visa) {
    $cat = $visa['category'] ?? 'other';
    if (!isset($visasByCategory[$cat])) {
        $visasByCategory[$cat] = [];
    }
    $visasByCategory[$cat][] = $visa;
}

// Get documents for each visa
$visaDocs = [];
$docStmt = $db->query("
    SELECT service_id, GROUP_CONCAT(document_name, '|') as doc_list 
    FROM visa_service_documents 
    GROUP BY service_id
");
foreach ($docStmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $visaDocs[$row['service_id']] = explode('|', $row['doc_list']);
}

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $applicant_name = lg_sanitize($_POST['applicant_name'] ?? '');
    $phone = lg_sanitize($_POST['phone'] ?? '');
    $country = lg_sanitize($_POST['country'] ?? '');
    $visa_type = lg_sanitize($_POST['visa_type'] ?? '');
    $notes = lg_sanitize($_POST['notes'] ?? '');
    $passport_file = '';

    if (empty($applicant_name) || empty($country) || empty($visa_type)) {
        $error = 'Please fill in all required fields.';
    } else {
        // Handle passport file upload
        if (!empty($_FILES['passport']['name'])) {
            $upload = lg_uploadFile($_FILES['passport'], 'visas');
            if ($upload['success']) {
                $passport_file = $upload['filename'];
            } else {
                $error = $upload['error'];
            }
        }

        if (empty($error)) {
            $ref = lg_generateRefNumber();
            $stmt = $db->prepare("INSERT INTO visa_requests (applicant_name, phone, country, visa_type, passport_file, reference_number, notes) VALUES (?, ?, ?, ?, ?, ?, ?)");
            $stmt->execute([$applicant_name, $phone, $country, $visa_type, $passport_file, $ref, $notes]);

            $waLink = lg_notifyOwnerWhatsApp('Visa', [
                'Name' => $applicant_name,
                'Phone' => $phone,
                'Country' => $country,
                'Visa Type' => $visa_type,
                'Reference' => $ref
            ]);

            $success = "Your visa application has been submitted! Your reference number is: <strong>$ref</strong>. Please save it to track your application.<br><br><a href=\"$waLink\" target=\"_blank\" class=\"btn btn-primary\" style=\"background:#25d366;border-color:#25d366;\"><i class=\"fab fa-whatsapp\"></i> Contact Us on WhatsApp Now</a>";
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

    <!-- Corporate Professional Hero -->
    <section style="background: linear-gradient(135deg, #1a1f3a 0%, #16213e 100%); padding: 80px 20px; color: white; text-align: center;">
        <div class="container">
            <h1 style="font-size: 48px; margin: 0 0 10px 0; font-weight: 800; letter-spacing: 0.5px;">Visa Services</h1>
            <p style="font-size: 18px; margin: 0 0 10px 0; opacity: 0.9; font-weight: 300;">Professional visa solutions for 50+ countries</p>
            <p style="font-size: 14px; margin: 0 0 40px 0; opacity: 0.85;"><a href="<?= APP_URL ?>/customer/visa_guide.html" style="color: #d4af37; text-decoration: none; font-weight: 600; border-bottom: 1px solid #d4af37; padding-bottom: 2px;">📋 View Complete Visa Guide & Pricing</a></p>
            
            <!-- Premium Search Bar -->
            <div style="background: rgba(255,255,255,0.1); border: 1px solid rgba(255,255,255,0.2); border-radius: 8px; padding: 16px; max-width: 500px; margin: 0 auto; display: flex; gap: 12px; align-items: center; backdrop-filter: blur(10px); box-shadow: 0 8px 32px rgba(0,0,0,0.2);">
                <i class="fas fa-search" style="color: #d4af37; font-size: 16px;"></i>
                <input type="text" id="visaSearch" placeholder="Search by country..." 
                       style="flex: 1; border: none; outline: none; padding: 8px 0; font-size: 15px; font-family: 'Poppins', sans-serif; background: transparent; color: white;">
            </div>
        </div>
    </section>

    <!-- Professional Filter Section -->
    <section style="background: #f8f9fb; padding: 30px 20px; border-bottom: 1px solid #e0e0e0;">
        <div class="container">
            <div style="display: flex; gap: 8px; flex-wrap: wrap; align-items: center; justify-content: center;">
                <button onclick="filterByRegion('all')" class="filter-btn active" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #1a1f3a; background: #1a1f3a; color: white; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">All Countries</button>
                <button onclick="filterByRegion('gulf')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">Gulf</button>
                <button onclick="filterByRegion('schengen')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">Schengen</button>
                <button onclick="filterByRegion('europe')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">UK</button>
                <button onclick="filterByRegion('americas')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">Americas</button>
                <button onclick="filterByRegion('asia')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">Asia</button>
                <button onclick="filterByRegion('africa')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">Africa</button>
                <button onclick="filterByRegion('pacific')" class="filter-btn" style="padding: 10px 18px; border-radius: 6px; border: 1px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s; font-size: 13px;">Pacific</button>
            </div>
        </div>
    </section>
            
            <!-- Search Card -->
            <div style="background: white; border-radius: 12px; padding: 25px; max-width: 600px; margin: 0 auto; box-shadow: 0 10px 30px rgba(0,0,0,0.2);">
                <form method="GET" style="display: flex; gap: 10px; flex-wrap: wrap; align-items: center;">
                    <div style="flex: 1; min-width: 250px;">
                        <input type="text" id="visaSearch" placeholder="Search by country (e.g., UAE, UK, USA)..." 
                               style="width: 100%; padding: 14px 18px; border: 2px solid #e0e0e0; border-radius: 8px; font-size: 15px; font-family: 'Poppins', sans-serif;">
                    </div>
                    <button type="button" onclick="document.querySelector('#visaSearch').focus()" style="background: #0C447C; color: white; padding: 14px 28px; border: none; border-radius: 8px; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">
                        <i class="fas fa-search"></i> Search
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- Filter Section -->
    <section style="background: #f5f7fa; padding: 30px 20px; border-bottom: 1px solid #e0e0e0;">
        <div class="container">
            <div style="display: flex; gap: 12px; flex-wrap: wrap; align-items: center;">
                <span style="font-weight: 600; color: #333;">Filter by region:</span>
                <button onclick="filterByRegion('all')" class="filter-btn active" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #0C447C; background: #0C447C; color: white; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">All 50+</button>
                <button onclick="filterByRegion('gulf')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🌍 Gulf</button>
                <button onclick="filterByRegion('schengen')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🇪🇺 Schengen</button>
                <button onclick="filterByRegion('europe')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🇬🇧 UK</button>
                <button onclick="filterByRegion('americas')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🌎 Americas</button>
                <button onclick="filterByRegion('asia')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🌏 Asia</button>
                <button onclick="filterByRegion('africa')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🌍 Africa</button>
                <button onclick="filterByRegion('pacific')" class="filter-btn" style="padding: 8px 16px; border-radius: 20px; border: 2px solid #ddd; background: white; color: #333; font-weight: 600; cursor: pointer; font-family: 'Poppins', sans-serif;">🏝️ Pacific</button>
            </div>
        </div>
    </section>

    <!-- Professional Visa Cards Section -->
    <section style="background: white; padding: 60px 20px;">
        <div class="container">
            <!-- Visa Grid -->
            <div style="display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 24px;">
                <?php foreach ($allVisas as $visa): ?>
                    <div class="visa-card-corporate" data-region="<?= $visa['category'] ?>" data-country="<?= strtolower($visa['country']) ?>" 
                         style="background: white; border: 1px solid #e8e8e8; border-radius: 8px; overflow: hidden; transition: all 0.3s ease; cursor: pointer; box-shadow: 0 2px 12px rgba(0,0,0,0.06); display: flex; flex-direction: column;">
                        
                        <!-- Card Header with Flag -->
                        <div style="background: linear-gradient(135deg, #1a1f3a 0%, #16213e 100%); padding: 20px; color: white; display: flex; align-items: center; gap: 12px;">
                            <div style="font-size: 44px; min-width: 50px; text-align: center; line-height: 1;">
                                <?= htmlspecialchars($visa['flag_emoji'] ?? '🏳') ?>
                            </div>
                            <div style="flex: 1;">
                                <h3 style="margin: 0; font-size: 18px; font-weight: 700;"><?= htmlspecialchars($visa['country']) ?></h3>
                                <p style="margin: 4px 0 0 0; font-size: 12px; opacity: 0.85;"><?= htmlspecialchars($visa['visa_type']) ?></p>
                            </div>
                            <div style="background: #d4af37; color: #1a1f3a; padding: 6px 12px; border-radius: 4px; font-weight: 700; font-size: 13px; min-width: fit-content;">
                                <?= htmlspecialchars($visa['price']) ?>
                            </div>
                        </div>

                        <!-- Card Body -->
                        <div style="padding: 20px; flex: 1; display: flex; flex-direction: column;">
                            <!-- Quick Info Grid -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 12px; margin-bottom: 16px;">
                                <div style="background: #f8f9fb; padding: 12px; border-radius: 6px; border-left: 3px solid #d4af37;">
                                    <div style="font-size: 11px; color: #999; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Processing</div>
                                    <div style="font-size: 13px; font-weight: 700; color: #1a1f3a;">
                                        <?= htmlspecialchars($visa['processing_time']) ?>
                                    </div>
                                </div>
                                <div style="background: #f8f9fb; padding: 12px; border-radius: 6px; border-left: 3px solid #d4af37;">
                                    <div style="font-size: 11px; color: #999; text-transform: uppercase; font-weight: 700; margin-bottom: 4px;">Validity</div>
                                    <div style="font-size: 13px; font-weight: 700; color: #1a1f3a;">
                                        <?= htmlspecialchars($visa['validity']) ?>
                                    </div>
                                </div>
                            </div>

                            <!-- Max Stay -->
                            <div style="background: #f0f4ff; padding: 10px 12px; margin-bottom: 12px; border-radius: 6px; border-left: 3px solid #1a1f3a; font-size: 12px; color: #333;">
                                <strong>Max Stay:</strong> <?= htmlspecialchars($visa['max_stay']) ?>
                            </div>

                            <!-- Alert if exists -->
                            <?php if (!empty($visa['alert_note'])): ?>
                                <div style="background: #fff3e0; border-left: 3px solid #ff9800; padding: 10px 12px; margin-bottom: 12px; border-radius: 6px; font-size: 12px; color: #e65100; font-weight: 600;">
                                    ⚠️ <?= htmlspecialchars($visa['alert_note']) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Note if exists -->
                            <?php if (!empty($visa['note'])): ?>
                                <div style="background: #f5f5f5; border-left: 3px solid #999; padding: 10px 12px; margin-bottom: 12px; border-radius: 6px; font-size: 12px; color: #555; font-style: italic;">
                                    <?= htmlspecialchars($visa['note']) ?>
                                </div>
                            <?php endif; ?>

                            <!-- Documents Count -->
                            <?php if (isset($visaDocs[$visa['id']])): ?>
                                <div style="font-size: 12px; color: #1a1f3a; margin-bottom: 16px; font-weight: 600;">
                                    📄 <strong><?= count($visaDocs[$visa['id']]) ?></strong> Required Documents
                                </div>
                            <?php endif; ?>

                            <!-- Action Buttons -->
                            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: auto;">
                                <a href="https://wa.me/9647501874006?text=Hello%20I'm%20interested%20in%20<?= urlencode($visa['country']) ?>%20<?= urlencode($visa['visa_type']) ?>" 
                                   target="_blank" style="background: #25D366; color: white; padding: 10px; border-radius: 6px; text-align: center; text-decoration: none; font-weight: 600; font-size: 12px; border: none; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s;">
                                    <i class="fab fa-whatsapp"></i> WhatsApp
                                </a>
                                <a href="mailto:info@londongate-travel.com?subject=<?= urlencode($visa['country'] . ' Visa') ?>" 
                                   style="background: #1a1f3a; color: white; padding: 10px; border-radius: 6px; text-align: center; text-decoration: none; font-weight: 600; font-size: 12px; border: none; cursor: pointer; font-family: 'Poppins', sans-serif; transition: all 0.3s;">
                                    <i class="fas fa-envelope"></i> Email
                                </a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <!-- No Results Message -->
            <div id="noResults" style="text-align: center; padding: 60px 20px; display: none;">
                <i class="fas fa-search" style="font-size: 48px; color: #ccc; margin-bottom: 15px; display: block;"></i>
                <h3 style="color: #666; font-size: 20px;">No visas found</h3>
                <p style="color: #999;">Try adjusting your search or filters</p>
            </div>
        </div>
    </section>

    <!-- Professional Contact Section -->
    <section id="contactInfo" style="background: linear-gradient(135deg, #1a1f3a 0%, #16213e 100%); color: white; padding: 60px 20px;">
        <div class="container">
            <h2 style="text-align: center; font-size: 32px; margin: 0 0 40px 0; font-weight: 700;">Get in Touch</h2>
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 30px;">
                <div style="text-align: center; transition: all 0.3s;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                    <i class="fas fa-phone" style="font-size: 32px; margin-bottom: 15px; display: block; color: #d4af37;"></i>
                    <h4 style="margin: 0 0 10px 0; font-size: 16px; font-weight: 700;">Call Us</h4>
                    <p style="margin: 0; font-size: 15px; opacity: 0.9;">+964 750 187 4006</p>
                </div>
                <div style="text-align: center; transition: all 0.3s;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                    <i class="fab fa-whatsapp" style="font-size: 32px; margin-bottom: 15px; display: block; color: #d4af37;"></i>
                    <h4 style="margin: 0 0 10px 0; font-size: 16px; font-weight: 700;">WhatsApp</h4>
                    <p style="margin: 0;"><a href="https://wa.me/9647501874006" target="_blank" style="color: #d4af37; text-decoration: none; font-size: 15px; font-weight: 600;">+964 750 187 4006</a></p>
                </div>
                <div style="text-align: center; transition: all 0.3s;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                    <i class="fas fa-envelope" style="font-size: 32px; margin-bottom: 15px; display: block; color: #d4af37;"></i>
                    <h4 style="margin: 0 0 10px 0; font-size: 16px; font-weight: 700;">Email</h4>
                    <p style="margin: 0;"><a href="mailto:info@londongate-travel.com" style="color: #d4af37; text-decoration: none; font-size: 15px; font-weight: 600;">info@londongate-travel.com</a></p>
                </div>
                <div style="text-align: center; transition: all 0.3s;" onmouseover="this.style.transform='translateY(-4px)'" onmouseout="this.style.transform='translateY(0)'">
                    <i class="fas fa-map-marker-alt" style="font-size: 32px; margin-bottom: 15px; display: block; color: #d4af37;"></i>
                    <h4 style="margin: 0 0 10px 0; font-size: 16px; font-weight: 700;">Location</h4>
                    <p style="margin: 0; font-size: 14px; line-height: 1.6; opacity: 0.9;">Erbil, 30m Road<br>Next to Parliament</p>
                </div>
            </div>
        </div>
    </section>
    </section>

    <!-- Professional Application Section -->
    <section style="background: #f8f9fb; padding: 60px 20px;">
        <div class="container">
            <div class="form-container" style="max-width: 700px; margin: 0 auto; background: white; padding: 50px; border-radius: 8px; box-shadow: 0 4px 20px rgba(0,0,0,0.08); border: 1px solid #e8e8e8;">
                <h2 style="font-size: 28px; color: #1a1f3a; margin: 0 0 8px 0; text-align: center; font-weight: 700;">
                    Visa Application Form
                </h2>
                <p style="text-align: center; color: #666; margin: 0 0 30px 0; font-size: 14px;">
                    Complete the form below and we'll review your application
                </p>

                <?php if ($success): ?>
                    <div class="alert alert-success"><?= $success ?></div>
                <?php endif; ?>
                <?php if ($error): ?>
                    <div class="alert alert-danger"><?= $error ?></div>
                <?php endif; ?>

                <form method="POST" enctype="multipart/form-data">
                    <div class="form-row">
                        <div class="form-group">
                            <label>Applicant Name *</label>
                            <input type="text" name="applicant_name" required placeholder="Full name as in passport">
                        </div>
                        <div class="form-group">
                            <label>Phone Number</label>
                            <input type="text" name="phone" placeholder="e.g., 0750 123 4567">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label>Country *</label>
                            <input type="text" name="country" required placeholder="e.g., Turkey, UK, USA">
                        </div>
                        <div class="form-group">
                            <label>Visa Type *</label>
                            <select name="visa_type" required>
                                <option value="">Select Type</option>
                                <option value="tourist">Tourist Visa</option>
                                <option value="business">Business Visa</option>
                                <option value="work">Work Visa</option>
                                <option value="student">Student Visa</option>
                                <option value="medical">Medical Visa</option>
                                <option value="transit">Transit Visa</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-group">
                        <label>Passport Copy (PDF, JPG, PNG - max 5MB)</label>
                        <input type="file" name="passport" accept=".pdf,.jpg,.jpeg,.png">
                    </div>
                    <div class="form-group">
                        <label>Additional Notes</label>
                        <textarea name="notes" placeholder="Any additional information..."></textarea>
                    </div>
                    <button type="submit" class="btn btn-secondary" style="width:100%;">Submit Application</button>
                </form>
            </div>
        </div>
    </section>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<style>
    .visa-card-corporate {
        box-shadow: 0 2px 12px rgba(0,0,0,0.06);
    }
    
    .visa-card-corporate:hover {
        transform: translateY(-4px);
        box-shadow: 0 8px 24px rgba(26,31,58,0.15);
        border-color: #d4af37;
    }

    .visa-card-corporate:hover div:first-child {
        background: linear-gradient(135deg, #16213e 0%, #0f1629 100%) !important;
    }

    .filter-btn {
        transition: all 0.3s ease;
    }

    .filter-btn:hover {
        border-color: #1a1f3a !important;
        box-shadow: 0 2px 8px rgba(26,31,58,0.1);
    }

    .filter-btn.active {
        background: #1a1f3a !important;
        color: white !important;
        border-color: #1a1f3a !important;
    }

    #visaSearch {
        color: white;
    }

    #visaSearch::placeholder {
        color: rgba(255,255,255,0.6);
    }

    @media (max-width: 768px) {
        .visa-card-corporate {
            margin: 0 auto;
        }

        .filter-btn {
            font-size: 12px;
            padding: 8px 14px;
        }
    }
</style>

<script>
    // Search functionality
    document.getElementById('visaSearch').addEventListener('keyup', function(e) {
        filterVisas();
    });

    function filterByRegion(region) {
        const filterBtns = document.querySelectorAll('.filter-btn');
        
        filterBtns.forEach(btn => {
            btn.classList.remove('active');
            btn.style.background = 'white';
            btn.style.color = '#333';
            btn.style.borderColor = '#ddd';
            
            // Check if this button matches the region
            const btnText = btn.textContent.toLowerCase();
            let shouldActivate = false;
            
            if (region === 'all' && btnText.includes('all')) {
                shouldActivate = true;
            } else if (region === 'gulf' && btnText.includes('gulf')) {
                shouldActivate = true;
            } else if (region === 'schengen' && btnText.includes('schengen')) {
                shouldActivate = true;
            } else if (region === 'europe' && btnText.includes('uk')) {
                shouldActivate = true;
            } else if (region === 'americas' && btnText.includes('americas')) {
                shouldActivate = true;
            } else if (region === 'asia' && btnText.includes('asia')) {
                shouldActivate = true;
            } else if (region === 'africa' && btnText.includes('africa')) {
                shouldActivate = true;
            } else if (region === 'pacific' && btnText.includes('pacific')) {
                shouldActivate = true;
            }
            
            if (shouldActivate) {
                btn.classList.add('active');
                btn.style.background = '#1a1f3a';
                btn.style.color = 'white';
                btn.style.borderColor = '#1a1f3a';
            }
        });
        
        filterVisas();
    }

    function filterVisas() {
        const searchQuery = document.getElementById('visaSearch').value.toLowerCase();
        const activeBtn = document.querySelector('.filter-btn.active');
        let activeRegion = 'all';
        
        if (activeBtn) {
            const btnText = activeBtn.textContent.toLowerCase();
            if (btnText.includes('gulf')) activeRegion = 'gulf';
            else if (btnText.includes('schengen')) activeRegion = 'schengen';
            else if (btnText.includes('uk')) activeRegion = 'europe';
            else if (btnText.includes('americas')) activeRegion = 'americas';
            else if (btnText.includes('asia')) activeRegion = 'asia';
            else if (btnText.includes('africa')) activeRegion = 'africa';
            else if (btnText.includes('pacific')) activeRegion = 'pacific';
        }

        const visaCards = document.querySelectorAll('.visa-card-corporate');
        let visibleCount = 0;

        visaCards.forEach(card => {
            const country = card.dataset.country || '';
            const region = card.dataset.region || '';
            
            const matchesSearch = searchQuery === '' || country.includes(searchQuery);
            const matchesRegion = activeRegion === 'all' || region === activeRegion;

            if (matchesSearch && matchesRegion) {
                card.style.display = 'block';
                visibleCount++;
            } else {
                card.style.display = 'none';
            }
        });

        // Show/hide no results message
        const noResults = document.getElementById('noResults');
        if (visibleCount === 0 && noResults) {
            noResults.style.display = 'block';
        } else if (noResults) {
            noResults.style.display = 'none';
        }
    }

    // Set initial filter to All
    document.addEventListener('DOMContentLoaded', function() {
        filterByRegion('all');
    });
</script>
