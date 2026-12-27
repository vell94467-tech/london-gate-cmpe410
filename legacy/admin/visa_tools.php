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
$success = '';
$err = '';

// Sample visa data from the customer visa_guide.html
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])){
  
  if($_POST['action'] === 'load_sample'){
    // This loads sample data for testing
    $sampleData = [
      [
        'id' => 'france',
        'g' => 'schengen',
        'flag' => '🇫🇷',
        'name' => 'France',
        'type' => 'Schengen Visa (C)',
        'ac' => '#3C3489',
        'pb' => '#EEEDFE',
        'pc' => '#3C3489',
        'price' => '$110',
        'coPrice' => '$95',
        'proc' => '10 – 15 working days',
        'val' => '90 days / 180-day period',
        'stay' => 'Max 90 days',
        'note' => 'Full package: Appointment, Form, Insurance, Hotel & Flight reservation',
        'alertNote' => '',
        'docs' => ['Valid passport', 'Family passport', 'Nationality ID', 'Marriage contract', 'Source of income']
      ],
      [
        'id' => 'uk',
        'g' => 'uk',
        'flag' => '🇬🇧',
        'name' => 'UK',
        'type' => 'Standard Visitor Visa',
        'ac' => '#185FA5',
        'pb' => '#E6F1FB',
        'pc' => '#0C447C',
        'multi' => true,
        'activeOpt' => 0,
        'opts' => [
          ['label' => '6 months', 'price' => '$395', 'coPrice' => '$335', 'proc' => '3 – 8 weeks', 'val' => '6 months', 'stay' => 'Up to 6 months', 'note' => '', 'alertNote' => '', 'docs' => []],
          ['label' => '2 years', 'price' => '$395', 'coPrice' => '$335', 'proc' => '3 – 8 weeks', 'val' => '2 years', 'stay' => 'Up to 6 months', 'note' => '', 'alertNote' => '', 'docs' => []],
          ['label' => '5 years', 'price' => '$395', 'coPrice' => '$335', 'proc' => '3 – 8 weeks', 'val' => '5 years', 'stay' => 'Up to 6 months', 'note' => '', 'alertNote' => '', 'docs' => []],
          ['label' => '10 years', 'price' => '$395', 'coPrice' => '$335', 'proc' => '3 – 8 weeks', 'val' => '10 years', 'stay' => 'Up to 6 months', 'note' => '', 'alertNote' => '', 'docs' => []]
        ]
      ]
    ];
    
    // Save to JSON
    $data = [
      'visas' => $sampleData,
      'updated_at' => date('Y-m-d H:i:s'),
      'version' => 1
    ];
    
    if(file_put_contents(__DIR__ . '/../../customer/visas_data.json', json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE))){
      $success = 'Sample data loaded! Go to Visa Manager to see ' . count($sampleData) . ' visas.';
    } else {
      $err = 'Error saving data';
    }
  }
  
  if($_POST['action'] === 'export'){
    // Export all admin visas as JSON
    $visas = $vm->getAll();
    $json = json_encode($visas, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    
    \App\Legacy\Runtime::header('Content-Type: application/json');
    \App\Legacy\Runtime::header('Content-Disposition: attachment; filename="visas_' . date('Y-m-d_His') . '.json"');
    echo $json;
    throw new \App\Legacy\LegacyExit;
  }
}

$visas = $vm->getAll();
$totalVisas = count($visas);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Visa Data Tools - Admin</title>
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <style>
    .tools-container {
      padding: 30px;
      max-width: 1000px;
    }
    .tool-card {
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 25px;
      margin-bottom: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .tool-card h3 {
      margin-top: 0;
      color: #333;
      border-bottom: 2px solid #2196F3;
      padding-bottom: 10px;
    }
    .tool-description {
      color: #666;
      margin-bottom: 20px;
    }
    .tool-actions {
      display: flex;
      gap: 10px;
    }
    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      font-size: 14px;
      text-decoration: none;
      display: inline-block;
    }
    .btn-primary {
      background: #2196F3;
      color: white;
    }
    .btn-primary:hover {
      background: #1976D2;
    }
    .btn-success {
      background: #4CAF50;
      color: white;
    }
    .btn-success:hover {
      background: #45a049;
    }
    .info-box {
      background: #e3f2fd;
      border-left: 4px solid #2196F3;
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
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
    .stats {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
      gap: 15px;
      margin-bottom: 30px;
    }
    .stat-card {
      background: white;
      border: 1px solid #ddd;
      border-radius: 4px;
      padding: 20px;
      text-align: center;
    }
    .stat-number {
      font-size: 32px;
      font-weight: bold;
      color: #2196F3;
    }
    .stat-label {
      color: #666;
      font-size: 14px;
      margin-top: 5px;
    }
  </style>
</head>
<body>
  <?php include base_path('legacy/includes/header.php'); ?>
  <?php include base_path('legacy/includes/sidebar.php'); ?>
  
  <div class="main-content">
    <div class="tools-container">
      <h1>🛠️ Visa Data Management Tools</h1>
      
      <?php if($success): ?>
        <div class="success-msg">✓ <?php echo $success; ?></div>
      <?php endif; ?>
      
      <?php if($err): ?>
        <div class="error-msg">✗ <?php echo $err; ?></div>
      <?php endif; ?>
      
      <div class="info-box">
        📊 <strong>Current Status:</strong> You have <strong><?php echo $totalVisas; ?></strong> visa(s) in the system.
        <a href="visa_manager.php" style="margin-left: 20px; color: #2196F3;">Go to Visa Manager →</a>
      </div>
      
      <div class="stats">
        <div class="stat-card">
          <div class="stat-number"><?php echo $totalVisas; ?></div>
          <div class="stat-label">Total Visas</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">$</div>
          <div class="stat-label">Pricing Tiers Active</div>
        </div>
        <div class="stat-card">
          <div class="stat-number">📋</div>
          <div class="stat-label">Multi-Option Support</div>
        </div>
      </div>
      
      <div class="tool-card">
        <h3>📥 Load Sample Data</h3>
        <div class="tool-description">
          Load example visas (France, UK) to see how the system works. Useful for testing.
        </div>
        <form method="POST" style="display: inline;">
          <input type="hidden" name="action" value="load_sample">
          <button type="submit" class="btn btn-primary" onclick="return confirm('This will replace current data. Continue?')">📥 Load Sample Data</button>
        </form>
      </div>
      
      <div class="tool-card">
        <h3>💾 Export Visa Data</h3>
        <div class="tool-description">
          Download all visas as JSON file for backup or integration with other systems.
        </div>
        <form method="POST" style="display: inline;">
          <input type="hidden" name="action" value="export">
          <button type="submit" class="btn btn-success">💾 Export as JSON</button>
        </form>
      </div>
      
      <div class="tool-card">
        <h3>📱 Manage Visas</h3>
        <div class="tool-description">
          Add, edit, or delete visa countries. Manage customer prices and company discounts.
        </div>
        <div class="tool-actions">
          <a href="visa_manager.php" class="btn btn-primary">📋 Go to Manager</a>
          <a href="visa_add.php" class="btn btn-success">➕ Add New Visa</a>
        </div>
      </div>
      
      <div class="tool-card">
        <h3>📚 Documentation</h3>
        <div class="tool-description">
          <strong>Pricing System:</strong>
          <ul>
            <li><strong>Customer Price:</strong> Regular pricing shown to all customers</li>
            <li><strong>Company Price:</strong> Discounted price (typically 15-20% off) for authenticated company users</li>
            <li><strong>Multi-Option:</strong> Support for visas with multiple variants (e.g., UK durations, visa types)</li>
          </ul>
          
          <strong>How It Works:</strong>
          <ul>
            <li>When a customer visits the visa guide, they see customer prices</li>
            <li>When a company logs in with password "london2025", they see company discounted prices</li>
            <li>All visas are available to both customer types - only prices differ</li>
            <li>Multi-option visas can have different prices for each option</li>
          </ul>
        </div>
      </div>
    </div>
  </div>
  
  <?php include base_path('legacy/includes/footer.php'); ?>
</body>
</html>
