<?php
// payment.php
$page_title = "Payment Gateway";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_role('farmer');

$user_id = $_SESSION['user_id'];
$error = '';

if (!isset($_SESSION['checkout_data'])) {
    header("Location: cart.php");
    exit;
}

$checkout = $_SESSION['checkout_data'];
$total_amount = $checkout['total'];
$items = $checkout['items'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['pay_method'])) {
    $pay_method = $_POST['pay_method']; // 'cod', 'upi', 'card'
    $transaction_id = null;
    $payment_status = 'pending';

    // Basic simulations/validations
    if ($pay_method === 'upi') {
        $upi_id = trim($_POST['upi_id'] ?? '');
        if (empty($upi_id) || !strpos($upi_id, '@')) {
            $error = "Please enter a valid UPI ID (e.g. name@upi).";
        } else {
            $transaction_id = 'TXN_UPI_' . rand(100000, 999999);
            $payment_status = 'success';
        }
    } elseif ($pay_method === 'card') {
        $card_num = trim($_POST['card_number'] ?? '');
        $card_name = trim($_POST['card_name'] ?? '');
        $card_expiry = trim($_POST['card_expiry'] ?? '');
        $card_cvv = trim($_POST['card_cvv'] ?? '');

        if (strlen($card_num) < 16 || empty($card_name) || empty($card_expiry) || strlen($card_cvv) < 3) {
            $error = "Please enter valid Card Details.";
        } else {
            $transaction_id = 'TXN_CRD_' . rand(100000, 999999);
            $payment_status = 'success';
        }
    } else {
        // COD
        $transaction_id = 'TXN_COD_' . rand(100000, 999999);
        $payment_status = 'pending';
    }

    if (empty($error)) {
        try {
            $pdo->beginTransaction();

            $start_date_str = $checkout['start_date'];
            $insertBooking = $pdo->prepare("INSERT INTO bookings (farmer_id, machine_id, start_date, end_date, total_price, status) VALUES (?, ?, ?, ?, ?, 'pending')");
            $insertPayment = $pdo->prepare("INSERT INTO payments (booking_id, user_id, amount, payment_method, status, transaction_id) VALUES (?, ?, ?, ?, ?, ?)");
            $notifyOwner = $pdo->prepare("INSERT INTO notifications (user_id, message) VALUES (?, ?)");

            foreach ($items as $item) {
                // Calculate end date based on duration
                $start = new DateTime($start_date_str);
                $duration = (int)$item['duration_days'];
                // end date is start date + duration - 1 day
                $end = clone $start;
                if ($duration > 1) {
                    $end->modify('+' . ($duration - 1) . ' days');
                }
                
                $item_total = $item['price_per_day'] * $duration * 1.18; // plus GST proportion

                // 1. Create booking
                $insertBooking->execute([
                    $user_id,
                    $item['id'],
                    $start->format('Y-m-d'),
                    $end->format('Y-m-d'),
                    $item_total
                ]);
                $booking_id = $pdo->lastInsertId();

                // 2. Create Payment
                $insertPayment->execute([
                    $booking_id,
                    $user_id,
                    $item_total,
                    $pay_method,
                    $payment_status,
                    $transaction_id
                ]);

                // 3. Notify Owner
                $owner_msg = "New booking request received for your machine '" . $item['name'] . "' from farmer '" . $_SESSION['user_name'] . "' for duration: " . $duration . " day(s).";
                $notifyOwner->execute([$item['owner_id'], $owner_msg]);
            }

            // 4. Notify Farmer
            create_notification($pdo, $user_id, "Your booking requests for " . count($items) . " machine(s) were submitted successfully. Transaction ID: " . $transaction_id);

            // 5. Empty Cart
            $stmtClearCart = $pdo->prepare("DELETE FROM cart WHERE user_id = ?");
            $stmtClearCart->execute([$user_id]);

            $pdo->commit();

            // Clear Checkout Session
            unset($_SESSION['checkout_data']);

            header("Location: orders.php?msg=booking_success");
            exit;

        } catch (PDOException $e) {
            $pdo->rollBack();
            $error = "Transaction failed: " . $e->getMessage();
        }
    }
}
?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <div class="section-title" style="text-align: left; margin-bottom: 30px;">
        <h2>Payment Processing</h2>
        <p>Complete your booking by selecting a payment method.</p>
    </div>

    <?php if (!empty($error)): ?>
        <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>

    <div class="cart-layout">
        <!-- Left Side: Payment Form options -->
        <div>
            <!-- UPI Tab -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); margin-bottom: 20px;">
                <h3 style="font-weight: 700; margin-bottom: 15px; color: var(--primary);"><i class="fas fa-mobile-alt"></i> UPI Payment (Simulated)</h3>
                <form action="payment.php" method="POST">
                    <input type="hidden" name="pay_method" value="upi">
                    <div class="form-group">
                        <label for="upi_id">UPI ID (VPA)</label>
                        <input type="text" id="upi_id" name="upi_id" class="form-control" placeholder="e.g. farmer@upi" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Pay ₹<?php echo number_format($total_amount, 2); ?> via UPI</button>
                </form>
            </div>

            <!-- Card Tab -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); margin-bottom: 20px;">
                <h3 style="font-weight: 700; margin-bottom: 15px; color: var(--info);"><i class="far fa-credit-card"></i> Credit / Debit Card (Simulated)</h3>
                <form action="payment.php" method="POST">
                    <input type="hidden" name="pay_method" value="card">
                    <div class="form-group">
                        <label for="card_number">Card Number</label>
                        <input type="text" id="card_number" name="card_number" class="form-control" placeholder="16 Digit Number" pattern="[0-9]{16}" required>
                    </div>
                    <div class="form-row">
                        <div class="form-group">
                            <label for="card_expiry">Expiry Date</label>
                            <input type="text" id="card_expiry" name="card_expiry" class="form-control" placeholder="MM/YY" required>
                        </div>
                        <div class="form-group">
                            <label for="card_cvv">CVV</label>
                            <input type="password" id="card_cvv" name="card_cvv" class="form-control" placeholder="3 Digits" pattern="[0-9]{3}" required>
                        </div>
                    </div>
                    <div class="form-group">
                        <label for="card_name">Cardholder Name</label>
                        <input type="text" id="card_name" name="card_name" class="form-control" placeholder="Name on Card" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Pay ₹<?php echo number_format($total_amount, 2); ?> via Card</button>
                </form>
            </div>

            <!-- COD Tab -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                <h3 style="font-weight: 700; margin-bottom: 15px; color: var(--warning);"><i class="fas fa-hand-holding-dollar"></i> Cash on Delivery (COD)</h3>
                <p style="color: var(--text-muted); font-size: 0.9rem; margin-bottom: 15px;">
                    Pay directly to the machine owner/driver upon delivery. The booking will remain "Pending" until approved by the owner.
                </p>
                <form action="payment.php" method="POST">
                    <input type="hidden" name="pay_method" value="cod">
                    <button type="submit" class="btn btn-primary" style="background-color: var(--warning); border: none;">Confirm Booking with COD</button>
                </form>
            </div>
        </div>

        <!-- Right Side Summary -->
        <div class="cart-summary">
            <h3 style="font-weight: 700; margin-bottom: 20px; border-bottom: 2px solid var(--primary-light); padding-bottom: 8px;">Billing Summary</h3>
            <div class="summary-row">
                <span>Lease Subtotal:</span>
                <span>₹<?php echo number_format($checkout['subtotal'], 2); ?></span>
            </div>
            <div class="summary-row">
                <span>GST (18%):</span>
                <span>₹<?php echo number_format($checkout['subtotal'] * 0.18, 2); ?></span>
            </div>
            <div class="summary-row total">
                <span>Total Amount:</span>
                <span>₹<?php echo number_format($total_amount, 2); ?></span>
            </div>
            
            <div style="margin-top: 20px; padding: 15px; background-color: var(--background); border-radius: var(--radius); border: 1px solid var(--border); font-size: 0.85rem;">
                <p><strong>Delivery Location:</strong></p>
                <p style="color: var(--text-muted); margin-top: 5px;"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($checkout['address']); ?></p>
                <p style="margin-top: 10px;"><strong>Start Date:</strong></p>
                <p style="color: var(--text-muted); margin-top: 5px;"><i class="far fa-calendar"></i> <?php echo date('d M Y', strtotime($checkout['start_date'])); ?></p>
            </div>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
