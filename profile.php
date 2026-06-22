<?php
// profile.php
$page_title = "My Profile";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_login();

$error = '';
$success = '';

// Handle marking all notifications as read
if (isset($_GET['read_all']) && $_GET['read_all'] == 1) {
    try {
        $stmt = $pdo->prepare("UPDATE notifications SET is_read = 1 WHERE user_id = ?");
        $stmt->execute([$current_user['id']]);
        header("Location: profile.php");
        exit;
    } catch (PDOException $e) {
        $error = "Error marking notifications: " . $e->getMessage();
    }
}

// Handle profile update
if (isset($_POST['update_profile'])) {
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');

    if (empty($fullname) || empty($phone) || empty($address)) {
        $error = "All profile fields are required.";
    } else {
        try {
            $stmt = $pdo->prepare("UPDATE users SET fullname = ?, phone = ?, address = ? WHERE id = ?");
            $stmt->execute([$fullname, $phone, $address, $current_user['id']]);
            $success = "Profile updated successfully!";
            
            // Refresh user details
            $stmtUser = $pdo->prepare("SELECT * FROM users WHERE id = ?");
            $stmtUser->execute([$current_user['id']]);
            $current_user = $stmtUser->fetch();
            $_SESSION['user_name'] = $fullname;
        } catch (PDOException $e) {
            $error = "Error updating profile: " . $e->getMessage();
        }
    }
}

// Handle password change
if (isset($_POST['change_password'])) {
    $old_pass = $_POST['old_password'] ?? '';
    $new_pass = $_POST['new_password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';

    if (empty($old_pass) || empty($new_pass) || empty($confirm_pass)) {
        $error = "All password fields are required.";
    } elseif ($new_pass !== $confirm_pass) {
        $error = "New passwords do not match.";
    } elseif (strlen($new_pass) < 6) {
        $error = "New password must be at least 6 characters long.";
    } else {
        try {
            // Verify old password
            if (password_verify($old_pass, $current_user['password'])) {
                $new_hash = password_hash($new_pass, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = ?");
                $stmt->execute([$new_hash, $current_user['id']]);
                $success = "Password changed successfully!";
                create_notification($pdo, $current_user['id'], "Your account password was updated successfully.");
            } else {
                $error = "Incorrect current password.";
            }
        } catch (PDOException $e) {
            $error = "Error updating password: " . $e->getMessage();
        }
    }
}

// Fetch some dashboard metrics for summary
$role_metrics = [];
if ($current_user['role'] === 'farmer') {
    // Total bookings, total active, wishlist count
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE farmer_id = ?");
    $stmtCount->execute([$current_user['id']]);
    $role_metrics['total_bookings'] = $stmtCount->fetchColumn();

    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE farmer_id = ? AND status IN ('pending', 'approved')");
    $stmtActive->execute([$current_user['id']]);
    $role_metrics['active_bookings'] = $stmtActive->fetchColumn();

    $stmtWish = $pdo->prepare("SELECT COUNT(*) FROM wishlist WHERE user_id = ?");
    $stmtWish->execute([$current_user['id']]);
    $role_metrics['wishlist_items'] = $stmtWish->fetchColumn();
} elseif ($current_user['role'] === 'owner') {
    // Total machines listed, active rentals on their machines
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM machines WHERE owner_id = ?");
    $stmtCount->execute([$current_user['id']]);
    $role_metrics['total_machines'] = $stmtCount->fetchColumn();

    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN machines m ON b.machine_id = m.id WHERE m.owner_id = ? AND b.status IN ('pending', 'approved')");
    $stmtActive->execute([$current_user['id']]);
    $role_metrics['active_rentals'] = $stmtActive->fetchColumn();
}
?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <div class="section-title" style="text-align: left; margin-bottom: 30px;">
        <h2>My Account Profile</h2>
        <p>Manage your personal details, secure your account, and view settings.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <?php if (!empty($success)): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 30px;">
        <!-- Left Side: User Overview & Stats -->
        <div>
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; text-align: center; box-shadow: var(--shadow); margin-bottom: 20px;">
                <img src="https://api.dicebear.com/7.x/adventurer/svg?seed=<?php echo urlencode($current_user['fullname']); ?>" alt="Profile avatar" style="width: 120px; height: 120px; border-radius: 50%; border: 3px solid var(--primary); margin-bottom: 15px;">
                <h3 style="font-size: 1.4rem; font-weight: 800;"><?php echo htmlspecialchars($current_user['fullname']); ?></h3>
                <span class="badge <?php echo $current_user['role'] == 'admin' ? 'badge-danger' : ($current_user['role'] == 'owner' ? 'badge-warning' : 'badge-success'); ?>" style="display: inline-block; margin-top: 5px;">
                    <?php echo ucfirst($current_user['role']); ?>
                </span>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-top: 10px;"><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($current_user['email']); ?></p>
            </div>

            <!-- Role Metrics -->
            <?php if (!empty($role_metrics)): ?>
                <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; box-shadow: var(--shadow);">
                    <h4 style="margin-bottom: 15px; font-weight: 700; border-bottom: 1px solid var(--border); padding-bottom: 8px;">Activity Summary</h4>
                    <?php if ($current_user['role'] === 'farmer'): ?>
                        <div class="spec-item"><span>Total Bookings</span><span><?php echo $role_metrics['total_bookings']; ?></span></div>
                        <div class="spec-item"><span>Active Rentals</span><span><?php echo $role_metrics['active_bookings']; ?></span></div>
                        <div class="spec-item"><span>Wishlist Saved</span><span><?php echo $role_metrics['wishlist_items']; ?></span></div>
                    <?php else: ?>
                        <div class="spec-item"><span>Machines Listed</span><span><?php echo $role_metrics['total_machines']; ?></span></div>
                        <div class="spec-item"><span>Active Booking Requests</span><span><?php echo $role_metrics['active_rentals']; ?></span></div>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right Side: Edit Profile & Password Form -->
        <div style="display: flex; flex-direction: column; gap: 20px;">
            <!-- Profile Info Form -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                <h3 style="margin-bottom: 20px; font-weight: 700; color: var(--primary-dark);"><i class="fas fa-edit"></i> Edit Personal Details</h3>
                <form action="profile.php" method="POST">
                    <div class="form-row">
                        <div class="form-group">
                            <label for="fullname">Full Name</label>
                            <input type="text" id="fullname" name="fullname" class="form-control" value="<?php echo htmlspecialchars($current_user['fullname']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($current_user['phone']); ?>" pattern="[0-9]{10}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="address">Postal Address</label>
                        <textarea id="address" name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($current_user['address']); ?></textarea>
                    </div>
                    <button type="submit" name="update_profile" class="btn btn-primary">Save Profile</button>
                </form>
            </div>

            <!-- Password Change Form -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                <h3 style="margin-bottom: 20px; font-weight: 700; color: var(--primary-dark);"><i class="fas fa-key"></i> Update Security Password</h3>
                <form action="profile.php" method="POST">
                    <div class="form-group">
                        <label for="old_password">Current Password</label>
                        <input type="password" id="old_password" name="old_password" class="form-control" placeholder="Enter current password" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="new_password">New Password</label>
                            <input type="password" id="new_password" name="new_password" class="form-control" placeholder="Min 6 characters" required>
                        </div>
                        <div class="form-group">
                            <label for="confirm_password">Confirm New Password</label>
                            <input type="password" id="confirm_password" name="confirm_password" class="form-control" placeholder="Re-enter password" required>
                        </div>
                    </div>
                    <button type="submit" name="change_password" class="btn btn-secondary">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
