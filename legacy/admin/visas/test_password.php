<?php
/**
 * Password Verification Test Helper
 * This page helps verify that the admin password is working correctly
 */

require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../includes/auth.php';

lg_requireLogin();
if ($_SESSION['role'] !== 'admin') {
    throw new \App\Legacy\LegacyExit('Admin access required');
}

$hash = '$2y$10$X8E37RW.gN20h00rLwlIsOl.wrek/qa9Bf24TGSuwzAr9qOUaUbLK';
$testPassword = isset($_POST['test_password']) ? $_POST['test_password'] : '';
$result = '';

if ($testPassword) {
    $result = password_verify($testPassword, $hash);
}

?>
<!DOCTYPE html>
<html>
<head>
    <title>Password Test</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;600&display=swap" rel="stylesheet">
    <style>
        body {
            font-family: 'Poppins', sans-serif;
            background: #f4f5f7;
            display: flex;
            align-items: center;
            justify-content: center;
            min-height: 100vh;
            margin: 0;
            padding: 20px;
        }
        .container {
            background: white;
            border-radius: 12px;
            padding: 40px;
            box-shadow: 0 10px 40px rgba(0,0,0,0.1);
            max-width: 500px;
            width: 100%;
        }
        h1 {
            color: #0C447C;
            margin-top: 0;
        }
        .info-box {
            background: #e7f3ff;
            border-left: 4px solid #0C447C;
            padding: 15px;
            margin-bottom: 20px;
            border-radius: 4px;
        }
        .info-box strong {
            display: block;
            margin-bottom: 5px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        label {
            display: block;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        input {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 6px;
            font-size: 14px;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }
        input:focus {
            outline: none;
            border-color: #0C447C;
            box-shadow: 0 0 0 3px rgba(12, 68, 124, 0.1);
        }
        button {
            width: 100%;
            padding: 12px;
            background: #0C447C;
            color: white;
            border: none;
            border-radius: 6px;
            font-weight: 600;
            cursor: pointer;
            font-family: 'Poppins', sans-serif;
            font-size: 14px;
            transition: background 0.3s;
        }
        button:hover {
            background: #0a3560;
        }
        .result {
            margin-top: 30px;
            padding: 15px;
            border-radius: 6px;
            text-align: center;
            font-weight: 600;
        }
        .result.success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        .result.error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        .result i {
            margin-right: 8px;
        }
        .back-link {
            margin-top: 20px;
            text-align: center;
        }
        .back-link a {
            color: #0C447C;
            text-decoration: none;
        }
        .back-link a:hover {
            text-decoration: underline;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1><i class="fas fa-lock"></i> Password Verification Test</h1>
        
        <div class="info-box">
            <strong>Correct Password: london2025</strong>
            Try entering this password to test if the verification works.
        </div>

        <form method="POST">
            <div class="form-group">
                <label for="test_password">Test Admin Password</label>
                <input type="password" id="test_password" name="test_password" autofocus autocomplete="off">
            </div>
            <button type="submit">Test Password</button>
        </form>

        <?php if ($testPassword !== ''): ?>
            <div class="result <?php echo $result ? 'success' : 'error'; ?>">
                <?php if ($result): ?>
                    <i class="fas fa-check-circle"></i>
                    ✅ Password is CORRECT! The verification works.
                <?php else: ?>
                    <i class="fas fa-times-circle"></i>
                    ❌ Password is INCORRECT. Please try again.
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="back-link">
            <a href="services.php?action=new">← Back to Visa Services</a>
        </div>
    </div>
</body>
</html>
