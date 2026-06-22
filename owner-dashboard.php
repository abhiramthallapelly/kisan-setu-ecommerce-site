<?php
// owner-dashboard.php
$page_title = "Owner Dashboard";
require_once 'includes/header.php';
require_once 'includes/auth.php';

require_role('owner');

$owner_id = $_SESSION['user_id'];
$error = '';
$success = '';

// 1. Handle Add Machine
if (isset($_POST['add_machine'])) {
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price_per_day'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    
    if (empty($name) || empty($category) || empty($description) || $price <= 0 || empty($location)) {
        $error = "Please fill in all fields with valid information.";
    } else {
        $image_path = 'assets/images/placeholder.jpg'; // default placeholder

        // Handle image upload
        if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
            $file_tmp = $_FILES['image']['tmp_name'];
            $file_name = time() . '_' . basename($_FILES['image']['name']);
            $target_dir = __DIR__ . '/assets/images/';
            
            // Create folder if it doesn't exist
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            
            $target_file = $target_dir . $file_name;
            if (move_uploaded_file($file_tmp, $target_file)) {
                $image_path = 'assets/images/' . $file_name;
            }
        } else {
            // Set generic agricultural image based on category if no upload
            if ($category === 'tractors') $image_path = 'assets/images/tractor.jpg';
            if ($category === 'harvesters') $image_path = 'assets/images/harvester.jpg';
            if ($category === 'seed drills') $image_path = 'assets/images/seed_drill.jpg';
            if ($category === 'cultivators') $image_path = 'assets/images/cultivator.jpg';
            if ($category === 'rotavators') $image_path = 'assets/images/rotavator.jpg';
            if ($category === 'threshers') $image_path = 'assets/images/thresher.jpg';
        }

        try {
            $stmt = $pdo->prepare("INSERT INTO machines (name, category, description, price_per_day, location, availability_status, owner_id, image_path) VALUES (?, ?, ?, ?, ?, 1, ?, ?)");
            $stmt->execute([$name, $category, $description, $price, $location, $owner_id, $image_path]);
            $success = "New machine listing added successfully!";
        } catch (PDOException $e) {
            $error = "Database Error: " . $e->getMessage();
        }
    }
}

// 2. Handle Edit Machine
if (isset($_POST['edit_machine'])) {
    $machine_id = (int)$_POST['machine_id'];
    $name = trim($_POST['name'] ?? '');
    $category = $_POST['category'] ?? '';
    $description = trim($_POST['description'] ?? '');
    $price = (float)($_POST['price_per_day'] ?? 0);
    $location = trim($_POST['location'] ?? '');
    $availability = isset($_POST['availability']) ? 1 : 0;

    if (empty($name) || empty($category) || empty($description) || $price <= 0 || empty($location)) {
        $error = "Please fill in all fields with valid information for edit.";
    } else {
        try {
            // Fetch old image path
            $stmtOld = $pdo->prepare("SELECT image_path FROM machines WHERE id = ? AND owner_id = ?");
            $stmtOld->execute([$machine_id, $owner_id]);
            $image_path = $stmtOld->fetchColumn();

            // Handle image upload
            if (isset($_FILES['image']) && $_FILES['image']['error'] == UPLOAD_ERR_OK) {
                $file_tmp = $_FILES['image']['tmp_name'];
                $file_name = time() . '_' . basename($_FILES['image']['name']);
                $target_dir = __DIR__ . '/assets/images/';
                if (move_uploaded_file($file_tmp, $target_dir . $file_name)) {
                    $image_path = 'assets/images/' . $file_name;
                }
            }

            $stmtUpdate = $pdo->prepare("UPDATE machines SET name = ?, category = ?, description = ?, price_per_day = ?, location = ?, availability_status = ?, image_path = ? WHERE id = ? AND owner_id = ?");
            $stmtUpdate->execute([$name, $category, $description, $price, $location, $availability, $image_path, $machine_id, $owner_id]);
            $success = "Machine listing updated successfully!";
        } catch (PDOException $e) {
            $error = "Update Error: " . $e->getMessage();
        }
    }
}

// 3. Handle Delete Machine
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['machine_id'])) {
    $machine_id = (int)$_GET['machine_id'];
    try {
        $stmtDelete = $pdo->prepare("DELETE FROM machines WHERE id = ? AND owner_id = ?");
        $stmtDelete->execute([$machine_id, $owner_id]);
        $success = "Machine listing deleted successfully.";
    } catch (PDOException $e) {
        $error = "Delete Error: " . $e->getMessage();
    }
}

// 4. Handle Booking Approvals / Rejections / Completion
if (isset($_GET['action']) && in_array($_GET['action'], ['approve', 'reject', 'complete']) && isset($_GET['booking_id'])) {
    $booking_id = (int)$_GET['booking_id'];
    $action = $_GET['action'];
    $new_status = 'pending';
    
    if ($action === 'approve') $new_status = 'approved';
    if ($action === 'reject') $new_status = 'rejected';
    if ($action === 'complete') $new_status = 'completed';

    try {
        // Verify this booking is for one of the owner's machines
        $stmtCheck = $pdo->prepare("SELECT b.*, m.name as machine_name, m.owner_id FROM bookings b JOIN machines m ON b.machine_id = m.id WHERE b.id = ? AND m.owner_id = ?");
        $stmtCheck->execute([$booking_id, $owner_id]);
        $booking = $stmtCheck->fetch();

        if ($booking) {
            $stmtStatus = $pdo->prepare("UPDATE bookings SET status = ? WHERE id = ?");
            $stmtStatus->execute([$new_status, $booking_id]);

            // Update payment success status if approved
            if ($new_status === 'approved') {
                $stmtPay = $pdo->prepare("UPDATE payments SET status = 'success' WHERE booking_id = ?");
                $stmtPay->execute([$booking_id]);
            }

            // Create notification for Farmer
            $farmer_msg = "Your booking request ID: " . $booking_id . " for machine '" . $booking['machine_name'] . "' has been " . $new_status . " by the owner.";
            create_notification($pdo, $booking['farmer_id'], $farmer_msg);

            $success = "Booking status updated to: " . ucfirst($new_status);
        } else {
            $error = "Invalid booking reference.";
        }
    } catch (PDOException $e) {
        $error = "Booking Update Error: " . $e->getMessage();
    }
}

// Fetch Metrics
try {
    // Total machines
    $stmtCount = $pdo->prepare("SELECT COUNT(*) FROM machines WHERE owner_id = ?");
    $stmtCount->execute([$owner_id]);
    $total_machines = $stmtCount->fetchColumn();

    // Active Bookings (Pending & Approved)
    $stmtActive = $pdo->prepare("SELECT COUNT(*) FROM bookings b JOIN machines m ON b.machine_id = m.id WHERE m.owner_id = ? AND b.status IN ('pending', 'approved')");
    $stmtActive->execute([$owner_id]);
    $active_bookings = $stmtActive->fetchColumn();

    // Earned Revenue
    $stmtRev = $pdo->prepare("SELECT SUM(p.amount) FROM payments p JOIN bookings b ON p.booking_id = b.id JOIN machines m ON b.machine_id = m.id WHERE m.owner_id = ? AND p.status = 'success'");
    $stmtRev->execute([$owner_id]);
    $total_revenue = $stmtRev->fetchColumn() ?: 0.00;

    // Fetch listed machines
    $stmtListings = $pdo->prepare("SELECT * FROM machines WHERE owner_id = ? ORDER BY created_at DESC");
    $stmtListings->execute([$owner_id]);
    $my_machines = $stmtListings->fetchAll();

    // Fetch Booking Requests
    $stmtRequests = $pdo->prepare("SELECT b.*, m.name as machine_name, u.fullname as farmer_name, u.phone as farmer_phone FROM bookings b JOIN machines m ON b.machine_id = m.id JOIN users u ON b.farmer_id = u.id WHERE m.owner_id = ? ORDER BY b.created_at DESC");
    $stmtRequests->execute([$owner_id]);
    $booking_requests = $stmtRequests->fetchAll();

} catch (PDOException $e) {
    $error = "Fetch Error: " . $e->getMessage();
}
?>

<div class="dashboard-layout">
    <!-- Sidebar Navigation -->
    <aside class="sidebar">
        <div class="sidebar-brand">
            <i class="fas fa-user-shield"></i> Owner Dashboard
        </div>
        <div class="sidebar-menu">
            <a href="#overview" class="active"><i class="fas fa-chart-pie"></i> Overview Metrics</a>
            <a href="#my-listings"><i class="fas fa-tractor"></i> My Machinery Listings</a>
            <a href="#add-new"><i class="fas fa-plus-circle"></i> Add Equipment</a>
            <a href="#requests"><i class="fas fa-calendar-check"></i> Booking Requests</a>
        </div>
    </aside>

    <!-- Main Dashboard Area -->
    <main class="dashboard-content">
        <div class="dashboard-header">
            <div>
                <h2>Welcome, <?php echo htmlspecialchars($_SESSION['user_name']); ?></h2>
                <p style="color: var(--text-muted);">Manage your listings, approve incoming orders, and inspect earnings.</p>
            </div>
            <a href="profile.php" class="btn btn-secondary btn-sm"><i class="fas fa-user-cog"></i> Profile Settings</a>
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
                        <h4>Total Machinery</h4>
                        <h2><?php echo $total_machines; ?></h2>
                    </div>
                    <div class="metric-icon"><i class="fas fa-tractor"></i></div>
                </div>
                
                <div class="metric-card">
                    <div class="metric-info">
                        <h4>Active Rentals</h4>
                        <h2><?php echo $active_bookings; ?></h2>
                    </div>
                    <div class="metric-icon" style="color: var(--warning); background-color: rgba(245,124,0,0.1);"><i class="fas fa-calendar-alt"></i></div>
                </div>

                <div class="metric-card">
                    <div class="metric-info">
                        <h4>Earned Income</h4>
                        <h2>₹<?php echo number_format($total_revenue, 2); ?></h2>
                    </div>
                    <div class="metric-icon" style="color: var(--success); background-color: rgba(56,142,60,0.1);"><i class="fas fa-wallet"></i></div>
                </div>
            </div>
        </section>

        <!-- Machinery Listings Section -->
        <section id="my-listings" style="padding: 0; margin-bottom: 40px; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">My Listed Machinery</h3>
            <?php if (empty($my_machines)): ?>
                <p style="color: var(--text-muted);">You have not listed any agricultural equipment yet.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Listing ID</th>
                                <th>Machine Name</th>
                                <th>Category</th>
                                <th>Price / Day</th>
                                <th>Location</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($my_machines as $m): ?>
                                <tr>
                                    <td>#<?php echo $m['id']; ?></td>
                                    <td>
                                        <div style="display: flex; gap: 10px; align-items: center;">
                                            <img src="<?php echo htmlspecialchars($m['image_path']); ?>" alt="" style="width: 50px; height: 35px; object-fit: cover; border-radius: var(--radius);" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=300'">
                                            <span style="font-weight: 700;"><?php echo htmlspecialchars($m['name']); ?></span>
                                        </div>
                                    </td>
                                    <td><?php echo ucwords($m['category']); ?></td>
                                    <td style="font-weight: 600; color: var(--primary);">₹<?php echo number_format($m['price_per_day'], 2); ?></td>
                                    <td><?php echo htmlspecialchars($m['location']); ?></td>
                                    <td>
                                        <?php echo $m['availability_status'] == 1 ? '<span class="badge badge-success">Available</span>' : '<span class="badge badge-danger">Not Available</span>'; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px;">
                                            <button onclick='openEditModal(<?php echo json_encode($m); ?>)' class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-edit"></i> Edit</button>
                                            <a href="owner-dashboard.php?action=delete&machine_id=<?php echo $m['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size: 0.75rem;" onclick="return confirm('Are you sure you want to delete this listing?');"><i class="fas fa-trash-alt"></i> Delete</a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>

        <!-- Edit Modal Simulation Box (Hidden by default, styled inline) -->
        <div id="edit-modal-box" style="display: none; background-color: var(--surface); border: 2px solid var(--primary); border-radius: var(--radius); padding: 30px; margin-bottom: 40px; box-shadow: var(--shadow-hover);">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);"><i class="fas fa-edit"></i> Edit Machinery Details</h3>
            <form action="owner-dashboard.php" method="POST" enctype="multipart/form-data">
                <input type="hidden" name="edit_machine" value="1">
                <input type="hidden" name="machine_id" id="edit-id">
                
                <div class="form-row">
                    <div class="form-group">
                        <label for="edit-name">Machine Title</label>
                        <input type="text" id="edit-name" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-category">Category</label>
                        <select id="edit-category" name="category" class="form-control" required>
                            <option value="tractors">Tractors</option>
                            <option value="harvesters">Harvesters</option>
                            <option value="seed drills">Seed Drills</option>
                            <option value="cultivators">Cultivators</option>
                            <option value="rotavators">Rotavators</option>
                            <option value="threshers">Threshers</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="edit-description">Full Description</label>
                    <textarea id="edit-description" name="description" class="form-control" rows="3" required></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="edit-price">Rental Price Per Day (₹)</label>
                        <input type="number" id="edit-price" name="price_per_day" class="form-control" min="1" required>
                    </div>
                    <div class="form-group">
                        <label for="edit-location">Location</label>
                        <input type="text" id="edit-location" name="location" class="form-control" required>
                    </div>
                </div>

                <div class="form-row" style="align-items: center;">
                    <div class="form-group">
                        <label for="edit-image">Update Photo (Optional)</label>
                        <input type="file" id="edit-image" name="image" class="form-control">
                    </div>
                    <div class="form-group" style="display: flex; align-items: center; gap: 10px; margin-top: 25px;">
                        <input type="checkbox" id="edit-availability" name="availability" value="1">
                        <label for="edit-availability" style="margin: 0; font-weight: bold;">Listing is Available for Rent</label>
                    </div>
                </div>

                <div style="display: flex; gap: 10px; margin-top: 20px;">
                    <button type="submit" class="btn btn-primary">Update Listing</button>
                    <button type="button" onclick="closeEditModal()" class="btn btn-secondary btn-sm">Cancel</button>
                </div>
            </form>
        </div>

        <!-- Add Equipment Section -->
        <section id="add-new" style="padding: 0; margin-bottom: 40px; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">List New Machinery</h3>
            <div style="background-color: var(--surface); border: 1px solid var(--border); border-radius: var(--radius); padding: 30px; box-shadow: var(--shadow);">
                <form action="owner-dashboard.php" method="POST" enctype="multipart/form-data">
                    <input type="hidden" name="add_machine" value="1">
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="name">Machine Title</label>
                            <input type="text" id="name" name="name" class="form-control" placeholder="e.g. Sonalika DI 35 Tractor" required>
                        </div>
                        <div class="form-group">
                            <label for="category">Category</label>
                            <select id="category" name="category" class="form-control" required>
                                <option value="tractors">Tractors</option>
                                <option value="harvesters">Harvesters</option>
                                <option value="seed drills">Seed Drills</option>
                                <option value="cultivators">Cultivators</option>
                                <option value="rotavators">Rotavators</option>
                                <option value="threshers">Threshers</option>
                            </select>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="description">Full Description</label>
                        <textarea id="description" name="description" class="form-control" rows="4" placeholder="Detail horse power, operational requirements, and attachments included..." required></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="price_per_day">Rental Price Per Day (₹)</label>
                            <input type="number" id="price_per_day" name="price_per_day" class="form-control" placeholder="e.g. 1200" min="1" required>
                        </div>
                        <div class="form-group">
                            <label for="location">Location</label>
                            <input type="text" id="location" name="location" class="form-control" placeholder="Village, District, State" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="image">Machine Photo (Optional)</label>
                        <input type="file" id="image" name="image" class="form-control">
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-top: 5px;">* Upload realistic, clear formats. If skipped, default theme templates will apply.</p>
                    </div>

                    <button type="submit" class="btn btn-primary" style="margin-top: 10px;"><i class="fas fa-plus-circle"></i> Create Listing</button>
                </form>
            </div>
        </section>

        <!-- Booking Requests Section -->
        <section id="requests" style="padding: 0; border-top: 1px solid var(--border); padding-top: 30px;">
            <h3 style="font-weight: 700; margin-bottom: 20px; color: var(--primary-dark);">Customer Rental Requests</h3>
            <?php if (empty($booking_requests)): ?>
                <p style="color: var(--text-muted);">No booking requests have been placed for your machinery yet.</p>
            <?php else: ?>
                <div class="table-wrapper">
                    <table>
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Machine Name</th>
                                <th>Farmer Name</th>
                                <th>Period Duration</th>
                                <th>Total Cost</th>
                                <th>Booking Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($booking_requests as $br): ?>
                                <tr>
                                    <td>#<?php echo $br['id']; ?></td>
                                    <td><strong><?php echo htmlspecialchars($br['machine_name']); ?></strong></td>
                                    <td>
                                        <div><strong><?php echo htmlspecialchars($br['farmer_name']); ?></strong></div>
                                        <div style="font-size: 0.8rem; color: var(--text-muted);"><i class="fas fa-phone"></i> <?php echo htmlspecialchars($br['farmer_phone']); ?></div>
                                    </td>
                                    <td>
                                        <div style="font-size: 0.85rem;">
                                            <div><strong>From:</strong> <?php echo date('d M Y', strtotime($br['start_date'])); ?></div>
                                            <div><strong>To:</strong> <?php echo date('d M Y', strtotime($br['end_date'])); ?></div>
                                        </div>
                                    </td>
                                    <td style="font-weight: 700; color: var(--primary);">₹<?php echo number_format($br['total_price'], 2); ?></td>
                                    <td>
                                        <?php if ($br['status'] === 'pending'): ?>
                                            <span class="badge badge-warning">Pending</span>
                                        <?php elseif ($br['status'] === 'approved'): ?>
                                            <span class="badge badge-success">Approved</span>
                                        <?php elseif ($br['status'] === 'completed'): ?>
                                            <span class="badge badge-info">Completed</span>
                                        <?php else: ?>
                                            <span class="badge badge-danger">Rejected</span>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <div style="display: flex; gap: 8px; flex-wrap: wrap;">
                                            <?php if ($br['status'] === 'pending'): ?>
                                                <a href="owner-dashboard.php?action=approve&booking_id=<?php echo $br['id']; ?>" class="btn btn-primary btn-sm" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-check"></i> Approve</a>
                                                <a href="owner-dashboard.php?action=reject&booking_id=<?php echo $br['id']; ?>" class="btn btn-danger btn-sm" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-times"></i> Reject</a>
                                            <?php elseif ($br['status'] === 'approved'): ?>
                                                <a href="owner-dashboard.php?action=complete&booking_id=<?php echo $br['id']; ?>" class="btn btn-secondary btn-sm" style="padding: 4px 8px; font-size: 0.75rem;"><i class="fas fa-flag-checkered"></i> Mark Complete</a>
                                            <?php else: ?>
                                                <span style="font-size: 0.8rem; color: var(--text-muted);">No Action</span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </section>
    </main>
</div>

<script>
// Modal box helpers
function openEditModal(machine) {
    document.getElementById('edit-modal-box').style.display = 'block';
    document.getElementById('edit-id').value = machine.id;
    document.getElementById('edit-name').value = machine.name;
    document.getElementById('edit-category').value = machine.category;
    document.getElementById('edit-description').value = machine.description;
    document.getElementById('edit-price').value = machine.price_per_day;
    document.getElementById('edit-location').value = machine.location;
    document.getElementById('edit-availability').checked = machine.availability_status == 1;
    
    // Smooth scroll to modal
    document.getElementById('edit-modal-box').scrollIntoView({ behavior: 'smooth' });
}

function closeEditModal() {
    document.getElementById('edit-modal-box').style.display = 'none';
}
</script>

<?php require_once 'includes/footer.php'; ?>
