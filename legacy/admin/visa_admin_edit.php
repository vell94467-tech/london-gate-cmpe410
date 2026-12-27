<?php
\App\Legacy\Runtime::sessionStart();
include '../config/config.php';
include '../includes/functions.php';
include '../includes/auth.php';

// Check admin access
if(!isset($_SESSION['user_id'])){
  \App\Legacy\Runtime::header('Location: /travel_agency_system/admin/login.php');
  throw new \App\Legacy\LegacyExit;
}

if(!isset($_GET['id'])){
  \App\Legacy\Runtime::header('Location: visa_admin.php');
  throw new \App\Legacy\LegacyExit;
}

$dataFile = __DIR__ . '/../customer/visas_data.json';
$data = ['visas' => []];

if(file_exists($dataFile)){
  $content = file_get_contents($dataFile);
  if($content) $data = json_decode($content, true);
}

$visaId = $_GET['id'];
$visa = null;

foreach($data['visas'] as $v){
  if($v['id'] === $visaId){
    $visa = $v;
    break;
  }
}

if(!$visa){
  \App\Legacy\Runtime::header('Location: visa_admin.php?msg=Visa not found');
  throw new \App\Legacy\LegacyExit;
}

$success = '';
$error = '';

if($_SERVER['REQUEST_METHOD'] === 'POST'){
  $visa['flag'] = $_POST['flag'] ?? $visa['flag'];
  $visa['name'] = $_POST['country_name'];
  $visa['type'] = $_POST['visa_type'];
  $visa['ac'] = $_POST['accent_color'];
  $visa['pb'] = $_POST['pill_bg'];
  $visa['pc'] = $_POST['pill_color'];
  $visa['price'] = $_POST['customer_price'];
  $visa['coPrice'] = $_POST['company_price'];
  $visa['proc'] = $_POST['processing_time'];
  $visa['val'] = $_POST['validity'];
  $visa['stay'] = $_POST['stay'];
  $visa['note'] = $_POST['note'] ?? '';
  $visa['alertNote'] = $_POST['alert_note'] ?? '';
  $visa['docs'] = array_filter(array_map('trim', explode("\n", $_POST['documents'] ?? '')));
  
  // Handle multi-option
  if($_POST['multi_option'] === 'yes'){
    $opts = [];
    $labels = array_filter(array_map('trim', explode("\n", $_POST['option_labels'] ?? '')));
    $prices = array_filter(array_map('trim', explode("\n", $_POST['option_prices'] ?? '')));
    $coprices = array_filter(array_map('trim', explode("\n", $_POST['option_coprices'] ?? '')));
    
    for($i = 0; $i < count($labels); $i++){
      $opts[] = [
        'label' => $labels[$i],
        'price' => $prices[$i] ?? '',
        'coPrice' => $coprices[$i] ?? '',
        'proc' => $_POST['processing_time'],
        'val' => $_POST['validity'],
        'stay' => $_POST['stay'],
        'note' => $_POST['note'] ?? '',
        'alertNote' => $_POST['alert_note'] ?? '',
        'docs' => $visa['docs']
      ];
    }
    $visa['multi'] = true;
    $visa['activeOpt'] = 0;
    $visa['opts'] = $opts;
  } else {
    unset($visa['multi']);
    unset($visa['opts']);
    unset($visa['activeOpt']);
  }
  
  $visa['updated_at'] = date('Y-m-d H:i:s');
  
  // Update in data
  foreach($data['visas'] as &$v){
    if($v['id'] === $visaId){
      $v = $visa;
      break;
    }
  }
  
  $data['updated_at'] = date('Y-m-d H:i:s');
  
  if(file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))){
    $success = 'Visa updated successfully!';
  } else {
    $error = 'Failed to save changes';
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
  <link rel="stylesheet" href="../assets/css/admin.css">
  <link rel="stylesheet" href="../assets/css/professional.css">
  <style>
    .form-container {
      max-width: 800px;
      margin: 30px auto;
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
      box-sizing: border-box;
    }
    .form-group textarea {
      resize: vertical;
      min-height: 80px;
    }
    .form-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 20px;
    }
    .section-title {
      font-size: 16px;
      font-weight: bold;
      margin-top: 25px;
      margin-bottom: 15px;
      padding-bottom: 10px;
      border-bottom: 2px solid #2196F3;
      color: #2196F3;
    }
    .btn-group {
      display: flex;
      gap: 10px;
      margin-top: 30px;
    }
    .btn {
      padding: 12px 25px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
      text-decoration: none;
      display: inline-block;
    }
    .btn-submit {
      background: #4CAF50;
      color: white;
    }
    .btn-submit:hover {
      background: #45a049;
    }
    .btn-back {
      background: #999;
      color: white;
    }
    .btn-back:hover {
      background: #777;
    }
    .success-msg {
      background: #d4edda;
      color: #155724;
      padding: 12px 15px;
      border-radius: 4px;
      margin-bottom: 20px;
      border-left: 4px solid #28a745;
    }
    .error-msg {
      background: #f8d7da;
      color: #721c24;
      padding: 12px 15px;
      border-radius: 4px;
      margin-bottom: 20px;
      border-left: 4px solid #f5c6cb;
    }
    .visa-id {
      background: #f5f5f5;
      padding: 10px;
      border-radius: 4px;
      margin-bottom: 20px;
      font-family: monospace;
      font-size: 13px;
    }
    .radio-group {
      display: flex;
      gap: 20px;
      margin: 10px 0;
    }
    .hidden { display: none; }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  <?php include '../includes/sidebar.php'; ?>
  
  <div class="main-content">
    <div class="form-container">
      <h1>✏️ Edit Visa</h1>
      
      <?php if($success): ?>
        <div class="success-msg">✓ <?php echo $success; ?></div>
      <?php endif; ?>
      
      <?php if($error): ?>
        <div class="error-msg">✗ <?php echo $error; ?></div>
      <?php endif; ?>
      
      <div class="visa-id">
        📌 ID: <code><?php echo htmlspecialchars($visa['id']); ?></code>
      </div>
      
      <form method="POST">
        <div class="section-title">📍 Basic Information</div>
        
        <div class="form-row">
          <div class="form-group">
            <label>Country / Visa Name *</label>
            <input type="text" name="country_name" required placeholder="e.g., France" value="<?php echo htmlspecialchars($visa['name']); ?>">
          </div>
          <div class="form-group">
            <label>Category</label>
            <input type="text" disabled value="<?php echo $groups[$visa['g']] ?? $visa['g']; ?>">
            <small style="color: #999;">Cannot be changed</small>
          </div>
        </div>
        
        <div class="form-row">
          <div class="form-group">
            <label>Flag Emoji</label>
            <input type="text" name="flag" placeholder="🇫🇷" value="<?php echo htmlspecialchars($visa['flag'] ?? '🏴'); ?>">
          </div>
          <div class="form-group">
            <label>Visa Type *</label>
            <input type="text" name="visa_type" required placeholder="Schengen Visa (C)" value="<?php echo htmlspecialchars($visa['type']); ?>">
          </div>
        </div>
        
        <div class="section-title">💰 Pricing & Discounts</div>
        
        <div class="form-row">
          <div class="form-group">
            <label>Customer Price *</label>
            <input type="text" name="customer_price" required placeholder="$110" value="<?php echo htmlspecialchars($visa['price']); ?>">
            <small>Regular pricing</small>
          </div>
          <div class="form-group">
            <label>Company Price (Discount)</label>
            <input type="text" name="company_price" placeholder="$95" value="<?php echo htmlspecialchars($visa['coPrice'] ?? ''); ?>">
            <small>15-20% discount</small>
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
        
        <div class="form-group">
          <label>Stay Duration *</label>
          <input type="text" name="stay" required placeholder="Max 90 days" value="<?php echo htmlspecialchars($visa['stay']); ?>">
        </div>
        
        <div class="form-group">
          <label>Note</label>
          <textarea name="note" placeholder="Special notes..."><?php echo htmlspecialchars($visa['note'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
          <label>Alert/Warning</label>
          <textarea name="alert_note" placeholder="Important warnings..."><?php echo htmlspecialchars($visa['alertNote'] ?? ''); ?></textarea>
        </div>
        
        <div class="form-group">
          <label>Required Documents (one per line)</label>
          <textarea name="documents" placeholder="Copy of passport&#10;Passport photo"><?php echo implode("\n", $visa['docs'] ?? []); ?></textarea>
        </div>
        
        <div class="section-title">🎨 Colors</div>
        
        <div class="form-row">
          <div class="form-group">
            <label>Accent Color</label>
            <input type="text" name="accent_color" placeholder="#3C3489" value="<?php echo htmlspecialchars($visa['ac']); ?>">
          </div>
          <div class="form-group">
            <label>Pill Background</label>
            <input type="text" name="pill_bg" placeholder="#EEEDFE" value="<?php echo htmlspecialchars($visa['pb']); ?>">
          </div>
        </div>
        
        <div class="form-group">
          <label>Pill Text Color</label>
          <input type="text" name="pill_color" placeholder="#3C3489" value="<?php echo htmlspecialchars($visa['pc']); ?>">
        </div>
        
        <div class="section-title">🔀 Multi-Option Visa</div>
        
        <div class="radio-group">
          <label>
            <input type="radio" name="multi_option" value="no" <?php echo !isset($visa['multi']) || !$visa['multi'] ? 'checked' : ''; ?> onchange="document.getElementById('multiOpts').style.display='none'"> Single
          </label>
          <label>
            <input type="radio" name="multi_option" value="yes" <?php echo isset($visa['multi']) && $visa['multi'] ? 'checked' : ''; ?> onchange="document.getElementById('multiOpts').style.display='block'"> Multiple
          </label>
        </div>
        
        <div id="multiOpts" class="<?php echo isset($visa['multi']) && $visa['multi'] ? '' : 'hidden'; ?>">
          <div class="form-group">
            <label>Option Labels (one per line)</label>
            <textarea name="option_labels" placeholder="6 months&#10;2 years"><?php echo isset($visa['opts']) ? implode("\n", array_map(function($o){ return $o['label']; }, $visa['opts'])) : ''; ?></textarea>
          </div>
          <div class="form-group">
            <label>Option Customer Prices (one per line)</label>
            <textarea name="option_prices" placeholder="$395&#10;$395"><?php echo isset($visa['opts']) ? implode("\n", array_map(function($o){ return $o['price']; }, $visa['opts'])) : ''; ?></textarea>
          </div>
          <div class="form-group">
            <label>Option Company Prices (one per line)</label>
            <textarea name="option_coprices" placeholder="$335&#10;$335"><?php echo isset($visa['opts']) ? implode("\n", array_map(function($o){ return $o['coPrice']; }, $visa['opts'])) : ''; ?></textarea>
          </div>
        </div>
        
        <div class="btn-group">
          <button type="submit" class="btn btn-submit">✅ Update Visa</button>
          <a href="visa_admin.php" class="btn btn-back">← Back</a>
        </div>
      </form>
    </div>
  </div>
  
  <?php include '../includes/footer.php'; ?>
</body>
</html>
