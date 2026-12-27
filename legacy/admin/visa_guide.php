<?php
\App\Legacy\Runtime::sessionStart();
include base_path('legacy/config/config.php');
include base_path('legacy/includes/auth.php');

// Check admin access
if(!isset($_SESSION['admin_id'])){
  \App\Legacy\Runtime::header('Location: ../admin/login.php');
  throw new \App\Legacy\LegacyExit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Visa Admin Guide - Admin</title>
  <link rel="stylesheet" href="../../assets/css/admin.css">
  <style>
    .guide-container {
      padding: 30px;
      max-width: 1200px;
    }
    .section {
      background: white;
      padding: 25px;
      margin-bottom: 20px;
      border-radius: 8px;
      box-shadow: 0 2px 4px rgba(0,0,0,0.1);
    }
    .section h2 {
      color: #2196F3;
      border-bottom: 2px solid #2196F3;
      padding-bottom: 10px;
      margin-top: 0;
    }
    .section h3 {
      color: #333;
      margin-top: 20px;
    }
    .code-block {
      background: #f5f5f5;
      border: 1px solid #ddd;
      border-radius: 4px;
      padding: 15px;
      margin: 10px 0;
      font-family: monospace;
      overflow-x: auto;
    }
    .price-example {
      background: #e8f5e9;
      border-left: 4px solid #4CAF50;
      padding: 15px;
      margin: 10px 0;
    }
    .feature-list {
      display: grid;
      grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
      gap: 15px;
      margin: 15px 0;
    }
    .feature-item {
      background: #f0f0f0;
      padding: 15px;
      border-radius: 4px;
      border-left: 4px solid #2196F3;
    }
    .feature-item strong {
      color: #2196F3;
    }
    .nav-buttons {
      display: flex;
      gap: 10px;
      margin-top: 20px;
    }
    .nav-buttons a {
      padding: 10px 20px;
      background: #2196F3;
      color: white;
      text-decoration: none;
      border-radius: 4px;
    }
    .nav-buttons a:hover {
      background: #1976D2;
    }
    .alert {
      background: #fff3cd;
      border: 1px solid #ffc107;
      padding: 12px;
      border-radius: 4px;
      margin-bottom: 15px;
    }
    ul, ol {
      line-height: 1.8;
    }
    table {
      width: 100%;
      border-collapse: collapse;
      margin: 15px 0;
    }
    th, td {
      padding: 10px;
      text-align: left;
      border-bottom: 1px solid #ddd;
    }
    th {
      background: #f5f5f5;
      font-weight: bold;
    }
  </style>
</head>
<body>
  <?php include base_path('legacy/includes/header.php'); ?>
  <?php include base_path('legacy/includes/sidebar.php'); ?>
  
  <div class="main-content">
    <div class="guide-container">
      <h1>📚 Visa Admin System Guide</h1>
      
      <div class="section">
        <h2>🎯 Overview</h2>
        <p>The Visa Admin System allows you to manage all visa offerings with complete control over:</p>
        <div class="feature-list">
          <div class="feature-item">
            <strong>➕ Add Visas</strong><br>
            Create new visa/country entries
          </div>
          <div class="feature-item">
            <strong>✏️ Edit Visas</strong><br>
            Modify existing visa details
          </div>
          <div class="feature-item">
            <strong>🗑️ Delete Visas</strong><br>
            Remove visa from catalog
          </div>
          <div class="feature-item">
            <strong>💰 Dual Pricing</strong><br>
            Set customer & company prices
          </div>
          <div class="feature-item">
            <strong>🔀 Multi-Options</strong><br>
            Support visa variants
          </div>
          <div class="feature-item">
            <strong>📊 Management</strong><br>
            Search, filter & organize
          </div>
        </div>
      </div>
      
      <div class="section">
        <h2>🚀 Getting Started</h2>
        
        <h3>Step 1: Access the Visa Manager</h3>
        <p>Click on <strong>"Visa Manager"</strong> in the admin sidebar to see all your visas in a grid view.</p>
        
        <h3>Step 2: Add Your First Visa</h3>
        <p>Click the <strong>"+ Add New Visa"</strong> button to open the add form.</p>
        
        <h3>Step 3: Fill in the Form</h3>
        <ol>
          <li><strong>Country/Visa Name:</strong> e.g., "France"</li>
          <li><strong>Category:</strong> Choose from Gulf, Schengen, Europe, UK, Americas, Asia, Africa, Pacific</li>
          <li><strong>Visa Type:</strong> e.g., "Schengen Visa (C)"</li>
          <li><strong>Processing Time:</strong> "10 – 15 working days"</li>
          <li><strong>Validity & Stay:</strong> Enter duration details</li>
          <li><strong>Pricing:</strong> Set customer price and company discount price</li>
        </ol>
        
        <h3>Step 4: Save</h3>
        <p>Click <strong>"✅ Add Visa"</strong> to save.</p>
      </div>
      
      <div class="section">
        <h2>💰 Dual Pricing System</h2>
        
        <p>The system supports two pricing tiers:</p>
        
        <table>
          <thead>
            <tr>
              <th>Field</th>
              <th>Description</th>
              <th>Example</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Customer Price</strong></td>
              <td>Regular price shown to all customers</td>
              <td>$110</td>
            </tr>
            <tr>
              <td><strong>Company Price</strong></td>
              <td>Discounted price for authenticated companies (password: london2025)</td>
              <td>$95 (15% off)</td>
            </tr>
          </tbody>
        </table>
        
        <div class="price-example">
          <strong>💡 Example:</strong><br>
          A France Schengen visa has:<br>
          • <strong>Customer:</strong> $110 (what regular customers see)<br>
          • <strong>Company:</strong> $95 (15-20% discount for companies)<br><br>
          When a company logs in with password "london2025", all prices automatically switch to company pricing, and a purple "CO" badge appears on prices.
        </div>
      </div>
      
      <div class="section">
        <h2>🔀 Multi-Option Visas</h2>
        
        <p>For visas with multiple options (like UK durations or Thailand variants), use the Multi-Option feature:</p>
        
        <h3>Example: UK Visitor Visa</h3>
        <table>
          <thead>
            <tr>
              <th>Option</th>
              <th>Customer</th>
              <th>Company</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td>6 months</td>
              <td>$395</td>
              <td>$335</td>
            </tr>
            <tr>
              <td>2 years</td>
              <td>$395</td>
              <td>$335</td>
            </tr>
            <tr>
              <td>5 years</td>
              <td>$395</td>
              <td>$335</td>
            </tr>
            <tr>
              <td>10 years</td>
              <td>$395</td>
              <td>$335</td>
            </tr>
          </tbody>
        </table>
        
        <h3>How to Create Multi-Option Visa:</h3>
        <ol>
          <li>Check <strong>"Multiple Options"</strong> radio button</li>
          <li>Enter option labels (one per line): "6 months", "2 years", etc.</li>
          <li>Enter prices for each option</li>
          <li>Enter company discount prices for each option</li>
          <li>Save</li>
        </ol>
      </div>
      
      <div class="section">
        <h2>✏️ Editing Visas</h2>
        
        <ol>
          <li>Go to <strong>Visa Manager</strong></li>
          <li>Find the visa you want to edit</li>
          <li>Click the <strong>✏️ Edit</strong> button on its card</li>
          <li>Modify the fields you want to change</li>
          <li>Click <strong>✅ Update Visa</strong></li>
        </ol>
        
        <div class="alert">
          ⚠️ <strong>Note:</strong> You cannot change the category after creation. If you need a different category, delete and recreate the visa in the correct category.
        </div>
      </div>
      
      <div class="section">
        <h2>🗑️ Deleting Visas</h2>
        
        <ol>
          <li>Go to <strong>Visa Manager</strong></li>
          <li>Find the visa you want to delete</li>
          <li>Click the <strong>🗑️ Delete</strong> button on its card</li>
          <li>Confirm the deletion</li>
        </ol>
        
        <div class="alert">
          ⚠️ <strong>Warning:</strong> Deleting a visa cannot be undone. Make sure you want to remove it permanently.
        </div>
      </div>
      
      <div class="section">
        <h2>🔍 Searching & Managing</h2>
        
        <h3>Search Visas</h3>
        <p>In the Visa Manager, use the search bar to find visas by name. Start typing to filter results in real-time.</p>
        
        <h3>View Statistics</h3>
        <p>The dashboard shows:</p>
        <ul>
          <li>Total number of visas</li>
          <li>Number of categories</li>
          <li>Status indicators</li>
        </ul>
      </div>
      
      <div class="section">
        <h2>📊 Categories</h2>
        
        <p>Organize visas by region:</p>
        <table>
          <thead>
            <tr>
              <th>Category</th>
              <th>Description</th>
            </tr>
          </thead>
          <tbody>
            <tr>
              <td><strong>Gulf</strong></td>
              <td>GCC & Gulf countries (UAE, Saudi, Qatar, Kuwait, etc.)</td>
            </tr>
            <tr>
              <td><strong>Schengen</strong></td>
              <td>European Schengen visa countries</td>
            </tr>
            <tr>
              <td><strong>Europe</strong></td>
              <td>Other European countries (Georgia, Armenia, Russia)</td>
            </tr>
            <tr>
              <td><strong>UK</strong></td>
              <td>United Kingdom visas</td>
            </tr>
            <tr>
              <td><strong>Americas</strong></td>
              <td>USA, Canada, Brazil</td>
            </tr>
            <tr>
              <td><strong>Asia</strong></td>
              <td>Asian countries</td>
            </tr>
            <tr>
              <td><strong>Africa</strong></td>
              <td>African countries</td>
            </tr>
            <tr>
              <td><strong>Pacific</strong></td>
              <td>Australia & Pacific region</td>
            </tr>
          </tbody>
        </table>
      </div>
      
      <div class="section">
        <h2>🛠️ Tools & Utilities</h2>
        
        <h3>Visa Tools Page</h3>
        <p>Access advanced features:</p>
        <ul>
          <li><strong>Load Sample Data:</strong> Load example visas for testing</li>
          <li><strong>Export Data:</strong> Download all visas as JSON for backup</li>
          <li><strong>Import/Sync:</strong> Sync with customer-facing visa guide</li>
        </ul>
        
        <p><a href="<?php echo APP_URL; ?>/admin/visa_tools.php" style="color: #2196F3; text-decoration: none;">📊 Go to Visa Tools →</a></p>
      </div>
      
      <div class="section">
        <h2>❓ Frequently Asked Questions</h2>
        
        <h3>Q: How do customers see company pricing?</h3>
        <p><strong>A:</strong> When customers visit the visa guide and click "🏢 Company" in the header, they're prompted to enter a password. If they enter "london2025", they authenticate as company and see company prices.</p>
        
        <h3>Q: Can I have the same visa in multiple categories?</h3>
        <p><strong>A:</strong> No. Each visa unique ID belongs to one category. Create separate entries if you need variants.</p>
        
        <h3>Q: What if I forget the company password?</h3>
        <p><strong>A:</strong> The password is hardcoded in the visa_guide.html as "london2025". Contact your developer if you need to change it.</p>
        
        <h3>Q: How do I backup my visa data?</h3>
        <p><strong>A:</strong> Go to Visa Tools and click "💾 Export as JSON". This downloads all visa data as a file you can keep safe.</p>
        
        <h3>Q: How do I display the updated visas to customers?</h3>
        <p><strong>A:</strong> The admin visa system is frontend-connected. All changes in the admin panel automatically reflect in the customer-facing visa guide.</p>
      </div>
      
      <div class="nav-buttons">
        <a href="<?php echo APP_URL; ?>/admin/visa_manager.php">📋 Go to Visa Manager</a>
        <a href="<?php echo APP_URL; ?>/admin/visa_add.php">➕ Add New Visa</a>
        <a href="<?php echo APP_URL; ?>/admin/visa_tools.php">🛠️ Visa Tools</a>
      </div>
    </div>
  </div>
  
  <?php include base_path('legacy/includes/footer.php'); ?>
</body>
</html>
