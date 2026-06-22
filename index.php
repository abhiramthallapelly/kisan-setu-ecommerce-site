<?php
// index.php
$page_title = "Home - Kisan Setu";
require_once 'includes/header.php';

// Fetch 3 popular/trending machines
$trendingMachines = [];
try {
    $stmt = $pdo->prepare("SELECT m.*, u.fullname as owner_name FROM machines m JOIN users u ON m.owner_id = u.id WHERE m.availability_status = 1 LIMIT 3");
    $stmt->execute();
    $trendingMachines = $stmt->fetchAll();
} catch (PDOException $e) {
    // If table doesn't exist, we'll display placeholder error or empty
}
?>

<!-- Hero Section -->
<section class="hero" style="background: linear-gradient(rgba(0, 0, 0, 0.6), rgba(0, 0, 0, 0.6)), url('https://images.unsplash.com/photo-1500937386664-56d1dfef3854?q=80&w=1470&auto=format&fit=crop') center/cover no-repeat;">
    <div class="container hero-content">
        <h1>Rent High-Quality Farming Machines</h1>
        <p>Connecting farmers with machine owners across India. Boost your crop yields with modern implements.</p>
        
        <!-- Search Bar -->
        <form action="machines.php" method="GET" class="search-wrapper">
            <div class="search-field">
                <label for="search-input">Looking For?</label>
                <input type="text" id="search-input" name="search" placeholder="e.g. Tractor, Harvester" autocomplete="off">
                <ul class="search-suggestions" id="search-suggestions"></ul>
            </div>
            
            <div class="search-divider"></div>
            
            <div class="search-field">
                <label for="search-location">Location</label>
                <input type="text" id="search-location" name="location" placeholder="e.g. Karnal, Haryana">
            </div>
            
            <div class="search-divider"></div>
            
            <div class="search-field">
                <label for="search-category">Category</label>
                <select id="search-category" name="category">
                    <option value="">All Categories</option>
                    <option value="tractors">Tractors</option>
                    <option value="harvesters">Harvesters</option>
                    <option value="seed drills">Seed Drills</option>
                    <option value="cultivators">Cultivators</option>
                    <option value="rotavators">Rotavators</option>
                    <option value="threshers">Threshers</option>
                </select>
            </div>
            
            <button type="submit" class="btn btn-primary"><i class="fas fa-search"></i> Search</button>
        </form>
    </div>
</section>

<!-- Categories Section -->
<section class="container">
    <div class="section-title">
        <h2>Browse Implements by Category</h2>
        <p>Choose from a wide variety of verified agricultural machinery.</p>
    </div>
    
    <div class="categories-grid">
        <a href="machines.php?category=tractors" class="category-card">
            <i class="fas fa-tractor"></i>
            <h3>Tractors</h3>
        </a>
        <a href="machines.php?category=harvesters" class="category-card">
            <i class="fas fa-wheat-awn"></i>
            <h3>Harvesters</h3>
        </a>
        <a href="machines.php?category=seed%20drills" class="category-card">
            <i class="fas fa-seedling"></i>
            <h3>Seed Drills</h3>
        </a>
        <a href="machines.php?category=cultivators" class="category-card">
            <i class="fas fa-bars-staggered"></i>
            <h3>Cultivators</h3>
        </a>
        <a href="machines.php?category=rotavators" class="category-card">
            <i class="fas fa-arrows-spin"></i>
            <h3>Rotavators</h3>
        </a>
        <a href="machines.php?category=threshers" class="category-card">
            <i class="fas fa-fan"></i>
            <h3>Threshers</h3>
        </a>
    </div>
</section>

<!-- Trending Machines -->
<section style="background-color: var(--surface); border-top: 1px solid var(--border); border-bottom: 1px solid var(--border);">
    <div class="container">
        <div class="section-title">
            <h2>Popular Rental Equipment</h2>
            <p>Check out our most rented, top-performing machinery listings.</p>
        </div>
        
        <div class="machines-grid">
            <?php if (empty($trendingMachines)): ?>
                <div style="grid-column: 1/-1; text-align: center; padding: 40px; color: var(--text-muted);">
                    <i class="fas fa-info-circle" style="font-size: 2rem; color: var(--primary); margin-bottom: 10px;"></i>
                    <p>No machinery listings found. Please run <a href="setup.php" style="text-decoration: underline; font-weight: bold; color: var(--primary);">setup.php</a> to seed sample listings.</p>
                </div>
            <?php else: ?>
                <?php foreach ($trendingMachines as $m): ?>
                    <div class="machine-card">
                        <div class="machine-image-wrapper">
                            <img src="<?php echo htmlspecialchars($m['image_path']); ?>" alt="<?php echo htmlspecialchars($m['name']); ?>" onerror="this.src='https://images.unsplash.com/photo-1595275372297-f5d6b3cc7674?q=80&w=600&auto=format&fit=crop'">
                            <span class="machine-badge"><?php echo htmlspecialchars(ucwords($m['category'])); ?></span>
                        </div>
                        <div class="machine-info">
                            <span class="machine-location"><i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($m['location']); ?></span>
                            <h3 class="machine-title"><a href="machine-details.php?id=<?php echo $m['id']; ?>"><?php echo htmlspecialchars($m['name']); ?></a></h3>
                            <span class="machine-price">₹<?php echo number_format($m['price_per_day'], 2); ?> <span>/ Day</span></span>
                            
                            <div class="machine-meta">
                                <span><i class="fas fa-user-tie"></i> Owner: <?php echo htmlspecialchars($m['owner_name']); ?></span>
                                <a href="machine-details.php?id=<?php echo $m['id']; ?>" class="btn btn-primary btn-sm">Rent Now</a>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</section>

<!-- Why Choose Us -->
<section class="why-us">
    <div class="container">
        <div class="section-title">
            <h2>Why Choose Kisan Setu?</h2>
            <p>Simplifying farming logistics through trust, technology, and transparency.</p>
        </div>
        
        <div class="why-us-grid">
            <div class="why-card">
                <i class="fas fa-shield-alt"></i>
                <h3>Verified Implements</h3>
                <p>Every piece of equipment listed on our platform is verified for quality and operational functionality.</p>
            </div>
            
            <div class="why-card">
                <i class="fas fa-indian-rupee-sign"></i>
                <h3>Transparent Pricing</h3>
                <p>No hidden charges. Rent by the day and choose payments that fit your needs (UPI, Cards, COD).</p>
            </div>
            
            <div class="why-card">
                <i class="fas fa-handshake"></i>
                <h3>Direct Connection</h3>
                <p>Direct contact between machine owners and farmers ensuring prompt services without intermediate markups.</p>
            </div>
        </div>
    </div>
</section>

<!-- Stats Bar -->
<section class="stats-bar">
    <div class="container stats-grid">
        <div class="stat-item">
            <h3>5,000+</h3>
            <p>Happy Farmers</p>
        </div>
        <div class="stat-item">
            <h3>450+</h3>
            <p>Listed Machines</p>
        </div>
        <div class="stat-item">
            <h3>12,000+</h3>
            <p>Bookings Completed</p>
        </div>
        <div class="stat-item">
            <h3>50+</h3>
            <p>Farming Districts</p>
        </div>
    </div>
</section>

<!-- Testimonials -->
<section class="container">
    <div class="section-title">
        <h2>What Our Farmers Say</h2>
        <p>Real stories from our farmers and machine owners who trust Kisan Setu.</p>
    </div>
    
    <div class="testimonials-slider">
        <div class="testimonial-card">
            <div class="stars">
                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p>"I rented a multi-crop harvester during the harvest season. The transaction was extremely smooth and cost me 30% less than local middle-men."</p>
            <div class="client-info">
                <img src="https://api.dicebear.com/7.x/pixel-art/svg?seed=Ramesh" alt="Ramesh Singh">
                <div class="client-name">
                    <h4>Ramesh Singh</h4>
                    <span>Farmer, Haryana</span>
                </div>
            </div>
        </div>
        
        <div class="testimonial-card">
            <div class="stars">
                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
            </div>
            <p>"Listing my rotavator and tractor here has generated consistent rental income. The owner portal gives me absolute control over my schedule."</p>
            <div class="client-info">
                <img src="https://api.dicebear.com/7.x/pixel-art/svg?seed=Rajesh" alt="Rajesh Kumar">
                <div class="client-name">
                    <h4>Rajesh Kumar</h4>
                    <span>Machine Owner, Punjab</span>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- FAQ Accordion -->
<section style="background-color: var(--surface); border-top: 1px solid var(--border);">
    <div class="container">
        <div class="section-title">
            <h2>Frequently Asked Questions</h2>
            <p>Got questions? We have answers to help you get started.</p>
        </div>
        
        <div class="faq-list">
            <div class="faq-item">
                <div class="faq-question">
                    <span>How do I rent a machine?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Simply register as a Farmer, search for the machine you require, select the start and end dates on the machine's detail page, add it to your cart, and proceed to checkout to choose your payment method.</p>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>How does the machine owner approve bookings?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>Once a farmer requests a booking, the owner receives a notification and can view the request on their Owner Dashboard. The owner can accept or reject the booking based on machinery availability.</p>
                </div>
            </div>
            
            <div class="faq-item">
                <div class="faq-question">
                    <span>What are the available payment modes?</span>
                    <i class="fas fa-chevron-down"></i>
                </div>
                <div class="faq-answer">
                    <p>We support Credit/Debit Cards, UPI payments, and Cash on Delivery (COD) for maximum convenience of our agricultural community.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<?php require_once 'includes/footer.php'; ?>
