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

// Load visa data
$dataFile = __DIR__ . '/../customer/visas_data.json';
$visas = [];
$error = '';

if(!file_exists($dataFile)){
  // Create file if it doesn't exist
  $data = ['visas' => [], 'updated_at' => date('Y-m-d H:i:s'), 'version' => 1];
  file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
}

$fileContent = file_get_contents($dataFile);
if($fileContent === false){
  $error = 'Cannot read visa data file';
} else {
  $data = json_decode($fileContent, true);
  $visas = $data['visas'] ?? [];
}

// Handle delete
if(isset($_GET['delete']) && isset($_GET['id'])){
  $id = $_GET['id'];
  $newVisas = array_filter($visas, function($v) use ($id){ return $v['id'] !== $id; });
  $data['visas'] = array_values($newVisas);
  file_put_contents($dataFile, json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
  \App\Legacy\Runtime::header('Location: visa_admin.php?msg=Visa deleted');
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
  <title>Visa Admin - Travel Agency</title>
  <link rel="stylesheet" href="../assets/css/admin.css">
  <link rel="stylesheet" href="../assets/css/professional.css">
  <style>
    .visa-admin-container {
      padding: 30px;
      max-width: 1200px;
      margin: 0 auto;
    }
    .header-bar {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 30px;
      background: white;
      padding: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .search-add {
      display: flex;
      gap: 10px;
    }
    .search-add input {
      padding: 8px 15px;
      border: 1px solid #ddd;
      border-radius: 4px;
      width: 250px;
    }
    .btn {
      padding: 10px 20px;
      border: none;
      border-radius: 4px;
      cursor: pointer;
      text-decoration: none;
      display: inline-block;
      font-size: 14px;
    }
    .btn-add {
      background: #4CAF50;
      color: white;
    }
    .btn-add:hover {
      background: #45a049;
    }
    .btn-edit {
      background: #2196F3;
      color: white;
      padding: 6px 12px;
      font-size: 12px;
    }
    .btn-delete {
      background: #f44336;
      color: white;
      padding: 6px 12px;
      font-size: 12px;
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
    .visa-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
      gap: 20px;
    }
    .visa-card {
      background: white;
      border: 1px solid #ddd;
      border-radius: 8px;
      padding: 18px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
      transition: all 0.3s;
    }
    .visa-card:hover {
      box-shadow: 0 4px 12px rgba(0,0,0,0.15);
      transform: translateY(-2px);
    }
    .visa-title {
      font-size: 18px;
      font-weight: bold;
      margin-bottom: 8px;
    }
    .visa-badge {
      display: inline-block;
      background: #e0e0e0;
      padding: 4px 8px;
      border-radius: 3px;
      font-size: 11px;
      margin-bottom: 12px;
    }
    .visa-info {
      font-size: 13px;
      color: #555;
      margin: 8px 0;
    }
    .visa-prices {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 10px;
      margin: 12px 0;
      padding: 12px 0;
      border-top: 1px solid #eee;
      border-bottom: 1px solid #eee;
    }
    .price-item {
      text-align: center;
    }
    .price-label {
      font-size: 11px;
      color: #999;
    }
    .price-value {
      font-size: 16px;
      font-weight: bold;
      color: #2196F3;
    }
    .card-actions {
      display: flex;
      gap: 8px;
      margin-top: 12px;
    }
    .card-actions a,
    .card-actions button {
      flex: 1;
      padding: 8px;
      border: none;
      border-radius: 3px;
      cursor: pointer;
      font-size: 12px;
      text-decoration: none;
      text-align: center;
    }
    .empty-state {
      background: white;
      padding: 60px 20px;
      border-radius: 8px;
      text-align: center;
      color: #999;
    }
    .empty-state h3 {
      margin-bottom: 20px;
      color: #666;
    }
    .stats-bar {
      background: white;
      padding: 15px 20px;
      border-radius: 8px;
      margin-bottom: 20px;
      display: flex;
      justify-content: space-between;
      align-items: center;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .stat {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .stat-number {
      font-size: 24px;
      font-weight: bold;
      color: #2196F3;
    }
    .stat-label {
      color: #666;
      font-size: 13px;
    }
  </style>
</head>
<body>
  <?php include '../includes/header.php'; ?>
  <?php include '../includes/sidebar.php'; ?>
  
  <div class="main-content">
    <div class="visa-admin-container">
      <h1>🛂 Visa Management</h1>
      
      <?php if($msg): ?>
        <div class="success-msg">✓ <?php echo htmlspecialchars($msg); ?></div>
      <?php endif; ?>
      
      <?php if($error): ?>
        <div class="error-msg">✗ Error: <?php echo htmlspecialchars($error); ?></div>
      <?php endif; ?>
      
      <div class="header-bar">
        <div class="search-add">
          <input type="search" id="searchInput" placeholder="Search visas...">
          <a href="visa_admin_add.php" class="btn btn-add">+ Add Visa</a>
        </div>
      </div>
      
      <?php if(count($visas) > 0): ?>
        <div class="stats-bar">
          <div class="stat">
            <span class="stat-number"><?php echo count($visas); ?></span>
            <span class="stat-label">Total Visas</span>
          </div>
          <div class="stat">
            <span class="stat-number"><?php echo count(array_unique(array_column($visas, 'g'))); ?></span>
            <span class="stat-label">Categories</span>
          </div>
        </div>
        
        <div class="visa-grid">
          <?php foreach($visas as $visa): ?>
            <div class="visa-card" data-search="<?php echo strtolower($visa['name']); ?>">
              <div class="visa-title"><?php echo htmlspecialchars($visa['name']); ?></div>
              <div class="visa-badge"><?php echo $groups[$visa['g']] ?? $visa['g']; ?></div>
              
              <div class="visa-info">
                <strong>Type:</strong> <?php echo htmlspecialchars(substr($visa['type'], 0, 30)); ?>
              </div>
              
              <div class="visa-prices">
                <div class="price-item">
                  <div class="price-label">Customer</div>
                  <div class="price-value"><?php echo htmlspecialchars($visa['price']); ?></div>
                </div>
                <div class="price-item">
                  <div class="price-label">Company</div>
                  <div class="price-value"><?php echo htmlspecialchars($visa['coPrice'] ?? '—'); ?></div>
                </div>
              </div>
              
              <div class="card-actions">
                <a href="visa_admin_edit.php?id=<?php echo urlencode($visa['id']); ?>" class="btn-edit">Edit</a>
                <button class="btn-delete" onclick="if(confirm('Delete this visa?')) window.location='visa_admin.php?delete=1&id=<?php echo urlencode($visa['id']); ?>'">Delete</button>
              </div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php else: ?>
        <div class="empty-state">
          <h3>📭 No Visas Yet</h3>
          <p>Start by adding your first visa</p>
          <a href="visa_admin_add.php" class="btn btn-add">+ Add Your First Visa</a>
        </div>
      <?php endif; ?>
    </div>
  </div>
  
  <?php include '../includes/footer.php'; ?>
  
  <script>
    document.getElementById('searchInput')?.addEventListener('keyup', function(){
      const query = this.value.toLowerCase();
      document.querySelectorAll('.visa-card').forEach(card => {
        const searchText = card.dataset.search;
        card.style.display = searchText.includes(query) ? '' : 'none';
      });
    });
  </script>
</body>
</html>
