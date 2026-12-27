<?php
\App\Legacy\Runtime::sessionStart();
include base_path('legacy/config/config.php');
include base_path('legacy/includes/auth.php');
include base_path('legacy/includes/VisaManager.php');

// Check admin access - use requireLogin if available
if(!isset($_SESSION['admin_id'])){
  \App\Legacy\Runtime::header('Location: /travel_agency_system/admin/login.php');
  throw new \App\Legacy\LegacyExit;
}

$vm = new VisaManager();
$visas = $vm->getAll();

// Handle delete
if(isset($_GET['delete']) && isset($_GET['id'])){
  if($vm->delete($_GET['id'])){
    $msg = 'Visa deleted successfully!';
  } else {
    $msg = 'Error deleting visa';
  }
  \App\Legacy\Runtime::header('Location: visa_manager.php?msg=' . urlencode($msg));
  throw new \App\Legacy\LegacyExit;
}

$msg = $_GET['msg'] ?? '';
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
  <title>Visa Manager - Admin</title>
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <style>
    .visa-manager-container {
      padding: 20px;
      background: #f9f9f9;
    }
    .header-section {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
    }
    .search-bar {
      padding: 10px;
      border: 1px solid #ddd;
      border-radius: 4px;
      width: 300px;
    }
    .btn-primary {
      background: #2196F3;
      color: white;
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
    }
    .btn-primary:hover { background: #1976D2; }
    .btn-edit {
      background: #4CAF50;
      color: white;
      padding: 6px 12px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
      text-decoration: none;
    }
    .btn-delete {
      background: #f44336;
      color: white;
      padding: 6px 12px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
    }
    .btn-delete:hover { background: #da190b; }
    .visa-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
      gap: 20px;
    }
    .visa-card {
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 20px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .visa-card:hover {
      box-shadow: 0 4px 8px rgba(0,0,0,0.15);
      transition: all 0.3s;
    }
    .visa-header {
      font-size: 18px;
      font-weight: bold;
      margin-bottom: 10px;
    }
    .visa-badge {
      display: inline-block;
      padding: 5px 10px;
      border-radius: 3px;
      font-size: 12px;
      background: #e0e0e0;
      margin-bottom: 10px;
    }
    .visa-info {
      font-size: 13px;
      margin: 8px 0;
      color: #555;
    }
    .price-row {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin: 10px 0;
      padding: 10px 0;
      border-top: 1px solid #eee;
    }
    .price-label {
      font-weight: bold;
      color: #333;
    }
    .price-value {
      color: #2196F3;
      font-weight: bold;
    }
    .card-actions {
      display: flex;
      gap: 10px;
      margin-top: 15px;
    }
    .card-actions a,
    .card-actions button {
      flex: 1;
      padding: 8px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
      text-decoration: none;
      text-align: center;
    }
    .success-msg {
      background: #d4edda;
      color: #155724;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 20px;
    }
    .stats {
      background: white;
      padding: 15px;
      border-radius: 4px;
      margin-bottom: 20px;
      border-left: 4px solid #2196F3;
    }
    .stats strong {
      color: #2196F3;
    }
  </style>
</head>
<body>
  <?php include base_path('legacy/includes/header.php'); ?>
  <?php include base_path('legacy/includes/sidebar.php'); ?>
  
  <div class="main-content">
    <div class="visa-manager-container">
      <div class="header-section">
        <h1>🛂 Visa Manager</h1>
        <div>
          <input type="search" class="search-bar" id="searchInput" placeholder="Search visas...">
          <a href="visa_add.php" class="btn-primary">+ Add New Visa</a>
        </div>
      </div>
      
      <?php if($msg): ?>
        <div class="success-msg">✓ <?php echo htmlspecialchars($msg); ?></div>
      <?php endif; ?>
      
      <div class="stats">
        📊 Total Visas: <strong><?php echo count($visas); ?></strong> | 
        Categories: <strong><?php echo count(array_unique(array_column($visas, 'g'))); ?></strong>
      </div>
      
      <div class="visa-grid">
        <?php foreach($visas as $visa): ?>
          <div class="visa-card" data-name="<?php echo strtolower($visa['name']); ?>">
            <div class="visa-header">
              <?php echo $visa['flag'] ?? '🏴'; ?> <?php echo htmlspecialchars($visa['name']); ?>
            </div>
            
            <div class="visa-badge">
              <?php echo $groups[$visa['g']] ?? $visa['g']; ?>
            </div>
            
            <div class="visa-info">
              <strong>Type:</strong> <?php echo htmlspecialchars($visa['type']); ?>
            </div>
            
            <div class="visa-info">
              <strong>Processing:</strong> <?php echo htmlspecialchars($visa['proc']); ?>
            </div>
            
            <div class="price-row">
              <div>
                <span class="price-label">Customer</span>
                <div class="price-value"><?php echo htmlspecialchars($visa['price']); ?></div>
              </div>
              <div>
                <span class="price-label">Company</span>
                <div class="price-value"><?php echo htmlspecialchars($visa['coPrice'] ?? 'N/A'); ?></div>
              </div>
            </div>
            
            <?php if(isset($visa['opts']) && count($visa['opts']) > 0): ?>
              <div class="visa-info" style="background: #f0f0f0; padding: 8px; border-radius: 3px; margin: 10px 0;">
                📋 <strong><?php echo count($visa['opts']); ?> options</strong>
              </div>
            <?php endif; ?>
            
            <div class="card-actions">
              <a href="visa_edit.php?id=<?php echo urlencode($visa['id']); ?>" class="btn-edit">✏️ Edit</a>
              <button class="btn-delete" onclick="if(confirm('Delete <?php echo addslashes($visa['name']); ?>?')) window.location='visa_manager.php?delete=1&id=<?php echo urlencode($visa['id']); ?>'">🗑️ Delete</button>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  </div>
  
  <?php include base_path('legacy/includes/footer.php'); ?>
  
  <script>
    document.getElementById('searchInput').addEventListener('keyup', function(){
      const query = this.value.toLowerCase();
      document.querySelectorAll('.visa-card').forEach(card => {
        const name = card.dataset.name;
        card.style.display = name.includes(query) ? '' : 'none';
      });
    });
  </script>
</body>
</html>
