<?php
// includes/header.php
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Global include for database connection
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/notification-helper.php';

$current_user = null;
$cart_count = 0;
$unread_notifications_count = 0;
$notifications = [];

if (isset($_SESSION['user_id'])) {
    // Fetch user details
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $current_user = $stmt->fetch();

    if ($current_user) {
        // Fetch cart count for Farmers
        if ($current_user['role'] === 'farmer') {
            $stmtCart = $pdo->prepare("SELECT COUNT(*) FROM cart WHERE user_id = ?");
            $stmtCart->execute([$current_user['id']]);
            $cart_count = $stmtCart->fetchColumn();
        }

        // Fetch notifications
        $stmtNotif = $pdo->prepare("SELECT * FROM notifications WHERE user_id = ? ORDER BY created_at DESC LIMIT 5");
        $stmtNotif->execute([$current_user['id']]);
        $notifications = $stmtNotif->fetchAll();

        // Fetch unread count
        $stmtUnread = $pdo->prepare("SELECT COUNT(*) FROM notifications WHERE user_id = ? AND is_read = 0");
        $stmtUnread->execute([$current_user['id']]);
        $unread_notifications_count = $stmtUnread->fetchColumn();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($page_title) ? $page_title . " - Kisan Setu" : "Kisan Setu - Farmer Machine Rental System"; ?></title>
    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom Style -->
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<header>
    <div class="container nav-container">
        <a href="index.php" class="logo">
            <i class="fas fa-seedling"></i> Kisan Setu
        </a>
        
        <nav class="nav-links" id="nav-links">
            <a href="index.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'index.php' ? 'active' : ''; ?>">Home</a>
            <a href="machines.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'machines.php' ? 'active' : ''; ?>">Machines</a>
            <a href="about.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'about.php' ? 'active' : ''; ?>">About Us</a>
            <a href="contact.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'contact.php' ? 'active' : ''; ?>">Contact Us</a>
            
            <?php if ($current_user): ?>
                <?php if ($current_user['role'] === 'owner'): ?>
                    <a href="owner-dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'owner-dashboard.php' ? 'active' : ''; ?>">Owner Dashboard</a>
                <?php elseif ($current_user['role'] === 'admin'): ?>
                    <a href="admin-dashboard.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'admin-dashboard.php' ? 'active' : ''; ?>">Admin Panel</a>
                <?php elseif ($current_user['role'] === 'farmer'): ?>
                    <a href="orders.php" class="<?php echo basename($_SERVER['PHP_SELF']) == 'orders.php' ? 'active' : ''; ?>">My Rentals</a>
                <?php endif; ?>
            <?php endif; ?>
        </nav>

        <div class="nav-actions">
            <!-- Theme Toggle -->
            <button id="theme-toggle-btn" class="theme-toggle" title="Toggle Theme">
                <i class="fas fa-moon"></i>
            </button>

            <?php if ($current_user): ?>
                <!-- Cart (Farmer only) -->
                <?php if ($current_user['role'] === 'farmer'): ?>
                    <a href="cart.php" class="cart-toggle" title="View Cart">
                        <i class="fas fa-shopping-cart"></i>
                        <?php if ($cart_count > 0): ?>
                            <span class="badge-count"><?php echo $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    
                    <a href="wishlist.php" class="cart-toggle" title="View Wishlist" style="color: var(--danger);">
                        <i class="fas fa-heart"></i>
                    </a>
                <?php endif; ?>

                <!-- Notifications Dropdown -->
                <div class="notif-menu">
                    <button class="notif-toggle" title="Notifications">
                        <i class="fas fa-bell"></i>
                        <?php if ($unread_notifications_count > 0): ?>
                            <span class="badge-count"><?php echo $unread_notifications_count; ?></span>
                        <?php endif; ?>
                    </button>
                    <div class="notif-dropdown">
                        <div class="notif-header">
                            <span>Notifications</span>
                            <?php if ($unread_notifications_count > 0): ?>
                                <a href="profile.php?read_all=1" style="font-size: 0.75rem; color: var(--primary);">Mark all read</a>
                            <?php endif; ?>
                        </div>
                        <?php if (empty($notifications)): ?>
                            <div class="notif-empty">No new notifications</div>
                        <?php else: ?>
                            <?php foreach ($notifications as $n): ?>
                                <div class="notif-item <?php echo $n['is_read'] == 0 ? 'unread' : ''; ?>">
                                    <p><?php echo htmlspecialchars($n['message']); ?></p>
                                    <span class="notif-time"><?php echo date('d M Y, h:i A', strtotime($n['created_at'])); ?></span>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>

                <!-- User Dropdown Menu -->
                <div class="user-menu">
                    <button class="user-profile-btn">
                        <img src="assets/images/user_avatar.jpg" alt="User Profile" onerror="this.src='https://api.dicebear.com/7.x/adventurer/svg?seed=<?php echo urlencode($current_user['fullname']); ?>'">
                        <span><?php echo htmlspecialchars(explode(' ', $current_user['fullname'])[0]); ?></span>
                        <i class="fas fa-caret-down"></i>
                    </button>
                    <div class="dropdown-menu">
                        <a href="profile.php"><i class="fas fa-user-circle"></i> My Profile</a>
                        <?php if ($current_user['role'] === 'farmer'): ?>
                            <a href="orders.php"><i class="fas fa-history"></i> Rent History</a>
                            <a href="wishlist.php"><i class="fas fa-heart"></i> Wishlist</a>
                        <?php elseif ($current_user['role'] === 'owner'): ?>
                            <a href="owner-dashboard.php"><i class="fas fa-tasks"></i> Manage Machines</a>
                        <?php elseif ($current_user['role'] === 'admin'): ?>
                            <a href="admin-dashboard.php"><i class="fas fa-chart-line"></i> Admin Controls</a>
                        <?php endif; ?>
                        <div class="dropdown-divider"></div>
                        <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                    </div>
                </div>
            <?php else: ?>
                <a href="login.php" class="btn btn-secondary btn-sm">Login</a>
                <a href="register.php" class="btn btn-primary btn-sm">Register</a>
            <?php endif; ?>
            
            <button class="mobile-nav-toggle" id="mobile-nav-toggle">
                <i class="fas fa-bars"></i>
            </button>
        </div>
    </div>
</header>

<div class="toast-container" id="toast-container"></div>

<!-- Mobile Nav Drawer script helper -->
<script>
document.getElementById('mobile-nav-toggle')?.addEventListener('click', function() {
    const links = document.getElementById('nav-links');
    if (links.style.display === 'flex') {
        links.style.display = '';
    } else {
        links.style.display = 'flex';
        links.style.flexDirection = 'column';
        links.style.position = 'absolute';
        links.style.top = '70px';
        links.style.left = '0';
        links.style.right = '0';
        links.style.backgroundColor = 'var(--surface)';
        links.style.borderBottom = '1px solid var(--border)';
        links.style.padding = '15px';
        links.style.gap = '10px';
    }
});
</script>
