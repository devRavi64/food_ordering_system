<?php
require_once 'auth.php';

// Route guards
require_login();

$user_id = $_SESSION['user_id'];
$order = null;
$order_items = [];
$all_orders = [];

try {
    // Fetch all orders for this user to allow switching between them
    $all_stmt = $pdo->prepare("SELECT id, total_price, status, created_at FROM orders WHERE user_id = ? ORDER BY created_at DESC");
    $all_stmt->execute([$user_id]);
    $all_orders = $all_stmt->fetchAll();
    
    // Determine which order to track
    $track_order_id = isset($_GET['order_id']) ? (int)$_GET['order_id'] : 0;
    
    if ($track_order_id <= 0 && isset($_SESSION['last_order_id'])) {
        $track_order_id = (int)$_SESSION['last_order_id'];
    }
    
    // If no order ID is specified or session is empty, pick the most recent order
    if ($track_order_id <= 0 && !empty($all_orders)) {
        $track_order_id = (int)$all_orders[0]['id'];
    }
    
    if ($track_order_id > 0) {
        // Fetch order details ensuring security (must belong to this customer)
        $order_stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
        $order_stmt->execute([$track_order_id, $user_id]);
        $order = $order_stmt->fetch();
        
        if ($order) {
            // Fetch order items with menu details
            $items_stmt = $pdo->prepare("
                SELECT oi.*, m.item_name, m.category, m.image_url 
                FROM order_items oi 
                JOIN menu m ON oi.menu_id = m.id 
                WHERE oi.order_id = ?
            ");
            $items_stmt->execute([$track_order_id]);
            $order_items = $items_stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log("Order tracking database error: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Track Order | CraveBites</title>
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
                    <li class="nav-item active"><a class="nav-link" href="track_order.php">Track Order</a></li>
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <a href="cart.php" class="nav-link position-relative py-2">
                        <i class="fas fa-shopping-basket fa-lg"></i>
                        <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger" id="cart-count">
                            <?php echo isset($_SESSION['cart']) ? array_sum($_SESSION['cart']) : 0; ?>
                        </span>
                    </a>
                    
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
                </div>
            </div>
        </div>
    </nav>

    <!-- Track Order Workspace -->
    <main class="container py-5" style="margin-top: 100px;">
        
        <?php if (!$order): ?>
            <!-- No Orders Found Layout -->
            <div class="text-center py-5">
                <i class="fas fa-receipt fa-5x text-muted mb-4 opacity-50"></i>
                <h3 class="mb-3">No Orders Found</h3>
                <p class="text-muted mb-4">You have not placed any orders yet.</p>
                <a href="index.php" class="btn btn-primary-custom">
                    Explore Menu & Order Now
                </a>
            </div>
        <?php else: ?>
            <div class="row g-4">
                
                <!-- Sidebar: Order History Switcher -->
                <div class="col-lg-4">
                    <div class="cart-card">
                        <h4 class="mb-4">Order History</h4>
                        <div class="list-group list-group-flush rounded-3 overflow-hidden">
                            <?php foreach ($all_orders as $o): ?>
                                <a href="track_order.php?order_id=<?php echo $o['id']; ?>" 
                                   class="list-group-item list-group-item-action bg-dark text-light border-secondary p-3 d-flex justify-content-between align-items-center <?php echo $o['id'] == $order['id'] ? 'border-start border-warning border-4 fw-bold' : ''; ?>">
                                    <div>
                                        <div class="mb-1 text-light">Order #<?php echo $o['id']; ?></div>
                                        <small class="text-muted"><?php echo date('M d, Y h:i A', strtotime($o['created_at'])); ?></small>
                                    </div>
                                    <span class="badge-custom badge-<?php echo strtolower($o['status']); ?>">
                                        <?php echo $o['status']; ?>
                                    </span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Main Section: Status Tracking Visualizer -->
                <div class="col-lg-8">
                    
                    <!-- Title and Refresh -->
                    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                        <div>
                            <h3 class="mb-1">Order Tracking #<?php echo $order['id']; ?></h3>
                            <p class="text-muted mb-0">Placed on <?php echo date('F d, Y \a\t h:i A', strtotime($order['created_at'])); ?></p>
                        </div>
                        <a href="track_order.php?order_id=<?php echo $order['id']; ?>" class="btn btn-outline-custom">
                            <i class="fas fa-rotate me-1"></i> Refresh Status
                        </a>
                    </div>

                    <!-- Timeline representation -->
                    <div class="timeline-card">
                        
                        <?php if ($order['status'] === 'Cancelled'): ?>
                            <!-- Cancelled Order Callout -->
                            <div class="text-center py-3">
                                <div class="text-danger mb-3"><i class="fas fa-ban fa-4x"></i></div>
                                <h4 class="text-danger">Order Cancelled</h4>
                                <p class="text-muted">This order was cancelled. Please explore the menu to make another order.</p>
                            </div>
                        <?php else: ?>
                            <!-- Standard order workflow -->
                            <h4 class="text-center mb-3">Estimated Status: <span class="text-warning"><?php echo htmlspecialchars($order['status']); ?></span></h4>
                            
                            <?php
                            // Set steps based on status
                            $status = $order['status'];
                            $pending_class = 'completed'; // Always completed if placed
                            $processing_class = '';
                            $completed_class = '';
                            
                            if ($status === 'Processing') {
                                $processing_class = 'active';
                            } elseif ($status === 'Completed') {
                                $processing_class = 'completed';
                                $completed_class = 'completed';
                            } else {
                                // Pending
                                $pending_class = 'active';
                            }
                            ?>
                            
                            <div class="timeline">
                                <div class="timeline-progress"></div>
                                
                                <div class="timeline-step <?php echo $pending_class; ?>">
                                    <div class="timeline-icon" data-bs-toggle="tooltip" title="We have received your order.">
                                        <i class="fas fa-receipt"></i>
                                    </div>
                                    <div class="timeline-text">Pending</div>
                                </div>
                                
                                <div class="timeline-step <?php echo $processing_class; ?>">
                                    <div class="timeline-icon" data-bs-toggle="tooltip" title="Chef is preparing your gourmet order.">
                                        <i class="fas fa-fire-burner"></i>
                                    </div>
                                    <div class="timeline-text">Processing</div>
                                </div>
                                
                                <div class="timeline-step <?php echo $completed_class; ?>">
                                    <div class="timeline-icon" data-bs-toggle="tooltip" title="Order is complete and delivered.">
                                        <i class="fas fa-truck-ramp-box"></i>
                                    </div>
                                    <div class="timeline-text">Completed</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>

                    <!-- Items list and Pricing card details -->
                     
                    <div class="cart-card mt-4">
                        <h4 class="mb-4">Order Details</h4>
                        
                        <div class="table-responsive">
                            <table class="table table-dark table-borderless align-middle">
                                <thead>
                                    <tr class="border-bottom border-secondary text-muted">
                                        <th>Dish</th>
                                        <th class="text-center">Price</th>
                                        <th class="text-center">Qty</th>
                                        <th class="text-end">Subtotal</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($order_items as $item): ?>
                                        <tr class="border-bottom border-secondary-subtle">
                                            <td>
                                                <div class="d-flex align-items-center gap-3">
                                                    <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                                    <div>
                                                        <div class="fw-bold text-light"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                                        <small class="text-muted"><?php echo htmlspecialchars($item['category']); ?></small>
                                                    </div>
                                                </div>
                                                
                                            </td>

                                            <!-- $ to RS-->
                                            <!-- $ to RS.-->
                                            <td class="text-center text-muted">$ <?php echo number_format($item['price'], 2); ?></td>
                                            <td class="text-center"><?php echo $item['quantity']; ?></td>
                                            <td class="text-end fw-bold text-warning">RS.<?php echo number_format($item['price'] * $item['quantity'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        
                        <div class="d-flex justify-content-between align-items-center mt-3 pt-3 border-top border-secondary">
                            <span class="fs-5 text-muted">Amount Paid</span>
                            
                            <!-- $ TO Rs.-->
                             <!-- $ to Rs.-->
                            <span class="fs-4 fw-bold text-warning">$<?php echo number_format($order['total_price'], 2); ?></span>
                        </div>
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
    <script src="js/script.js"></script>
</body>
</html>
