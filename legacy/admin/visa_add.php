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
$err = '';
$success = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $visa = [
    'id' => strtolower(str_replace(' ', '-', $_POST['country_name'])),
    'g' => $_POST['category'],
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
  
  // Handle multi-option visas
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
        'docs' => $visa['docs']
      ];
    }
    $visa['multi'] = true;
    $visa['activeOpt'] = 0;
    $visa['opts'] = $opts;
  }
  
  if($vm->add($visa)){
    $success = 'Visa added successfully!';
    $_POST = [];
  } else {
    $err = 'Error adding visa';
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
  <title>Add New Visa - Admin</title>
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
    .toggle-section {
      cursor: pointer;
      background: #f0f0f0;
      padding: 10px;
      border-radius: 4px;
      margin: 10px 0;
    }
    .toggle-section:hover {
      background: #e0e0e0;
    }
    .hidden { display: none; }
  </style>
</head>
<body>
  <?php include base_path('legacy/includes/header.php'); ?>
  <?php include base_path('legacy/includes/sidebar.php'); ?>
  
  <div class="main-content">
    <div style="padding: 20px;">
      <h1>➕ Add New Visa / Country</h1>
      
      <?php if($success): ?>
        <div class="success-msg">✓ <?php echo $success; ?> <a href="visa_manager.php">← Back to Manager</a></div>
      <?php endif; ?>
      
      <?php if($err): ?>
        <div class="error-msg">✗ <?php echo $err; ?></div>
      <?php endif; ?>
      
      <div class="form-container">
        <form method="POST">
          
          <div class="section-title">📍 Country Information</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Country / Visa Name *</label>
              <input type="text" name="country_name" required placeholder="e.g., France">
            </div>
            <div class="form-group">
              <label>Category *</label>
              <select name="category" required>
                <option value="">-- Select Category --</option>
                <?php foreach($groups as $key => $val): ?>
                  <option value="<?php echo $key; ?>"><?php echo $val; ?></option>
                <?php endforeach; ?>
              </select>
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Flag Emoji</label>
              <input type="text" name="flag" placeholder="e.g., 🇫🇷" value="🏴">
            </div>
            <div class="form-group">
              <label>Visa Type *</label>
              <input type="text" name="visa_type" required placeholder="e.g., Schengen Visa (C)">
            </div>
          </div>
          
          <div class="section-title">🎨 Styling</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Accent Color (Hex)</label>
              <input type="text" name="accent_color" placeholder="#3C3489" value="#3C3489">
            </div>
            <div class="form-group">
              <label>Pill Background (Hex)</label>
              <input type="text" name="pill_bg" placeholder="#EEEDFE" value="#EEEDFE">
            </div>
          </div>
          
          <div class="form-group">
            <label>Pill Text Color (Hex)</label>
            <input type="text" name="pill_color" placeholder="#3C3489" value="#3C3489">
          </div>
          
          <div class="section-title">💰 Pricing</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Customer Price *</label>
              <input type="text" name="customer_price" required placeholder="$110" value="">
            </div>
            <div class="form-group">
              <label>Company Discount Price</label>
              <input type="text" name="company_price" placeholder="$95" value="">
            </div>
          </div>
          
          <div class="section-title">⏱️ Visa Details</div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Processing Time *</label>
              <input type="text" name="processing_time" required placeholder="10 – 15 working days">
            </div>
            <div class="form-group">
              <label>Validity *</label>
              <input type="text" name="validity" required placeholder="90 days / 180-day period">
            </div>
          </div>
          
          <div class="form-row">
            <div class="form-group">
              <label>Stay Duration *</label>
              <input type="text" name="stay" required placeholder="Max 90 days">
            </div>
          </div>
          
          <div class="form-group">
            <label>Note</label>
            <textarea name="note" placeholder="Any special notes about this visa"></textarea>
          </div>
          
          <div class="form-group">
            <label>Alert Note (Warning)</label>
            <textarea name="alert_note" placeholder="Important warnings or requirements"></textarea>
          </div>
          
          <div class="form-group">
            <label>Required Documents (one per line)</label>
            <textarea name="documents" placeholder="Copy of passport&#10;Passport-size photo&#10;ID card"></textarea>
          </div>
          
          <div class="section-title">🔀 Multi-Option Visa (Optional)</div>
          
          <div class="form-group">
            <label>
              <input type="radio" name="multi_option" value="no" checked onchange="document.getElementById('multiOpts').style.display='none'"> Single Option
            </label>
            <label>
              <input type="radio" name="multi_option" value="yes" onchange="document.getElementById('multiOpts').style.display='block'"> Multiple Options (e.g., UK durations, Thailand variants)
            </label>
          </div>
          
          <div id="multiOpts" class="hidden">
            <div class="form-group">
              <label>Option Labels (one per line)</label>
              <textarea name="option_labels" placeholder="6 months&#10;2 years&#10;5 years&#10;10 years"></textarea>
            </div>
            
            <div class="form-group">
              <label>Option Customer Prices (one per line)</label>
              <textarea name="option_prices" placeholder="$395&#10;$395&#10;$395&#10;$395"></textarea>
            </div>
            
            <div class="form-group">
              <label>Option Company Prices (one per line)</label>
              <textarea name="option_coprices" placeholder="$335&#10;$335&#10;$335&#10;$335"></textarea>
            </div>
          </div>
          
          <div style="margin-top: 30px;">
            <button type="submit" class="btn-submit">✅ Add Visa</button>
            <a href="visa_manager.php" class="btn-back">← Back</a>
          </div>
        </form>
      </div>
    </div>
  </div>
  
  <?php include base_path('legacy/includes/footer.php'); ?>
</body>
</html>
