<?php
// login.php
$page_title = "Login";
require_once 'includes/header.php';

$error = '';
$msg = $_GET['msg'] ?? '';

if ($msg === 'login_required') {
    $error = "Please log in to access this page.";
}

if (isset($_SESSION['user_id'])) {
    // Already logged in
    header("Location: index.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = "Please fill in all fields.";
    } else {
        try {
            $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
            $stmt->execute([$email]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {
                // Set Sessions
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_name'] = $user['fullname'];
                $_SESSION['user_role'] = $user['role'];

                // Add login notification
                create_notification($pdo, $user['id'], "You have logged in successfully from IP: " . $_SERVER['REMOTE_ADDR']);

                // Redirect
                if (isset($_SESSION['redirect_url'])) {
                    $redirect = $_SESSION['redirect_url'];
                    unset($_SESSION['redirect_url']);
                    header("Location: " . $redirect);
                } else {
                    if ($user['role'] === 'admin') {
                        header("Location: admin-dashboard.php");
                    } elseif ($user['role'] === 'owner') {
                        header("Location: owner-dashboard.php");
                    } else {
                        header("Location: index.php");
                    }
                }
                exit;
            } else {
                $error = "Invalid email or password.";
            }
        } catch (PDOException $e) {
            $error = "Database error: " . $e->getMessage();
        }
    }
}
?>

<div class="container auth-wrapper">
    <div class="auth-card">
        <div class="auth-header">
            <h2>Welcome Back</h2>
            <p>Access your Kisan Setu account.</p>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <form action="login.php" method="POST" class="auth-form">
            <div class="form-group">
                <label for="email">Email Address</label>
                <input type="email" id="email" name="email" class="form-control" placeholder="e.g. farmer@kisansetu.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" required>
            </div>

            <div class="form-group">
                <label for="password">Password</label>
                <input type="password" id="password" name="password" class="form-control" placeholder="Enter password" required>
            </div>

            <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Log In</button>
        </form>

        <p style="text-align: center; margin-top: 20px; font-size: 0.9rem;">
            Don't have an account? <a href="register.php" style="color: var(--primary); font-weight: 600;">Create Account</a>
        </p>
        
        <div style="margin-top: 25px; padding: 15px; background-color: var(--background); border-radius: var(--radius); border: 1px solid var(--border); font-size: 0.85rem;">
            <p style="font-weight: 700; margin-bottom: 5px; color: var(--primary);"><i class="fas fa-info-circle"></i> Quick Test Logins:</p>
            <ul style="padding-left: 15px; list-style-type: disc;">
                <li>Farmer: <code>farmer@kisansetu.com</code> / <code>Farmer@123</code></li>
                <li>Owner: <code>owner@kisansetu.com</code> / <code>Owner@123</code></li>
                <li>Admin: <code>admin@kisansetu.com</code> / <code>Admin@123</code></li>
            </ul>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
