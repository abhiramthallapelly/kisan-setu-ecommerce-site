<?php
// orders.php
$page_title = "My Rentals";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_role('farmer');

$user_id = $_SESSION['user_id'];
$toast_msg = '';

// Handle redirect toast messages
if (isset($_GET['msg']) && $_GET['msg'] === 'booking_success') {
    $toast_msg = "success:Booking submitted successfully! Waiting for owner's approval.";
}

// Handle Cancel Booking (only if pending)
if (isset($_GET['action']) && $_GET['action'] === 'cancel' && isset($_GET['booking_id'])) {
    $booking_id = (int)$_GET['booking_id'];
    try {
        // Fetch booking to verify ownership and status
        $stmtCheck = $pdo->prepare("SELECT b.*, m.name as machine_name, m.owner_id FROM bookings b JOIN machines m ON b.machine_id = m.id WHERE b.id = ? AND b.farmer_id = ?");
        $stmtCheck->execute([$booking_id, $user_id]);
        $booking = $stmtCheck->fetch();

        if ($booking && $booking['status'] === 'pending') {
            // Delete booking (on cascade will handle payments, or delete manually if needed)
            // Or change status to rejected
            $stmtCancel = $pdo->prepare("UPDATE bookings SET status = 'rejected' WHERE id = ?");
            $stmtCancel->execute([$booking_id]);
            
            // Log notifications
            create_notification($pdo, $user_id, "You cancelled booking request ID: " . $booking_id . " for " . $booking['machine_name']);
            create_notification($pdo, $booking['owner_id'], "Farmer cancelled booking request ID: " . $booking_id . " for " . $booking['machine_name']);

            $toast_msg = "success:Booking request cancelled successfully.";
        } else {
            $toast_msg = "error:Cannot cancel. Booking is not pending.";
        }
    } catch (PDOException $e) {
        $toast_msg = "error:Database error: " . $e->getMessage();
    }
}

// Fetch Farmer Bookings
$bookings = [];
try {
    $stmt = $pdo->prepare("SELECT b.*, m.name as machine_name, m.image_path, p.payment_method, p.status as payment_status, p.transaction_id FROM bookings b JOIN machines m ON b.machine_id = m.id LEFT JOIN payments p ON b.id = p.booking_id WHERE b.farmer_id = ? ORDER BY b.created_at DESC");
    $stmt->execute([$user_id]);
    $bookings = $stmt->fetchAll();
} catch (PDOException $e) {
    // database error
}
?>

<?php if (!empty($toast_msg)): 
    list($type, $text) = explode(':', $toast_msg, 2);
?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showToast("<?php echo addslashes($text); ?>", "<?php echo addslashes($type); ?>");
    });
</script>
<?php endif; ?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <div class="section-title" style="text-align: left; margin-bottom: 30px;">
        <h2>My Rental History</h2>
        <p>Monitor your equipment bookings, transaction statuses, and print invoices.</p>
    </div>

    <?php if (empty($bookings)): ?>
        <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 60px; text-align: center; box-shadow: var(--shadow);">
            <i class="fas fa-history" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px;"></i>
            <h3 style="font-weight: 700; margin-bottom: 5px;">No Rentals Found</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px;">You haven't requested any machine rentals yet.</p>
            <a href="machines.php" class="btn btn-primary">Rent Equipment Now</a>
        </div>
    <?php else: ?>
        <div class="table-wrapper">
            <table>
                <thead>
                    <tr>
                        <th>Booking ID</th>
                        <th>Machine Details</th>
                        <th>Duration Period</th>
                        <th>Total Amount</th>
                        <th>Booking Status</th>
                        <th>Payment Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($bookings as $b): ?>
                        <tr>
                            <td>#<?php echo $b['id']; ?></td>
                            <td>
                                <div style="display: flex; gap: 12px; align-items: center;">
                                    <img src="<?php echo htmlspecialchars($b['image_path']); ?>" alt="<?php echo htmlspecialchars($b['machine_name']); ?>" style="width: 60px; height: 45px; object-fit: cover; border-radius: var(--radius);" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=300'">
                                    <span style="font-weight: 700;"><?php echo htmlspecialchars($b['machine_name']); ?></span>
                                </div>
                            </td>
                            <td>
                                <div style="font-size: 0.85rem;">
                                    <div><strong>Start:</strong> <?php echo date('d M Y', strtotime($b['start_date'])); ?></div>
                                    <div><strong>End:</strong> <?php echo date('d M Y', strtotime($b['end_date'])); ?></div>
                                </div>
                            </td>
                            <td style="font-weight: 700; color: var(--primary);">₹<?php echo number_format($b['total_price'], 2); ?></td>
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
                            <td>
                                <div style="font-size: 0.8rem;">
                                    <div><strong>Method:</strong> <?php echo strtoupper($b['payment_method']); ?></div>
                                    <div>
                                        <strong>Status:</strong> 
                                        <?php if ($b['payment_status'] === 'success'): ?>
                                            <span style="color: var(--success); font-weight: bold;">Paid</span>
                                        <?php else: ?>
                                            <span style="color: var(--warning); font-weight: bold;">Pending</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($b['transaction_id']): ?>
                                        <div style="font-size: 0.75rem; color: var(--text-muted);">ID: <?php echo $b['transaction_id']; ?></div>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td>
                                <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                    <!-- Print invoice if approved or paid -->
                                    <a href="invoice.php?booking_id=<?php echo $b['id']; ?>" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 0.75rem;" title="Download Invoice" target="_blank">
                                        <i class="fas fa-file-invoice"></i> Invoice
                                    </a>
                                    
                                    <!-- Cancel only if pending -->
                                    <?php if ($b['status'] === 'pending'): ?>
                                        <a href="orders.php?action=cancel&booking_id=<?php echo $b['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Are you sure you want to cancel this booking request?');" title="Cancel Booking">
                                            <i class="fas fa-times"></i> Cancel
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
