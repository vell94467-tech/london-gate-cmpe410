<?php
\App\Legacy\Runtime::sessionStart();
include base_path('legacy/config/config.php');
include base_path('legacy/includes/auth.php');
include base_path('legacy/includes/VisaManager.php');

// Check admin access
if(!isset($_SESSION['admin_id'])){
  \App\Legacy\Runtime::header('Location: /travel_agency_system/admin/login.php');
  throw new \App\Legacy\LegacyExit;
}

$vm = new VisaManager();
if(!isset($_GET['id'])){
  \App\Legacy\Runtime::header('Location: visa_manager.php');
  throw new \App\Legacy\LegacyExit;
}

$visa = $vm->getById($_GET['id']);
if(!$visa){
  \App\Legacy\Runtime::header('Location: visa_manager.php?msg=Visa not found');
  throw new \App\Legacy\LegacyExit;
}

$err = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $updates = [
    'flag' => $_POST['flag'],
    'name' => $_POST['country_name'],
    'type' => $_POST['visa_type'],
    'ac' => $_POST['accent_color'],
    'pb' => $_POST['pill_bg'],
    'pc' => $_POST['pill_color'],
    'price' => $_POST['customer_price'],
    'coPrice' => $_POST['company_price'],
    'proc' => $_POST['processing_time'],
    'val' => $_POST['validity'],
    'stay' => $_POST['stay'],
    'note' => $_POST['note'],
    'alertNote' => $_POST['alert_note'],
    'docs' => array_filter(array_map('trim', explode("\n", $_POST['documents'])))
  ];
  
  // Handle multi-option updates
  if($_POST['multi_option'] === 'yes'){
    $opts = [];
    $option_labels = array_filter(array_map('trim', explode("\n", $_POST['option_labels'])));
    $option_prices = array_filter(array_map('trim', explode("\n", $_POST['option_prices'])));
    $option_coprice = array_filter(array_map('trim', explode("\n", $_POST['option_coprices'])));
    
    for($i = 0; $i < count($option_labels); $i++){
      $opts[] = [
        'label' => $option_labels[$i],
        'price' => $option_prices[$i] ?? '',
        'coPrice' => $option_coprice[$i] ?? '',
        'proc' => $_POST['processing_time'],
        'val' => $_POST['validity'],
        'stay' => $_POST['stay'],
        'note' => $_POST['note'],
        'alertNote' => $_POST['alert_note'],
        'docs' => $updates['docs']
      ];
    }
    $updates['multi'] = true;
    $updates['activeOpt'] = 0;
    $updates['opts'] = $opts;
  } else {
    // Remove multi options if unchecked
    unset($updates['multi']);
    unset($updates['opts']);
    unset($updates['activeOpt']);
  }
  
  if($vm->update($_GET['id'], $updates)){
    $success = 'Visa updated successfully!';
    $visa = array_merge($visa, $updates);
  } else {
    $err = 'Error updating visa';
  }
}

$groups = [
  'gulf' => 'Gulf Countries',
  'schengen' => 'Schengen Visas',
  'europe' => 'Europe & Caucasus',
  'uk' => 'United Kingdom',
  'americas' => 'Americas',
  'asia' => 'Asia',
  'africa' => 'Africa',
  'pacific' => 'Pacific'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Visa - Admin</title>
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <style>
    .form-container {
      max-width: 800px;
      background: white;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 2px 8px rgba(0,0,0,0.1);
    }
    .form-group {
      margin-bottom: 20px;
    }
    .form-group label {
      display: block;
      margin-bottom: 8px;
      font-weight: 600;
      color: #333;
    }
    .form-group input,
    .form-group select,
    .form-group textarea {
      width: 100%;
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 4px;
      font-size: 14px;
      font-family: Arial, sans-serif;
    }
    .form-group textarea {
      resize: vertical;
      min-height: 100px;
    }
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }
    .btn-submit {
      background: #4CAF50;
      color: white;
      padding: 12px 30px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 16px;
    }
    .btn-submit:hover {
      background: #45a049;
    }
    .btn-back {
      background: #999;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      margin-left: 10px;
    }
    .success-msg {
      background: #d4edda;
      color: #155724;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .error-msg {
      background: #f8d7da;
      color: #721c24;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .section-title {
      font-size: 18px;
      font-weight: bold;
      margin-top: 25px;
      margin-bottom: 15px;
      padding-bottom: 10px;
      border-bottom: 2px solid #2196F3;
    }
    .hidden { display: none; }
    .visa-id-display {
      background: #f0f0f0;
      padding: 10px;
      border-radius: 4px;
      margin-bottom: 10px;
      font-family: monospace;
    }
  </style>
</head>
<body>
  <?php include base_path('legacy/includes/header.php'); ?>
  <?php include base_path('legacy/includes/sidebar.php'); ?>
  
  <div class="main-content">
    <div style="padding: 20px;">
      <h1>✏️ Edit Visa</h1>
      
      <?php if($success): ?>
        <div class="success-msg">✓ <?php echo $success; ?></div>
      <?php endif; ?>
      
      <?php if($err): ?>
        <div class="error-msg">✗ <?php echo $err; ?></div>
      <?php endif; ?>
      
      <div class="form-container">
        <div class="visa-id-display">
          📌 Visa ID: <code><?php echo htmlspecialchars($visa['id']); ?></code>
          (Created: <?php echo htmlspecialchars($visa['created_at'] ?? 'Unknown'); ?>)
        </div>
        
        <form method="POST">
          
          <div class="section-title">📍 Country Information</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Country / Visa Name *</label>
              <input type="text" name="country_name" required placeholder="e.g., France" value="<?php echo htmlspecialchars($visa['name']); ?>">
            </div>
            <div class="form-group">
              <label>Category *</label>
              <select name="category" disabled>
                <option value="<?php echo $visa['g']; ?>"><?php echo $groups[$visa['g']] ?? $visa['g']; ?></option>
              </select>
              <small style="color: #999;">Category cannot be changed</small>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Flag Emoji</label>
              <input type="text" name="flag" placeholder="e.g., 🇫🇷" value="<?php echo htmlspecialchars($visa['flag'] ?? '🏴'); ?>">
            </div>
            <div class="form-group">
              <label>Visa Type *</label>
              <input type="text" name="visa_type" required placeholder="e.g., Schengen Visa (C)" value="<?php echo htmlspecialchars($visa['type']); ?>">
            </div>
          </div>
          
          <div class="section-title">🎨 Styling</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Accent Color (Hex)</label>
              <input type="text" name="accent_color" placeholder="#3C3489" value="<?php echo htmlspecialchars($visa['ac']); ?>">
            </div>
            <div class="form-group">
              <label>Pill Background (Hex)</label>
              <input type="text" name="pill_bg" placeholder="#EEEDFE" value="<?php echo htmlspecialchars($visa['pb']); ?>">
            </div>
          </div>
          
          <div class="form-group">
            <label>Pill Text Color (Hex)</label>
            <input type="text" name="pill_color" placeholder="#3C3489" value="<?php echo htmlspecialchars($visa['pc']); ?>">
          </div>
          
          <div class="section-title">💰 Pricing & Discounts</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Customer Price *</label>
              <input type="text" name="customer_price" required placeholder="$110" value="<?php echo htmlspecialchars($visa['price']); ?>">
              <small style="color: #999;">Regular customer pricing</small>
            </div>
            <div class="form-group">
              <label>🏢 Company Discount Price</label>
              <input type="text" name="company_price" placeholder="$95" value="<?php echo htmlspecialchars($visa['coPrice'] ?? ''); ?>">
              <small style="color: #999;">Price for authenticated companies (usually 15-20% discount)</small>
            </div>
          </div>
          
          <div class="section-title">⏱️ Visa Details</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Processing Time *</label>
              <input type="text" name="processing_time" required placeholder="10 – 15 working days" value="<?php echo htmlspecialchars($visa['proc']); ?>">
            </div>
            <div class="form-group">
              <label>Validity *</label>
              <input type="text" name="validity" required placeholder="90 days / 180-day period" value="<?php echo htmlspecialchars($visa['val']); ?>">
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Stay Duration *</label>
              <input type="text" name="stay" required placeholder="Max 90 days" value="<?php echo htmlspecialchars($visa['stay']); ?>">
            </div>
          </div>
          
          <div class="form-group">
            <label>Note</label>
            <textarea name="note" placeholder="Any special notes about this visa"><?php echo htmlspecialchars($visa['note'] ?? ''); ?></textarea>
          </div>
          
          <div class="form-group">
            <label>Alert Note (Warning)</label>
            <textarea name="alert_note" placeholder="Important warnings or requirements"><?php echo htmlspecialchars($visa['alertNote'] ?? ''); ?></textarea>
          </div>
          
          <div class="form-group">
            <label>Required Documents (one per line)</label>
            <textarea name="documents" placeholder="Copy of passport&#10;Passport-size photo&#10;ID card"><?php echo implode("\n", $visa['docs'] ?? []); ?></textarea>
          </div>
          
          <div class="section-title">🔀 Multi-Option Visa</div>
          
          <div class="form-group">
            <label>
              <input type="radio" name="multi_option" value="no" <?php echo !isset($visa['multi']) || !$visa['multi'] ? 'checked' : ''; ?> onchange="document.getElementById('multiOpts').style.display='none'"> Single Option
            </label>
            <label>
              <input type="radio" name="multi_option" value="yes" <?php echo isset($visa['multi']) && $visa['multi'] ? 'checked' : ''; ?> onchange="document.getElementById('multiOpts').style.display='block'"> Multiple Options
            </label>
          </div>
          
          <div id="multiOpts" class="<?php echo isset($visa['multi']) && $visa['multi'] ? '' : 'hidden'; ?>">
            <div class="form-group">
              <label>Option Labels (one per line)</label>
              <textarea name="option_labels" placeholder="6 months&#10;2 years&#10;5 years&#10;10 years"><?php echo isset($visa['opts']) ? implode("\n", array_map(function($o){ return $o['label']; }, $visa['opts'])) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
              <label>Option Customer Prices (one per line)</label>
              <textarea name="option_prices" placeholder="$395&#10;$395&#10;$395&#10;$395"><?php echo isset($visa['opts']) ? implode("\n", array_map(function($o){ return $o['price']; }, $visa['opts'])) : ''; ?></textarea>
            </div>
            
            <div class="form-group">
              <label>Option Company Prices (one per line)</label>
              <textarea name="option_coprices" placeholder="$335&#10;$335&#10;$335&#10;$335"><?php echo isset($visa['opts']) ? implode("\n", array_map(function($o){ return $o['coPrice']; }, $visa['opts'])) : ''; ?></textarea>
            </div>
          </div>
          
          <div style="margin-top: 30px;">
            <button type="submit" class="btn-submit">✅ Update Visa</button>
            <a href="visa_manager.php" class="btn-back">← Back</a>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <?php include base_path('legacy/includes/footer.php'); ?>
</body>
</html>
