<?php
// machine-details.php
$page_title = "Machine Details";
require_once 'includes/header.php';
require_once 'includes/auth.php';

$machine_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$msg_type = '';
$msg_text = '';

// Handle redirect alerts
if (isset($_GET['toast_msg'])) {
    list($msg_type, $msg_text) = explode(':', $_GET['toast_msg'], 2);
}

// Fetch Machine Details
$stmt = $pdo->prepare("SELECT m.*, u.fullname as owner_name, u.phone as owner_phone, u.email as owner_email FROM machines m JOIN users u ON m.owner_id = u.id WHERE m.id = ?");
$stmt->execute([$machine_id]);
$machine = $stmt->fetch();

if (!$machine) {
    echo "<div class='container' style='padding: 100px 20px; text-align: center;'>";
    echo "<h2>Listing Not Found</h2>";
    echo "<p>The machinery listing you are looking for does not exist or has been removed.</p>";
    echo "<a href='machines.php' class='btn btn-primary' style='margin-top: 20px;'>Browse Catalog</a>";
    echo "</div>";
    require_once 'includes/footer.php';
    exit;
}

// Handle Form submissions (Add to Cart / Add to Wishlist / Submit Review)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = 'machine-details.php?id=' . $machine_id;
        header("Location: login.php?msg=login_required");
        exit;
    }

    $user_id = $_SESSION['user_id'];
    $action = $_POST['action'];

    if ($action === 'add_to_cart' || $action === 'book_now') {
        $start_date = $_POST['start_date'] ?? '';
        $end_date = $_POST['end_date'] ?? '';
        
        if (empty($start_date) || empty($end_date)) {
            $msg_type = 'error';
            $msg_text = 'Please select start and end dates.';
        } else {
            // Calculate days
            $start = new DateTIme($start_date);
            $end = new DateTime($end_date);
            $days = $start->diff($end)->days + 1;

            if ($days <= 0) {
                $msg_type = 'error';
                $msg_text = 'Invalid date range.';
            } else {
                try {
                    // Check if already in cart
                    $stmtCheck = $pdo->prepare("SELECT id FROM cart WHERE user_id = ? AND machine_id = ?");
                    $stmtCheck->execute([$user_id, $machine_id]);
                    
                    if ($stmtCheck->fetch()) {
                        // Update duration
                        $stmtUpdate = $pdo->prepare("UPDATE cart SET duration_days = ? WHERE user_id = ? AND machine_id = ?");
                        $stmtUpdate->execute([$days, $user_id, $machine_id]);
                    } else {
                        // Insert new
                        $stmtInsert = $pdo->prepare("INSERT INTO cart (user_id, machine_id, duration_days) VALUES (?, ?, ?)");
                        $stmtInsert->execute([$user_id, $machine_id, $days]);
                    }

                    if ($action === 'book_now') {
                        // Redirect directly to checkout
                        header("Location: checkout.php");
                        exit;
                    } else {
                        header("Location: machine-details.php?id=$machine_id&toast_msg=success:Added to Cart successfully!");
                        exit;
                    }
                } catch (PDOException $e) {
                    $msg_type = 'error';
                    $msg_text = 'Database error: ' . $e->getMessage();
                }
            }
        }
    }

    if ($action === 'add_to_wishlist') {
        try {
            $stmtCheck = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND machine_id = ?");
            $stmtCheck->execute([$user_id, $machine_id]);
            
            if ($stmtCheck->fetch()) {
                $msg_type = 'warning';
                $msg_text = 'This machine is already in your wishlist!';
            } else {
                $stmtInsert = $pdo->prepare("INSERT INTO wishlist (user_id, machine_id) VALUES (?, ?)");
                $stmtInsert->execute([$user_id, $machine_id]);
                create_notification($pdo, $user_id, "You added '" . $machine['name'] . "' to your wishlist.");
                header("Location: machine-details.php?id=$machine_id&toast_msg=success:Added to wishlist!");
                exit;
            }
        } catch (PDOException $e) {
            $msg_type = 'error';
            $msg_text = 'Failed to save to wishlist.';
        }
    }

    if ($action === 'submit_review') {
        $rating = (int)($_POST['rating'] ?? 5);
        $comment = trim($_POST['comment'] ?? '');

        if ($rating < 1 || $rating > 5) {
            $msg_type = 'error';
            $msg_text = 'Please select a valid rating (1-5 stars).';
        } else {
            try {
                $stmtInsert = $pdo->prepare("INSERT INTO feedback (machine_id, farmer_id, rating, comment) VALUES (?, ?, ?, ?)");
                $stmtInsert->execute([$machine_id, $user_id, $rating, $comment]);
                
                header("Location: machine-details.php?id=$machine_id&toast_msg=success:Thank you for your feedback!");
                exit;
            } catch (PDOException $e) {
                $msg_type = 'error';
                $msg_text = 'Failed to submit review.';
            }
        }
    }
}

// Fetch Reviews/Feedback
$reviews = [];
$avg_rating = 0;
try {
    $stmtReviews = $pdo->prepare("SELECT f.*, u.fullname as farmer_name FROM feedback f JOIN users u ON f.farmer_id = u.id WHERE f.machine_id = ? ORDER BY f.created_at DESC");
    $stmtReviews->execute([$machine_id]);
    $reviews = $stmtReviews->fetchAll();

    if (count($reviews) > 0) {
        $total_stars = array_sum(array_column($reviews, 'rating'));
        $avg_rating = round($total_stars / count($reviews), 1);
    }
} catch (PDOException $e) {
    // reviews error
}
?>

<?php if (!empty($msg_text)): ?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showToast("<?php echo addslashes($msg_text); ?>", "<?php echo addslashes($msg_type); ?>");
    });
</script>
<?php endif; ?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <!-- Navigation back -->
    <a href="machines.php" style="color: var(--primary); font-weight: 600; display: inline-flex; align-items: center; gap: 8px; margin-bottom: 20px;">
        <i class="fas fa-arrow-left"></i> Back to Catalog
    </a>

    <div class="detail-grid">
        <!-- Left Column: Gallery, Specs & Description -->
        <div>
            <!-- Gallery Component -->
            <div class="image-gallery">
                <div class="main-image">
                    <img src="<?php echo htmlspecialchars($machine['image_path']); ?>" alt="<?php echo htmlspecialchars($machine['name']); ?>" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=600&auto=format&fit=crop'">
                </div>
                <!-- Mock thumbnails for gallery -->
                <div style="display: flex; gap: 10px;">
                    <div style="border: 2px solid var(--primary); border-radius: var(--radius); overflow: hidden; width: 80px; height: 60px; cursor: pointer;">
                        <img src="<?php echo htmlspecialchars($machine['image_path']); ?>" style="width:100%; height:100%; object-fit: cover;" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=600&auto=format&fit=crop'">
                    </div>
                    <div style="border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; width: 80px; height: 60px; cursor: pointer; opacity: 0.7;">
                        <img src="https://images.unsplash.com/photo-1500937386664-56d1dfef3854?q=80&w=300" style="width:100%; height:100%; object-fit: cover;">
                    </div>
                    <div style="border: 1px solid var(--border); border-radius: var(--radius); overflow: hidden; width: 80px; height: 60px; cursor: pointer; opacity: 0.7;">
                        <img src="https://images.unsplash.com/photo-1592982537447-6f2a6a0c7c18?q=80&w=300" style="width:100%; height:100%; object-fit: cover;">
                    </div>
                </div>
            </div>

            <!-- Description -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); margin-top: 30px;">
                <h3 style="font-weight: 700; border-bottom: 2px solid var(--primary-light); padding-bottom: 8px; margin-bottom: 15px;">Machine Description</h3>
                <p style="white-space: pre-line; color: var(--text); line-height: 1.8;">
                    <?php echo htmlspecialchars($machine['description']); ?>
                </p>
            </div>

            <!-- Reviews Section -->
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow); margin-top: 30px;">
                <h3 style="font-weight: 700; border-bottom: 2px solid var(--primary-light); padding-bottom: 8px; margin-bottom: 20px;">Ratings & Reviews</h3>
                
                <!-- Average Rating summary -->
                <div style="display: flex; gap: 30px; align-items: center; margin-bottom: 30px; padding: 20px; background-color: var(--background); border-radius: var(--radius);">
                    <div style="text-align: center;">
                        <h2 style="font-size: 3rem; font-weight: 800; color: var(--primary);"><?php echo $avg_rating; ?></h2>
                        <span style="font-size: 0.85rem; color: var(--text-muted);">Out of 5.0</span>
                    </div>
                    <div>
                        <div class="stars" style="font-size: 1.25rem; margin-bottom: 5px;">
                            <?php 
                            for ($i = 1; $i <= 5; $i++) {
                                if ($i <= round($avg_rating)) {
                                    echo '<i class="fas fa-star"></i>';
                                } else {
                                    echo '<i class="far fa-star"></i>';
                                }
                            }
                            ?>
                        </div>
                        <p style="font-size: 0.9rem; color: var(--text-muted);">Based on <?php echo count($reviews); ?> rating(s)</p>
                    </div>
                </div>

                <!-- Review list -->
                <?php if (empty($reviews)): ?>
                    <p style="color: var(--text-muted); text-align: center; padding: 20px 0;">No reviews yet. Be the first to share your experience!</p>
                <?php else: ?>
                    <div style="display: flex; flex-direction: column; gap: 20px; margin-bottom: 30px;">
                        <?php foreach ($reviews as $rev): ?>
                            <div style="border-bottom: 1px solid var(--border); padding-bottom: 15px;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 5px;">
                                    <h4 style="font-weight: 700;"><?php echo htmlspecialchars($rev['farmer_name']); ?></h4>
                                    <span style="font-size: 0.75rem; color: var(--text-muted);"><?php echo date('d M Y', strtotime($rev['created_at'])); ?></span>
                                </div>
                                <div class="stars" style="font-size: 0.85rem; margin-bottom: 8px;">
                                    <?php 
                                    for ($i = 1; $i <= 5; $i++) {
                                        echo $i <= $rev['rating'] ? '<i class="fas fa-star"></i>' : '<i class="far fa-star"></i>';
                                    }
                                    ?>
                                </div>
                                <p style="color: var(--text-muted); font-size: 0.9rem;"><?php echo htmlspecialchars($rev['comment']); ?></p>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <!-- Write Review Form (Farmers only) -->
                <?php if ($current_user && $current_user['role'] === 'farmer'): ?>
                    <div style="border-top: 1px dashed var(--border); padding-top: 25px;">
                        <h4 style="font-weight: 700; margin-bottom: 15px; color: var(--primary-dark);">Write a Review</h4>
                        <form action="machine-details.php?id=<?php echo $machine_id; ?>" method="POST">
                            <input type="hidden" name="action" value="submit_review">
                            <div class="form-group">
                                <label for="rating">Rating Stars</label>
                                <select id="rating" name="rating" class="form-control" style="width: 150px;" required>
                                    <option value="5">⭐⭐⭐⭐⭐ (5/5)</option>
                                    <option value="4">⭐⭐⭐⭐ (4/5)</option>
                                    <option value="3">⭐⭐⭐ (3/5)</option>
                                    <option value="2">⭐⭐ (2/5)</option>
                                    <option value="1">⭐ (1/5)</option>
                                </select>
                            </div>
                            <div class="form-group">
                                <label for="comment">Your Review / Comment</label>
                                <textarea id="comment" name="comment" class="form-control" rows="3" placeholder="Share your experience renting this machine..." required></textarea>
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Submit Review</button>
                        </form>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right Column: Specs Card & Booking Form -->
        <div style="display: flex; flex-direction: column; gap: 30px; position: sticky; top: 90px;">
            <!-- Specs Summary Card -->
            <div class="specs-card">
                <div>
                    <h2 style="font-weight: 800; font-size: 1.7rem; color: var(--text);"><?php echo htmlspecialchars($machine['name']); ?></h2>
                    <span class="badge badge-success" style="margin-top: 5px;"><?php echo htmlspecialchars(ucfirst($machine['category'])); ?></span>
                </div>
                
                <div style="font-size: 1.5rem; font-weight: 800; color: var(--primary);">
                    ₹<?php echo number_format($machine['price_per_day'], 2); ?> <span style="font-size: 0.9rem; color: var(--text-muted); font-weight: 400;">/ Day</span>
                </div>

                <div style="display: flex; flex-direction: column; gap: 12px; margin-top: 10px;">
                    <div class="spec-item">
                        <span>Location</span>
                        <span><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($machine['location']); ?></span>
                    </div>
                    <div class="spec-item">
                        <span>Availability</span>
                        <span><?php echo $machine['availability_status'] == 1 ? '<span class="badge badge-success">Available</span>' : '<span class="badge badge-danger">Rented Out</span>'; ?></span>
                    </div>
                    <div class="spec-item">
                        <span>Owner</span>
                        <span><?php echo htmlspecialchars($machine['owner_name']); ?></span>
                    </div>
                    
                    <?php if (is_logged_in()): ?>
                        <div class="spec-item">
                            <span>Phone</span>
                            <span><i class="fas fa-phone"></i> <?php echo htmlspecialchars($machine['owner_phone']); ?></span>
                        </div>
                        <div class="spec-item">
                            <span>Email</span>
                            <span><i class="fas fa-envelope"></i> <?php echo htmlspecialchars($machine['owner_email']); ?></span>
                        </div>
                    <?php else: ?>
                        <p style="font-size: 0.8rem; color: var(--text-muted); text-align: center; margin-top: 10px;">
                            <a href="login.php" style="text-decoration: underline; color: var(--primary); font-weight: bold;">Log in</a> to view owner contact details.
                        </p>
                    <?php endif; ?>
                </div>

                <!-- Wishlist Form (Only if not already in wishlist) -->
                <form action="machine-details.php?id=<?php echo $machine_id; ?>" method="POST" style="margin-top: 10px;">
                    <input type="hidden" name="action" value="add_to_wishlist">
                    <button type="submit" class="btn btn-secondary" style="width: 100%;"><i class="far fa-heart"></i> Save to Wishlist</button>
                </form>
            </div>

            <!-- Booking inputs form (Farmer view only) -->
            <?php if (!$current_user || $current_user['role'] === 'farmer'): ?>
                <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                    <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);"><i class="far fa-calendar-check"></i> Book Equipment</h3>
                    
                    <form action="machine-details.php?id=<?php echo $machine_id; ?>" method="POST">
                        <input type="hidden" name="action" id="booking-action" value="add_to_cart">
                        <!-- Helper to pass unit cost to js -->
                        <input type="hidden" id="price-per-day" value="<?php echo $machine['price_per_day']; ?>">

                        <div class="form-group">
                            <label for="start-date">Start Date</label>
                            <input type="date" id="start-date" name="start_date" class="form-control" required>
                        </div>

                        <div class="form-group">
                            <label for="end-date">End Date</label>
                            <input type="date" id="end-date" name="end_date" class="form-control" required>
                        </div>

                        <!-- Calculations Panel -->
                        <div style="padding: 15px; background-color: var(--background); border-radius: var(--radius); margin-bottom: 20px; display: flex; flex-direction: column; gap: 8px;">
                            <div style="display: flex; justify-content: space-between; font-size: 0.9rem;">
                                <span>Duration:</span>
                                <strong id="total-days-display">0 days</strong>
                            </div>
                            <div style="display: flex; justify-content: space-between; font-size: 1.1rem; color: var(--primary); border-top: 1px solid var(--border); padding-top: 8px;">
                                <span>Estimated Total:</span>
                                <strong id="total-cost-display">₹0.00</strong>
                            </div>
                        </div>

                        <div style="display: flex; flex-direction: column; gap: 10px;">
                            <button type="submit" onclick="document.getElementById('booking-action').value='add_to_cart'" class="btn btn-secondary"><i class="fas fa-shopping-cart"></i> Add to Cart</button>
                            <button type="submit" onclick="document.getElementById('booking-action').value='book_now'" class="btn btn-primary"><i class="fas fa-bolt"></i> Book Now</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
