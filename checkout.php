<?php
// checkout.php
$page_title = "Checkout";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_role('farmer');

$user_id = $_SESSION['user_id'];
$error = '';

// Fetch cart items to check if empty
$cart_items = [];
$subtotal_cost = 0;
try {
    $stmt = $pdo->prepare("SELECT c.duration_days, m.* FROM cart c JOIN machines m ON c.machine_id = m.id WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();

    if (empty($cart_items)) {
        header("Location: cart.php");
        exit;
    }

    foreach ($cart_items as $item) {
        $subtotal_cost += $item['price_per_day'] * $item['duration_days'];
    }
} catch (PDOException $e) {
    $error = "Error: " . $e->getMessage();
}

$total_amount = $subtotal_cost * 1.18; // Includes 18% GST

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $start_date = $_POST['start_date'] ?? '';

    if (empty($fullname) || empty($phone) || empty($address) || empty($start_date)) {
        $error = "Please fill in all the required billing and lease fields.";
    } else {
        // Save checkout data in session
        $_SESSION['checkout_data'] = [
            'fullname' => $fullname,
            'phone' => $phone,
            'address' => $address,
            'start_date' => $start_date,
            'subtotal' => $subtotal_cost,
            'total' => $total_amount,
            'items' => $cart_items
        ];
        
        header("Location: payment.php");
        exit;
    }
}
?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <div class="section-title" style="text-align: left; margin-bottom: 30px;">
        <h2>Order Checkout</h2>
        <p>Review your booking details, delivery address, and proceed to payment.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="cart-layout">
        <!-- Left Side: Billing Address & Start Date -->
        <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
            <h3 style="font-weight: 700; color: var(--primary-dark); border-bottom: 2px solid var(--primary-light); padding-bottom: 8px; margin-bottom: 20px;"><i class="fas fa-shipping-fast"></i> Lease Details</h3>
            
            <form action="checkout.php" method="POST">
                <div class="form-group">
                    <label for="fullname">Farmer Name</label>
                    <input type="text" id="fullname" name="fullname" class="form-control" value="<?php echo htmlspecialchars($current_user['fullname']); ?>" required>
                </div>

                <div class="form-group">
                    <label for="phone">Contact Phone Number</label>
                    <input type="tel" id="phone" name="phone" class="form-control" value="<?php echo htmlspecialchars($current_user['phone']); ?>" pattern="[0-9]{10}" required>
                </div>

                <div class="form-group">
                    <label for="address">Delivery Address (Where machinery should be brought)</label>
                    <textarea id="address" name="address" class="form-control" rows="3" required><?php echo htmlspecialchars($current_user['address']); ?></textarea>
                </div>

                <div class="form-group" style="margin-top: 25px;">
                    <label for="start-date" style="color: var(--primary-dark); font-weight: bold;">Lease Start Date (Global)</label>
                    <input type="date" id="start-date" name="start_date" class="form-control" required>
                    <p style="font-size: 0.8rem; color: var(--text-muted); margin-top: 5px;">
                        * Select the day you wish to receive the equipment. The end date for each item will be calculated automatically based on its selected duration.
                    </p>
                </div>

                <div style="display: flex; gap: 15px; margin-top: 30px;">
                    <a href="cart.php" class="btn btn-secondary"><i class="fas fa-arrow-left"></i> Return to Cart</a>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-credit-card"></i> Proceed to Payment</button>
                </div>
            </form>
        </div>

        <!-- Right Side: Items Summary -->
        <div class="cart-summary">
            <h3 style="font-weight: 700; margin-bottom: 20px; border-bottom: 2px solid var(--primary-light); padding-bottom: 8px;">Order Summary</h3>
            
            <!-- Items scroll list -->
            <div style="display: flex; flex-direction: column; gap: 15px; margin-bottom: 20px; max-height: 250px; overflow-y: auto; padding-right: 5px;">
                <?php foreach ($cart_items as $item): ?>
                    <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid var(--border); padding-bottom: 10px;">
                        <div>
                            <h4 style="font-weight: 700; font-size: 0.95rem;"><?php echo htmlspecialchars($item['name']); ?></h4>
                            <span style="font-size: 0.8rem; color: var(--text-muted);"><?php echo $item['duration_days']; ?> Day(s) @ ₹<?php echo number_format($item['price_per_day'], 2); ?></span>
                        </div>
                        <span style="font-weight: 600; font-size: 0.95rem;">₹<?php echo number_format($item['price_per_day'] * $item['duration_days'], 2); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="summary-row">
                <span>Lease Subtotal:</span>
                <span>₹<?php echo number_format($subtotal_cost, 2); ?></span>
            </div>
            <div class="summary-row">
                <span>Tax (GST 18%):</span>
                <span>₹<?php echo number_format($subtotal_cost * 0.18, 2); ?></span>
            </div>
            <div class="summary-row total">
                <span>Grand Total:</span>
                <span>₹<?php echo number_format($total_amount, 2); ?></span>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
