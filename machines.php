<?php
// machines.php
$page_title = "Browse Machines";
require_once 'includes/header.php';
require_once 'includes/auth.php';

// Handlers for Add to Wishlist
$wishlist_msg = '';
if (isset($_GET['wishlist_action']) && $_GET['wishlist_action'] === 'add' && isset($_GET['machine_id'])) {
    if (!is_logged_in()) {
        $_SESSION['redirect_url'] = 'machines.php?' . $_SERVER['QUERY_STRING'];
        header("Location: login.php?msg=login_required");
        exit;
    }

    $machine_id = (int)$_GET['machine_id'];
    $user_id = $_SESSION['user_id'];

    try {
        // Check if already in wishlist
        $stmtCheck = $pdo->prepare("SELECT id FROM wishlist WHERE user_id = ? AND machine_id = ?");
        $stmtCheck->execute([$user_id, $machine_id]);
        if ($stmtCheck->fetch()) {
            $wishlist_msg = "warning:This machine is already in your wishlist!";
        } else {
            $stmtInsert = $pdo->prepare("INSERT INTO wishlist (user_id, machine_id) VALUES (?, ?)");
            $stmtInsert->execute([$user_id, $machine_id]);
            
            // Add notification
            create_notification($pdo, $user_id, "You added a machine to your wishlist.");
            $wishlist_msg = "success:Added to wishlist successfully!";
        }
    } catch (PDOException $e) {
        $wishlist_msg = "error:Failed to update wishlist.";
    }
}

// Search and filter parameters
$search = trim($_GET['search'] ?? '');
$location = trim($_GET['location'] ?? '');
$category = trim($_GET['category'] ?? '');
$min_price = trim($_GET['min_price'] ?? '');
$max_price = trim($_GET['max_price'] ?? '');
$sort = $_GET['sort'] ?? '';

// Build Query
$query = "SELECT m.*, u.fullname as owner_name FROM machines m JOIN users u ON m.owner_id = u.id WHERE m.availability_status = 1";
$params = [];

if ($search !== '') {
    $query .= " AND (m.name LIKE ? OR m.description LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if ($location !== '') {
    $query .= " AND m.location LIKE ?";
    $params[] = "%$location%";
}

if ($category !== '') {
    $query .= " AND m.category = ?";
    $params[] = $category;
}

if ($min_price !== '') {
    $query .= " AND m.price_per_day >= ?";
    $params[] = (float)$min_price;
}

if ($max_price !== '') {
    $query .= " AND m.price_per_day <= ?";
    $params[] = (float)$max_price;
}

// Sort
if ($sort === 'price_asc') {
    $query .= " ORDER BY m.price_per_day ASC";
} elseif ($sort === 'price_desc') {
    $query .= " ORDER BY m.price_per_day DESC";
} else {
    $query .= " ORDER BY m.created_at DESC";
}

// Pagination parameters
$limit = 6;
$page = (int)($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$offset = ($page - 1) * $limit;

// Fetch total count before pagination limit
try {
    $stmtCount = $pdo->prepare(str_replace("SELECT m.*, u.fullname as owner_name", "SELECT COUNT(*)", $query));
    $stmtCount->execute($params);
    $total_items = $stmtCount->fetchColumn();
    $total_pages = ceil($total_items / $limit);

    // Append limit and offset
    $query .= " LIMIT $limit OFFSET $offset";
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $machines = $stmt->fetchAll();
} catch (PDOException $e) {
    $machines = [];
    $total_items = 0;
    $total_pages = 0;
}
?>

<!-- Wishlist Notification Script Injection if message exists -->
<?php if (!empty($wishlist_msg)): 
    list($type, $text) = explode(':', $wishlist_msg, 2);
?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        showToast("<?php echo addslashes($text); ?>", "<?php echo addslashes($type); ?>");
    });
</script>
<?php endif; ?>

<div class="container" style="padding: 40px 20px; min-height: 80vh;">
    <div class="section-title" style="text-align: left; margin-bottom: 30px;">
        <h2>Browse & Rent Equipment</h2>
        <p>Explore verified farm implements listed by owners around you.</p>
    </div>

    <div style="display: grid; grid-template-columns: 280px 1fr; gap: 30px; align-items: start;">
        <!-- Filters Sidebar -->
        <aside style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 25px; box-shadow: var(--shadow); position: sticky; top: 90px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; border-bottom: 2px solid var(--primary-light); padding-bottom: 8px;">Filters</h3>
            <form action="machines.php" method="GET">
                <!-- Search term preservation -->
                <div class="form-group">
                    <label for="search">Keywords</label>
                    <input type="text" id="search" name="search" class="form-control" value="<?php echo htmlspecialchars($search); ?>" placeholder="e.g. Tractor">
                </div>

                <div class="form-group">
                    <label for="category">Category</label>
                    <select id="category" name="category" class="form-control">
                        <option value="">All Categories</option>
                        <option value="tractors" <?php echo $category === 'tractors' ? 'selected' : ''; ?>>Tractors</option>
                        <option value="harvesters" <?php echo $category === 'harvesters' ? 'selected' : ''; ?>>Harvesters</option>
                        <option value="seed drills" <?php echo $category === 'seed drills' ? 'selected' : ''; ?>>Seed Drills</option>
                        <option value="cultivators" <?php echo $category === 'cultivators' ? 'selected' : ''; ?>>Cultivators</option>
                        <option value="rotavators" <?php echo $category === 'rotavators' ? 'selected' : ''; ?>>Rotavators</option>
                        <option value="threshers" <?php echo $category === 'threshers' ? 'selected' : ''; ?>>Threshers</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" class="form-control" value="<?php echo htmlspecialchars($location); ?>" placeholder="e.g. Karnal">
                </div>

                <div class="form-group">
                    <label>Price / Day (₹)</label>
                    <div style="display: flex; gap: 10px;">
                        <input type="number" name="min_price" class="form-control" value="<?php echo htmlspecialchars($min_price); ?>" placeholder="Min" min="0">
                        <input type="number" name="max_price" class="form-control" value="<?php echo htmlspecialchars($max_price); ?>" placeholder="Max" min="0">
                    </div>
                </div>

                <div class="form-group">
                    <label for="sort">Sort By</label>
                    <select id="sort" name="sort" class="form-control">
                        <option value="">Default (Latest)</option>
                        <option value="price_asc" <?php echo $sort === 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                        <option value="price_desc" <?php echo $sort === 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                    </select>
                </div>

                <button type="submit" class="btn btn-primary" style="width: 100%; margin-top: 10px;">Apply Filters</button>
                <a href="machines.php" class="btn btn-secondary btn-sm" style="width: 100%; margin-top: 10px;">Reset All</a>
            </form>
        </aside>

        <!-- Catalog Grid -->
        <div>
            <?php if (empty($machines)): ?>
                <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 60px; text-align: center; box-shadow: var(--shadow);">
                    <i class="fas fa-search-minus" style="font-size: 3rem; color: var(--text-muted); margin-bottom: 15px;"></i>
                    <h3 style="font-weight: 700; margin-bottom: 5px;">No Machinery Found</h3>
                    <p style="color: var(--text-muted);">Try modifying search terms or filters.</p>
                </div>
            <?php else: ?>
                <div class="machines-grid">
                    <?php foreach ($machines as $m): ?>
                        <div class="machine-card">
                            <div class="machine-image-wrapper">
                                <img src="<?php echo htmlspecialchars($m['image_path']); ?>" alt="<?php echo htmlspecialchars($m['name']); ?>" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=600&auto=format&fit=crop'">
                                <span class="machine-badge"><?php echo htmlspecialchars(ucwords($m['category'])); ?></span>
                                
                                <!-- Wishlist action -->
                                <?php 
                                // Preserve query string when adding to wishlist
                                $wishlist_url = 'machines.php?' . http_build_query(array_merge($_GET, ['wishlist_action' => 'add', 'machine_id' => $m['id']]));
                                ?>
                                <a href="<?php echo $wishlist_url; ?>" class="wishlist-btn" title="Add to Wishlist">
                                    <i class="fas fa-heart"></i>
                                </a>
                            </div>
                            <div class="machine-info">
                                <span class="machine-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($m['location']); ?></span>
                                <h3 class="machine-title"><a href="machine-details.php?id=<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></a></h3>
                                <p style="color: var(--text-muted); font-size: 0.85rem; margin-bottom: 15px; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; height: 2.7em;">
                                    <?php echo htmlspecialchars($m['description']); ?>
                                </p>
                                <span class="machine-price">₹<?php echo number_format($m['price_per_day'], 2); ?> <span>/ Day</span></span>
                                
                                <div class="machine-meta">
                                    <span><i class="fas fa-user-tie"></i> Owner: <?php echo htmlspecialchars($m['owner_name']); ?></span>
                                    <a href="machine-details.php?id=<?php echo $m['id']; ?>" class="btn btn-primary btn-sm">Rent Now</a>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <!-- Pagination Links -->
                <?php if ($total_pages > 1): ?>
                    <div class="pagination">
                        <?php if ($page > 1): ?>
                            <a href="machines.php?<?php echo http_build_query(array_merge($_GET, ['page' => $page - 1])); ?>" class="pagination-item"><i class="fas fa-chevron-left"></i></a>
                        <?php endif; ?>

                        <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                            <a href="machines.php?<?php echo http_build_query(array_merge($_GET, ['page' => $i])); ?>" class="pagination-item <?php echo $page === $i ? 'active' : ''; ?>">
                                <?php echo $i; ?>
                            </a>
                        <?php endfor; ?>

                        <?php if ($page < $total_pages): ?>
                            <a href="machines.php?<?php echo http_build_query(array_merge($_GET, ['page' => $page + 1])); ?>" class="pagination-item"><i class="fas fa-chevron-right"></i></a>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once 'includes/footer.php'; ?>
