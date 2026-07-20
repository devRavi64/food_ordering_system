<?php
require_once 'auth.php';

$cart_items = [];
$cart_total = 0.0;
$cart_count = isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0;

// Query items if cart is not empty
if ($cart_count > 0) {
    try {
        $item_ids = array_keys($_SESSION['cart']);
        $placeholders = implode(',', array_fill(0, count($item_ids), '?'));
        $stmt = $pdo->prepare("SELECT * FROM menu WHERE id IN ($placeholders)");
        $stmt->execute($item_ids);
        $products = $stmt->fetchAll();
        
        foreach ($products as $prod) {
            $pid = $prod['id'];
            $qty = (int)($_SESSION['cart'][$pid] ?? 0);
            $sub = (float)$prod['price'] * $qty;
            $cart_total += $sub;
            
            $cart_items[] = [
                'id' => $prod['id'],
                'item_name' => $prod['item_name'],
                'price' => (float)$prod['price'],
                'image_url' => $prod['image_url'],
                'category' => $prod['category'],
                'quantity' => $qty,
                'subtotal' => $sub
            ];
        }
    } catch (PDOException $e) {
        error_log("Cart item details retrieval error: " . $e->getMessage());
    }
}

$checkout_error = '';

// Handle checkout submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'checkout') {
    // Force user login
    if (!is_logged_in()) {
        $_SESSION['error_msg'] = "Please log in to complete your checkout.";
        header("Location: login.php");
        exit;
    }
    
    if (empty($cart_items)) {
        $checkout_error = "Your cart is empty.";
    } else {
        try {
            // Begin Transaction
            $pdo->beginTransaction();
            
            // 1. Insert into orders table
            $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_price, status) VALUES (?, ?, 'Pending')");
            $stmt->execute([$_SESSION['user_id'], $cart_total]);
            $order_id = $pdo->lastInsertId();
            
            // 2. Insert order items
            $item_stmt = $pdo->prepare("INSERT INTO order_items (order_id, menu_id, quantity, price) VALUES (?, ?, ?, ?)");
            foreach ($cart_items as $item) {
                $item_stmt->execute([
                    $order_id,
                    $item['id'],
                    $item['quantity'],
                    $item['price']
                ]);
            }
            
            // Commit database transaction
            $pdo->commit();
            
            // Reset cart
            unset($_SESSION['cart']);
            
            // Set session variable for immediate tracking page lookup
            $_SESSION['last_order_id'] = $order_id;
            
            header("Location: track_order.php?order_id=" . $order_id);
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log("Checkout Transaction Failure: " . $e->getMessage());
            $checkout_error = "An error occurred while placing your order. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Cart | CraveBites</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom Theme Styles -->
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
                    <li class="nav-item"><a class="nav-link" href="index.php">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#menu-catalog">Menu</a></li>
                    <li class="nav-item"><a class="nav-link" href="index.php#contact-footer">Contact</a></li>
                    <?php if (is_logged_in()): ?>
                        <li class="nav-item"><a class="nav-link" href="track_order.php">Track Order</a></li>
                    <?php endif; ?>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <a href="cart.php" class="nav-link position-relative py-2 active">
                        <i class="fas fa-shopping-basket fa-lg text-warning"></i>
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

    <!-- Shopping Cart container -->
    <main class="container py-5" style="margin-top: 100px;">
        <div class="section-title">
            <h2>Your Shopping Basket</h2>
        </div>

        <?php if (!empty($checkout_error)): ?>
            <div class="alert alert-danger border-0 rounded-3 shadow-sm py-3 mb-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($checkout_error); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($cart_items)): ?>
            <!-- Empty Cart Layout -->
            <div class="text-center py-5">
                <i class="fas fa-shopping-basket fa-5x text-muted mb-4 opacity-50"></i>
                <h3 class="mb-3">Your Basket is Empty</h3>
                <p class="text-muted mb-4">You haven't added any delicacies to your basket yet.</p>
                <a href="index.php" class="btn btn-primary-custom">
                    <i class="fas fa-arrow-left me-2"></i> Explore Menu
                </a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                <!-- Cart Items List -->
                <div class="col-lg-8">
                    <div class="cart-card">
                        <h4 class="mb-4">Selected Food Items</h4>
                        
                        <?php foreach ($cart_items as $item): ?>
                            <div class="cart-item d-flex align-items-center justify-content-between flex-wrap gap-3" id="cart-row-<?php echo $item['id']; ?>">
                                <div class="d-flex align-items-center gap-3">
                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>">
                                    <div>
                                        <h5 class="mb-1 fw-bold"><?php echo htmlspecialchars($item['item_name']); ?></h5>
                                        <span class="badge bg-secondary mb-1"><?php echo htmlspecialchars($item['category']); ?></span> 





                                        <!-- $ to RS. -->
                                        <!-- $ to RS. -->
                                        <div class="text-warning fw-bold">$<?php echo number_format($item['price'], 2); ?></div>
                                    </div>
                                </div>
                                
                                <div class="d-flex align-items-center gap-4">
                                    <!-- Quantity Adjustment Controls -->
                                    <div class="d-flex align-items-center gap-2">
                                        <button class="btn btn-sm btn-outline-secondary rounded-circle" onclick="updateCartQuantity(<?php echo $item['id']; ?>, -1)" aria-label="Decrease quantity">
                                            <i class="fas fa-minus"></i>
                                        </button>
                                        <input type="text" id="qty-<?php echo $item['id']; ?>" class="qty-input" value="<?php echo $item['quantity']; ?>" readonly>
                                        <button class="btn btn-sm btn-outline-secondary rounded-circle" onclick="updateCartQuantity(<?php echo $item['id']; ?>, 1)" aria-label="Increase quantity">
                                            <i class="fas fa-plus"></i>
                                        </button>
                                    </div>
                                    
                                    <!-- Item Subtotal -->
                                    <div class="fw-bold fs-5 text-light" id="subtotal-<?php echo $item['id']; ?>" style="min-width: 80px; text-align: right;">


                                        <!-- $ to RS. -->
                                        <!-- $ to RS. -->
                                         $<?php echo number_format($item['subtotal'], 2); ?>
                                    </div>
                                    
                                    <!-- Remove Action Button -->
                                    <button class="btn-remove" onclick="removeFromCart(<?php echo $item['id']; ?>)" title="Remove item" aria-label="Remove <?php echo htmlspecialchars($item['item_name']); ?>">
                                        <i class="far fa-trash-can"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Order Checkout Summary Panel -->
                <div class="col-lg-4">
                    <div class="cart-card">
                        <h4 class="mb-4">Order Summary</h4>
                        
                        <div class="d-flex justify-content-between mb-3 pb-3 border-bottom border-secondary">
                            <span class="text-muted">Total Food Count</span>
                            <span class="fw-bold" id="summary-qty-count"><?php echo $cart_count; ?> items</span>
                        </div>
                        
                        <div class="d-flex justify-content-between mb-4">
                            <span class="fs-5 text-muted">Grand Total</span>
                            <!-- $ to RS. -->
                            <!-- $ to RS. -->
                            <span class="fs-4 fw-extrabold text-warning" id="cart-total">RS.<?php echo number_format($cart_total, 2); ?></span>
                        </div>
                        
                        <?php if (is_logged_in()): ?>
                            <form action="cart.php" method="POST">
                                <input type="hidden" name="action" value="checkout">
                                <button type="submit" class="btn btn-primary-custom w-100 py-3">
                                    Place Order Now <i class="fas fa-cash-register ms-2"></i>
                                </button>
                            </form>
                        <?php else: ?>
                            <div class="alert alert-warning border-0 rounded-3 text-center mb-3">
                                <i class="fas fa-info-circle me-1"></i> You must be signed in to checkout.
                            </div>
                            <a href="login.php" class="btn btn-primary-custom w-100 py-3">
                                Log In to Checkout <i class="fas fa-arrow-right ms-2"></i>
                            </a>
                        <?php endif; ?>
                        
                        <a href="index.php" class="btn btn-outline-custom w-100 py-3 mt-3">
                            <i class="fas fa-plus me-1"></i> Add More Items
                        </a>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </main>

    <!-- Footer -->
    <footer class="text-center mt-auto">
        <div class="container">
            <p class="text-muted small mb-0">&copy; <?php echo date('Y'); ?> CraveBites Online Food Ordering System. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle & script -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="js/script.js"></script>
</body>
</html>
