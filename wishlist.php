<?php
// wishlist.php
$page_title = "My Wishlist";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_login();

$user_id = $_SESSION['user_id'];
$toast_msg = '';

// Handle Wishlist item deletion
if (isset($_GET['action']) && $_GET['action'] === 'remove' && isset($_GET['wishlist_id'])) {
    $wishlist_id = (int)$_GET['wishlist_id'];
    try {
        $stmtDelete = $pdo->prepare("DELETE FROM wishlist WHERE id = ? AND user_id = ?");
        $stmtDelete->execute([$wishlist_id, $user_id]);
        $toast_msg = "success:Removed from wishlist successfully.";
        
        // Add notification
        create_notification($pdo, $user_id, "An item was removed from your wishlist.");
    } catch (PDOException $e) {
        $toast_msg = "error:Failed to remove item from wishlist.";
    }
}

// Fetch all wishlist items
$wishlist_items = [];
try {
    $stmt = $pdo->prepare("SELECT w.id as wishlist_id, m.*, u.fullname as owner_name FROM wishlist w JOIN machines m ON w.machine_id = m.id JOIN users u ON m.owner_id = u.id WHERE w.user_id = ?");
    $stmt->execute([$user_id]);
    $wishlist_items = $stmt->fetchAll();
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
        <h2>My Wishlist</h2>
        <p>Your saved agricultural implements for future reference.</p>
    </div>

    <?php if (empty($wishlist_items)): ?>
        <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 60px; text-align: center; box-shadow: var(--shadow);">
            <i class="far fa-heart" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px;"></i>
            <h3 style="font-weight: 700; margin-bottom: 5px;">Your Wishlist is Empty</h3>
            <p style="color: var(--text-muted); margin-bottom: 20px;">You haven't saved any machinery yet.</p>
            <a href="machines.php" class="btn btn-primary">Browse Machinery</a>
        </div>
    <?php else: ?>
        <div class="machines-grid">
            <?php foreach ($wishlist_items as $item): ?>
                <div class="machine-card">
                    <div class="machine-image-wrapper">
                        <img src="<?php echo htmlspecialchars($item['image_path']); ?>" alt="<?php echo htmlspecialchars($item['name']); ?>" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=600&auto=format&fit=crop'">
                        <span class="machine-badge"><?php echo htmlspecialchars(ucwords($item['category'])); ?></span>
                        
                        <a href="wishlist.php?action=remove&wishlist_id=<?php echo $item['wishlist_id']; ?>" class="wishlist-btn" title="Remove from Wishlist" style="color: var(--danger);">
                            <i class="fas fa-trash-alt"></i>
                        </a>
                    </div>
                    <div class="machine-info">
                        <span class="machine-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($item['location']); ?></span>
                        <h3 class="machine-title"><a href="machine-details.php?id=<?php echo $item['id']; ?>"><?php echo htmlspecialchars($item['name']); ?></a></h3>
                        <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 15px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 2.7em;">
                            <?php echo htmlspecialchars($item['description']); ?>
                        </p>
                        <span class="machine-price">₹<?php echo number_format($item['price_per_day'], 2); ?> <span>/ Day</span></span>
                        
                        <div class="machine-meta">
                            <span><i class="fas fa-user-tie"></i> Owner: <?php echo htmlspecialchars($item['owner_name']); ?></span>
                            <a href="machine-details.php?id=<?php echo $item['id']; ?>" class="btn btn-primary btn-sm">Rent Now</a>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<?php require_once 'includes/footer.php'; ?>
