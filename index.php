<?php
require_once 'auth.php';

// Retrieve search and category criteria
$category_filter = isset($_GET['category']) ? trim($_GET['category']) : '';
$search_query = isset($_GET['search']) ? trim($_GET['search']) : '';

// Build prepared queries for menu items
try {
    $sql = "SELECT * FROM menu WHERE 1=1";
    $params = [];
    
    if (!empty($category_filter)) {
        $sql .= " AND category = :category";
        $params['category'] = $category_filter;
    }
    
    if (!empty($search_query)) {
        $sql .= " AND (item_name LIKE :search OR description LIKE :search)";
        $params['search'] = '%' . $search_query . '%';
    }
    
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $menu_items = $stmt->fetchAll();
    
    // Fetch unique categories for pills
    $cat_stmt = $pdo->query("SELECT DISTINCT category FROM menu ORDER BY category ASC");
    $categories = $cat_stmt->fetchAll(PDO::FETCH_COLUMN);
    
} catch (PDOException $e) {
    error_log("Menu fetch error: " . $e->getMessage());
    $menu_items = [];
    $categories = [];
}

// Calculate cart count helper
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CraveBites | Premium Food Ordering</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom CSS Styles -->
    <link rel="stylesheet" href="css/style.css?v=1.1">
</head>
<body>

    <!-- Shared Navigation Bar -->
    <nav class="navbar navbar-expand-lg fixed-top navbar-dark">
        <div class="container">
            <a class="navbar-brand" href="index.php">Crave<span>Bites</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav mx-auto mb-2 mb-lg-0">
                    <li class="nav-item <?php echo empty($category_filter) && empty($search_query) ? 'active' : ''; ?>">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="#menu-catalog">Menu</a>
                    </li>
                    <li class="nav-item"><a class="nav-link" href="#contact-footer">Contact</a></li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="nav-link" href="track_order.php">Track Order</a></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <a href="cart.php" class="nav-link position-relative py-2">
                        <i class="fas fa-shopping-basket fa-lg"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cart-count">
                            <?php echo $cart_count; ?>
                        </span>
                    </a>
                    
                    <?php if (is_logged_in()): ?>
                        <div class="dropdown">
                            <a class="btn btn-outline-light dropdown-toggle rounded-pill" href="#" role="button" id="userDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                                <i class="far fa-user-circle me-1"></i> Hello, <?php echo htmlspecialchars($_SESSION['username']); ?>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-dark dropdown-menu-end rounded-3 shadow border-secondary" aria-labelledby="userDropdown">
                                <li><a class="dropdown-item py-2" href="track_order.php"><i class="fas fa-receipt me-2 text-warning"></i> My Orders</a></li>
                                <li><hr class="dropdown-divider bg-secondary"></li>
                                <li><a class="dropdown-item py-2 text-danger" href="logout.php"><i class="fas fa-sign-out-alt me-2"></i> Logout</a></li>
                            </ul>
                        </div>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-outline-custom">Login</a>
                        <a href="register.php" class="btn btn-primary-custom" style="padding: 10px 24px;">Register</a>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero banner section -->
    <section class="hero-section">
        <div class="hero-content">
            <h1>Satisfy Your Cravings With Gourmet Quality</h1>
            <a href="#menu-catalog" class="btn btn-primary-custom mt-2">
                Explore Menu <i class="fas fa-arrow-down ms-2"></i>
            </a>
        </div>
    </section>

    <!-- Main Content Container -->
    <main class="container py-5" id="menu-catalog">
        
        <!-- Category Pill Selection -->
        <div class="text-center mb-5">
            <a href="index.php<?php echo !empty($search_query) ? '?search='.urlencode($search_query) : ''; ?>" 
               class="category-pill <?php echo empty($category_filter) ? 'active' : ''; ?>">
                All Delights
            </a>
            <?php foreach ($categories as $cat): ?>
                <a href="index.php?category=<?php echo urlencode($cat); ?><?php echo !empty($search_query) ? '&search='.urlencode($search_query) : ''; ?>" 
                   class="category-pill <?php echo $category_filter === $cat ? 'active' : ''; ?>">
                    <?php echo htmlspecialchars($cat); ?>
                </a>
            <?php endforeach; ?>
        </div>

        <!-- Catalog Section Heading -->
        <div class="section-title">
            <h2>
                <?php 
                    if (!empty($category_filter)) {
                        echo htmlspecialchars($category_filter);
                    } else {
                        echo "Our Menu";
                    }
                    if (!empty($search_query)) {
                        echo " matching '" . htmlspecialchars($search_query) . "'";
                    }
                ?>
            </h2>
        </div>

        <!-- Food grid listing -->
        <div class="row g-4 justify-content-center">
            <?php if (!empty($menu_items)): ?>
                <?php foreach ($menu_items as $item): ?>
                    <div class="col-sm-12 col-md-6 col-lg-4">
                        <div class="food-card">
                            <div class="img-wrapper">
                                <span class="category-badge"><?php echo htmlspecialchars($item['category']); ?></span>
                                <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" loading="lazy">
                            </div>
                            <div class="card-body">
                                <h3 class="card-title"><?php echo htmlspecialchars($item['item_name']); ?></h3>
                                <p class="card-text"><?php echo htmlspecialchars($item['description']); ?></p>
                                <div class="price-row">
                                    
                                
                                







                                <!--$ to Rs.-->
                                    <!-- $ to Rs.-->
                                    <span class="price">$<?php echo number_format($item['price'], 2); ?></span>
                                    <button class="btn-add" onclick="handleAddToCart(<?php echo $item['id']; ?>)" title="Add to Cart" aria-label="Add <?php echo htmlspecialchars($item['item_name']); ?> to cart">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center py-5">
                    <div class="text-muted mb-3"><i class="fas fa-hamburger fa-4x mb-3 text-warning opacity-50"></i></div>
                    <h4>No menu items match your search.</h4>
                    <p class="text-muted">Try clearing your filters or testing another search.</p>
                    <a href="index.php" class="btn btn-outline-custom mt-3">Reset Filters</a>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Secure responsive footer -->
    <footer id="contact-footer" class="text-center">
        <div class="container">
            <h4 class="footer-title">Crave<span>Bites</span></h4>
            <p class="max-w-md mx-auto">Experience culinary convenience. Order gourmet meals, track in real-time, and treat your taste buds to pure goodness.</p>
            <div class="social-icons my-4">
                <a href="#" aria-label="Facebook"><i class="fab fa-facebook"></i></a>
                <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            </div>
            <p class="text-muted small mb-0">&copy; <?php echo date('Y'); ?> CraveBites Online Food Ordering System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <!-- SweetAlert2 library for aesthetic alerts -->
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <!-- App JavaScript custom functions -->
    <script src="js/script.js"></script>

    <script>
    /**
     * Call to add_to_cart.php using AJAX to add the item and update indicators
     */
    function handleAddToCart(itemId) {
        fetch('add_to_cart.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: `menu_id=${itemId}&quantity=1`
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update badge indicator
                const countBadge = document.getElementById('cart-count');
                if (countBadge) {
                    countBadge.innerText = data.cart_count;
                }
                
                // Toast alert
                Swal.fire({
                    toast: true,
                    position: 'top-end',
                    icon: 'success',
                    title: 'Added to cart!',
                    showConfirmButton: false,
                    timer: 2000,
                    background: '#1c1c21',
                    color: '#f8f9fa'
                });
            } else {
                Swal.fire({
                    icon: 'error',
                    title: 'Oops...',
                    text: data.message || 'Could not add item to cart.',
                    background: '#1c1c21',
                    color: '#f8f9fa',
                    confirmButtonColor: '#ff5e2c'
                });
            }
        })
        .catch(err => {
            console.error(err);
            Swal.fire({
                icon: 'error',
                title: 'Error',
                text: 'Something went wrong while updating cart.',
                background: '#1c1c21',
                color: '#f8f9fa',
                confirmButtonColor: '#ff5e2c'
            });
        });
    }
    </script>
</body>
</html>
