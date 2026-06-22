<?php
// admin-dashboard.php
$page_title = "Admin Control Panel";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_role('admin');

$error = '';
$success = '';

// 1. Handle Delete User
if (isset($_GET['action']) && $_GET['action'] === 'delete_user' && isset($_GET['user_id'])) {
    $user_delete_id = (int)$_GET['user_id'];
    
    // Prevent self-deletion
    if ($user_delete_id == $_SESSION['user_id']) {
        $error = "You cannot delete your own admin account.";
    } else {
        try {
            $stmtDelUser = $pdo->prepare("DELETE FROM users WHERE id = ?");
            $stmtDelUser->execute([$user_delete_id]);
            $success = "User account deleted successfully.";
        } catch (PDOException $e) {
            $error = "Failed to delete user: " . $e->getMessage();
        }
    }
}

// 2. Handle Delete Machine Listing
if (isset($_GET['action']) && $_GET['action'] === 'delete_machine' && isset($_GET['machine_id'])) {
    $machine_delete_id = (int)$_GET['machine_id'];
    try {
        $stmtDelMachine = $pdo->prepare("DELETE FROM machines WHERE id = ?");
        $stmtDelMachine.execute([$machine_delete_id]);
        $success = "Machine listing removed successfully.";
    } catch (PDOException $e) {
        $error = "Failed to delete machine: " . $e->getMessage();
    }
}

// 3. Handle Toggle Listing Availability / Approval
if (isset($_GET['action']) && $_GET['action'] === 'toggle_machine' && isset($_GET['machine_id'])) {
    $machine_toggle_id = (int)$_GET['machine_id'];
    try {
        $stmtGetStatus = $pdo->prepare("SELECT availability_status FROM machines WHERE id = ?");
        $stmtGetStatus->execute([$machine_toggle_id]);
        $status = $stmtGetStatus->fetchColumn();
        
        $new_status = ($status == 1) ? 0 : 1;
        $stmtToggle = $pdo->prepare("UPDATE machines SET availability_status = ? WHERE id = ?");
        $stmtToggle->execute([$new_status, $machine_toggle_id]);
        
        $success = "Machine listing status toggled successfully.";
    } catch (PDOException $e) {
        $error = "Failed to toggle listing status.";
    }
}

// Fetch Metrics
try {
    // Total users
    $total_users = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    // Farmers
    $total_farmers = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'farmer'")->fetchColumn();
    // Owners
    $total_owners = $pdo->query("SELECT COUNT(*) FROM users WHERE role = 'owner'")->fetchColumn();
    // Machines
    $total_machines = $pdo->query("SELECT COUNT(*) FROM machines")->fetchColumn();
    // Bookings
    $total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
    // Revenue
    $total_revenue = $pdo->query("SELECT SUM(amount) FROM payments WHERE status = 'success'")->fetchColumn() ?: 0.00;

    // Fetch lists
    $users_list = $pdo->query("SELECT * FROM users ORDER BY created_at DESC")->fetchAll();
    
    $machines_list = $pdo->query("
        SELECT m.*, u.fullname as owner_name 
        FROM machines m 
        JOIN users u ON m.owner_id = u.id 
        ORDER BY m.created_at DESC
    ")->fetchAll();
    
    $bookings_list = $pdo->query("
        SELECT b.*, m.name as machine_name, f.fullname as farmer_name, o.fullname as owner_name
        FROM bookings b
        JOIN machines m ON b.machine_id = m.id
        JOIN users f ON b.farmer_id = f.id
        JOIN users o ON m.owner_id = o.id
        ORDER BY b.created_at DESC
    ")->fetchAll();

    $payments_list = $pdo->query("
        SELECT p.*, f.fullname as farmer_name, b.machine_id, m.name as machine_name
        FROM payments p
        JOIN bookings b ON p.booking_id = b.id
        JOIN users f ON p.user_id = f.id
        JOIN machines m ON b.machine_id = m.id
        ORDER BY p.payment_date DESC
    ")->fetchAll();

} catch (PDOException $e) {
    $error = "Database Fetch Error: " . $e->getMessage();
}
?>

<div class="dashboard-layout">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-crown"></i> Admin Control
        </div>
        <div class="sidebar-menu">
            <a href="#overview" class="active"><i class="fas fa-chart-line"></i> System Metrics</a>
            <a href="#users"><i class="fas fa-users"></i> Manage Users</a>
            <a href="#machines"><i class="fas fa-tractor"></i> Manage Listings</a>
            <a href="#bookings"><i class="fas fa-calendar-check"></i> Monitor Rentals</a>
            <a href="#payments"><i class="fas fa-indian-rupee-sign"></i> Manage Payments</a>
        </div>
    </aside>

    <!-- Main Dashboard Area -->
    <main class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h2>Admin Control Center</h2>
                <p style="color: var(--text-muted);">Oversee platforms accounts, moderate equipment listings, and inspect system-wide transactions.</p>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>

        <?php if (!empty($success)): ?>
            <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
        <?php endif; ?>

        <!-- Overview Section -->
        <section id="overview" style="padding: 0; margin-bottom: 40px;">
            <div class="metrics-grid">
                <div class="metric-card">
                    <div class="metric-info">
                        <h4>Total Users</h4>
                        <h2><?php echo $total_users; ?></h2>
                        <span style="font-size:0.75rem; color:var(--text-muted);"><?php echo $total_farmers; ?> Farmers / <?php echo $total_owners; ?> Owners</span>
                    </div>
                    <div class="metric-icon"><i class="fas fa-users"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h4>Total Equipment</h4>
                        <h2><?php echo $total_machines; ?></h2>
                    </div>
                    <div class="metric-icon" style="color:var(--primary); background-color: rgba(46,125,50,0.1);"><i class="fas fa-tractor"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h4>Total Bookings</h4>
                        <h2><?php echo $total_bookings; ?></h2>
                    </div>
                    <div class="metric-icon" style="color:var(--warning); background-color: rgba(245,124,0,0.1);"><i class="fas fa-calendar-check"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h4>Total Revenue</h4>
                        <h2>₹<?php echo number_format($total_revenue, 2); ?></h2>
                    </div>
                    <div class="metric-icon" style="color:var(--success); background-color: rgba(56,142,60,0.1);"><i class="fas fa-indian-rupee-sign"></i></div>
                </div>
            </div>
        </section>

        <!-- Manage Users Section -->
        <section id="users" style="padding: 0; margin-bottom: 40px; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">Platform Users</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>User ID</th>
                            <th>Full Name</th>
                            <th>Email Address</th>
                            <th>Phone</th>
                            <th>Role</th>
                            <th>Joined On</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users_list as $u): ?>
                            <tr>
                                <td>#<?php echo $u['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($u['fullname']); ?></strong></td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>+91 <?php echo htmlspecialchars($u['phone']); ?></td>
                                <td>
                                    <span class="badge <?php echo $u['role'] == 'admin' ? 'badge-danger' : ($u['role'] == 'owner' ? 'badge-warning' : 'badge-success'); ?>">
                                        <?php echo ucfirst($u['role']); ?>
                                    </span>
                                </td>
                                <td><?php echo date('d M Y', strtotime($u['created_at'])); ?></td>
                                <td>
                                    <?php if ($u['role'] !== 'admin'): ?>
                                        <a href="admin-dashboard.php?action=delete_user&user_id=<?php echo $u['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Are you sure you want to remove this user? This will delete all their listings/bookings.');"><i class="fas fa-trash-alt"></i> Delete</a>
                                    <?php else: ?>
                                        <span style="font-size:0.8rem; color:var(--text-muted);">Protected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Manage Listings Section -->
        <section id="machines" style="padding: 0; margin-bottom: 40px; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">Moderate Machinery Listings</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Machine ID</th>
                            <th>Machine Name</th>
                            <th>Category</th>
                            <th>Rate / Day</th>
                            <th>Location</th>
                            <th>Owner</th>
                            <th>Listing Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($machines_list as $m): ?>
                            <tr>
                                <td>#<?php echo $m['id']; ?></td>
                                <td>
                                    <div style="display: flex; gap: 10px; align-items: center;">
                                        <img src="<?php echo htmlspecialchars($m['image_path']); ?>" style="width: 50px; height: 35px; object-fit: cover; border-radius: var(--radius);" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=300'">
                                        <strong><?php echo htmlspecialchars($m['name']); ?></strong>
                                    </div>
                                </td>
                                <td><?php echo ucwords($m['category']); ?></td>
                                <td style="font-weight:600; color:var(--primary);">₹<?php echo number_format($m['price_per_day'], 2); ?></td>
                                <td><?php echo htmlspecialchars($m['location']); ?></td>
                                <td><?php echo htmlspecialchars($m['owner_name']); ?></td>
                                <td>
                                    <?php echo $m['availability_status'] == 1 ? '<span class="badge badge-success">Approved / Active</span>' : '<span class="badge badge-danger">Blocked / Hidden</span>'; ?>
                                </td>
                                <td>
                                    <div style="display: flex; gap: 8px;">
                                        <a href="admin-dashboard.php?action=toggle_machine&machine_id=<?php echo $m['id']; ?>" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-toggle-on"></i> Toggle</a>
                                        <a href="admin-dashboard.php?action=delete_machine&machine_id=<?php echo $m['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Are you sure you want to delete this machinery listing?');"><i class="fas fa-trash-alt"></i> Delete</a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Monitor Rentals Section -->
        <section id="bookings" style="padding: 0; margin-bottom: 40px; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">System-Wide Bookings</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Booking ID</th>
                            <th>Machine Name</th>
                            <th>Farmer (Renter)</th>
                            <th>Owner (Lessor)</th>
                            <th>Dates Period</th>
                            <th>Total Price</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($bookings_list as $b): ?>
                            <tr>
                                <td>#<?php echo $b['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($b['machine_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($b['farmer_name']); ?></td>
                                <td><?php echo htmlspecialchars($b['owner_name']); ?></td>
                                <td style="font-size:0.85rem;">
                                    <div><strong>Start:</strong> <?php echo date('d M Y', strtotime($b['start_date'])); ?></div>
                                    <div><strong>End:</strong> <?php echo date('d M Y', strtotime($b['end_date'])); ?></div>
                                </td>
                                <td style="font-weight:700; color:var(--primary);">₹<?php echo number_format($b['total_price'], 2); ?></td>
                                <td>
                                    <?php if ($b['status'] === 'pending'): ?>
                                        <span class="badge badge-warning">Pending</span>
                                    <?php elseif ($b['status'] === 'approved'): ?>
                                        <span class="badge badge-success">Approved</span>
                                    <?php elseif ($b['status'] === 'completed'): ?>
                                        <span class="badge badge-info">Completed</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Rejected</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <!-- Manage Payments Section -->
        <section id="payments" style="padding: 0; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">Global Payment Logs</h3>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Payment ID</th>
                            <th>Booking ID</th>
                            <th>Farmer</th>
                            <th>Machine Name</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Transaction ID</th>
                            <th>Payment Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($payments_list as $p): ?>
                            <tr>
                                <td>#<?php echo $p['id']; ?></td>
                                <td>#<?php echo $p['booking_id']; ?></td>
                                <td><?php echo htmlspecialchars($p['farmer_name']); ?></td>
                                <td><?php echo htmlspecialchars($p['machine_name']); ?></td>
                                <td style="font-weight:700; color:var(--primary);">₹<?php echo number_format($p['amount'], 2); ?></td>
                                <td><span class="badge badge-info"><?php echo strtoupper($p['payment_method']); ?></span></td>
                                <td>
                                    <?php echo $p['status'] === 'success' ? '<span class="badge badge-success">Success</span>' : '<span class="badge badge-warning">Pending</span>'; ?>
                                </td>
                                <td><code><?php echo $p['transaction_id'] ? htmlspecialchars($p['transaction_id']) : 'N/A'; ?></code></td>
                                <td style="font-size:0.85rem;"><?php echo date('d M Y, H:i A', strtotime($p['payment_date'])); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<?php require_once 'includes/footer.php'; ?>
