<?php
// Start session if not already started
if (!session_id()) {
    \App\Legacy\Runtime::sessionStart();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?? 'London Gate-KRD' ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= APP_URL ?>/assets/css/style.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar">
        <div class="container">
            <a href="<?= APP_URL ?>" class="logo">
                <i class="fas fa-plane-departure"></i> <?= APP_NAME ?>
            </a>
            <ul class="nav-links">
                <li><a href="<?= APP_URL ?>/index.php" class="<?= basename($_SERVER['PHP_SELF']) === 'index.php' && !strpos($_SERVER['PHP_SELF'], 'admin') ? 'active' : '' ?>">Home</a></li>
                <li><a href="<?= APP_URL ?>/customer/visa_guide.html" class="<?= (basename($_SERVER['PHP_SELF']) === 'visa_guide.html' || basename($_SERVER['PHP_SELF']) === 'visa_services.php') ? 'active' : '' ?>">Visas</a></li>
                <li><a href="<?= APP_URL ?>/about.php" class="<?= basename($_SERVER['PHP_SELF']) === 'about.php' ? 'active' : '' ?>">About</a></li>
                <li><a href="<?= APP_URL ?>/contact.php" class="<?= basename($_SERVER['PHP_SELF']) === 'contact.php' ? 'active' : '' ?>">Contact</a></li>
            </ul>
            <div class="nav-right">
                <a href="<?= APP_URL ?>/customer/book_ticket.php" class="btn btn-primary">Book Now</a>
                <?php if (!isset($_SESSION['user_id'])): ?>
                    <a href="<?= APP_URL ?>/admin/login.php" class="btn btn-admin" title="Click to login to admin panel"><i class="fas fa-sign-in-alt"></i> Admin Login</a>
                <?php else: ?>
                    <div class="user-menu">
                        <button class="btn btn-admin" onclick="document.getElementById('userDropdown').classList.toggle('show')" title="Admin menu">
                            <i class="fas fa-user-circle"></i> <?= htmlspecialchars($_SESSION['username'] ?? 'Admin') ?>
                        </button>
                        <div class="dropdown-menu" id="userDropdown">
                            <a href="<?= APP_URL ?>/admin/dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                            <a href="<?= APP_URL ?>/admin/logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                        </div>
                    </div>
                <?php endif; ?>
                <button class="mobile-toggle" onclick="document.querySelector('.nav-links').classList.toggle('show')">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>
    </nav>

    <script>
        // Mobile menu toggle
        document.querySelector('.mobile-toggle')?.addEventListener('click', function() {
            document.querySelector('.nav-links').classList.toggle('show');
        });
    </script>
