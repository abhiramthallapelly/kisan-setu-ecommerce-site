<?php
// cart.php
$page_title = "My Cart";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_login();

$user_id = $_SESSION['user_id'];
$toast_msg = '';

// Handle cart updates (quantities / durations)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_cart'])) {
    $durations = $_POST['duration'] ?? [];
    try {
        $stmtUpdate = $pdo->prepare("UPDATE cart SET duration_days = ? WHERE id = ? AND user_id = ?");
        foreach ($durations as $cart_id => $days) {
            $days = (int)$days;
            if ($days < 1) $days = 1;
            $stmtUpdate->execute([$days, $cart_id, $user_id]);
        }
        $toast_msg = "success:Cart updated successfully.";
    } catch (PDOException $e) {
        $toast_msg = "error:Failed to update cart.";
    }
}

// Handle cart removal
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['cart_id'])) {
    $cart_id = (int)$_GET['cart_id'];
    try {
        $stmtDelete = $pdo->prepare("DELETE FROM cart WHERE id = ? AND user_id = ?");
        $stmtDelete->execute([$cart_id, $user_id]);
        $toast_msg = "success:Item removed from cart.";
    } catch (PDOException $e) {
        $toast_msg = "error:Failed to remove item.";
    }
}

// Fetch all cart items
$cart_items = [];
$total_cost = 0;
try {
    $stmt = $pdo->prepare("SELECT c.id as cart_id, c.duration_days, m.*, u.fullname as owner_name FROM cart c JOIN machines m ON c.machine_id = m.id JOIN users u ON m.owner_id = u.id WHERE c.user_id = ?");
    $stmt->execute([$user_id]);
    $cart_items = $stmt->fetchAll();

    foreach ($cart_items as $item) {
        $total_cost += $item['price_per_day'] * $item['duration_days'];
    }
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
        <h2>Shopping Cart</h2>
        <p>Review the machines you wish to rent and specify rental durations.</p>
    </div>

    <?php if (empty($cart_items)): ?>
        <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 60px; text-align: center; box-shadow: var(--shadow);">
            <i class="fas fa-shopping-cart" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px;"></i>
            <h3 style="font-weight: 700; margin-bottom: 5px;">Your Cart is Empty</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px;">You haven't added any machinery to your cart yet.</p>
            <a href="machines.php" class="btn btn-primary">Browse Machinery</a>
        </div>
    <?php else: ?>
        <div class="cart-layout">
            <!-- Left Side: Table of items -->
            <form action="cart.php" method="POST" id="cart-form">
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Machine Details</th>
                                <th>Price / Day</th>
                                <th>Duration (Days)</th>
                                <th>Total</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($cart_items as $item): 
                                $subtotal = $item['price_per_day'] * $item['duration_days'];
                            ?>
                                <tr>
                                    <td>
                                        <div style="display: flex; gap: 15px; align-items: center;">
                                            <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" style="width: 70px; height: 50px; object-fit: cover; border-radius: var(--radius);" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=300'">
                                            <div>
                                                <h4 style="font-weight: 700; font-size: 1rem;"><a href="machine-details.php?id=<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></h4>
                                                <span style="font-size: 0.8rem; color: var(--text-muted);"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?></span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>₹<?php echo number_format($item['price_per_day'], 2); ?></td>
                                    <td>
                                        <input type="number" name="duration[<?php echo $item['cart_id']; ?>]" value="<?php echo $item['duration_days']; ?>" class="form-control" style="width: 80px;" min="1" required>
                                    </td>
                                    <td style="font-weight: 700; color: var(--primary);">₹<?php echo number_format($subtotal, 2); ?></td>
                                    <td>
                                        <a href="cart.php?action=remove&cart_id=<?php echo $item['cart_id']; ?>" style="color: var(--danger);" title="Remove"><i class="fas fa-trash-alt"></i></a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div style="display: flex; justify-content: space-between;">
                    <button type="submit" name="update_cart" class="btn btn-secondary"><i class="fas fa-sync-alt"></i> Update Durations</button>
                    <a href="machines.php" class="btn btn-secondary btn-sm"><i class="fas fa-arrow-left"></i> Add More Equipment</a>
                </div>
            </form>

            <!-- Right Side: Total Summary -->
            <div class="cart-summary">
                <h3 style="font-weight: 700; margin-bottom: 20px; border-bottom: 2px solid var(--primary-light); padding-bottom: 8px;">Order Summary</h3>
                
                <div class="summary-row">
                    <span>Subtotal:</span>
                    <span>₹<?php echo number_format($total_cost, 2); ?></span>
                </div>
                <div class="summary-row">
                    <span>Tax (GST 18%):</span>
                    <span>₹<?php echo number_format($total_cost * 0.18, 2); ?></span>
                </div>
                <div class="summary-row total">
                    <span>Total Amount:</span>
                    <span>₹<?php echo number_format($total_cost * 1.18, 2); ?></span>
                </div>

                <p style="font-size: 0.8rem; color: var(--text-muted); margin-bottom: 25px; line-height: 1.4;">
                    * The calculated total includes 18% standard GST for rental equipment. Final payments will occur on the checkout dashboard.
                </p>

                <a href="checkout.php" class="btn btn-primary" style="width: 100%;"><i class="fas fa-check-circle"></i> Proceed to Checkout</a>
            </div>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
