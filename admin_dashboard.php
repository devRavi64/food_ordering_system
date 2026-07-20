<?php
require_once 'auth.php';

// Route guards - only admins allowed
require_admin();

$db_msg = '';
$db_error = '';

// -------------------------------------------------------------
// POST / GET Action Handlers
// -------------------------------------------------------------

// 1. Update Order Status
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_status') {
    $order_id = (int)($_POST['order_id'] ?? 0);
    $new_status = $_POST['status'] ?? '';
    
    $valid_statuses = ['Pending', 'Processing', 'Completed', 'Cancelled'];
    
    if ($order_id > 0 && in_array($new_status, $valid_statuses)) {
        try {
            $stmt = $pdo->prepare("UPDATE orders SET status = ? WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            $db_msg = "Order #{$order_id} status updated to '{$new_status}' successfully.";
        } catch (PDOException $e) {
            error_log("Order status update failure: " . $e->getMessage());
            $db_error = "Failed to update order status.";
        }
    } else {
        $db_error = "Invalid status update request.";
    }
}

// 2. Add Menu Item CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'add_menu') {
    $item_name = trim($_POST['item_name'] ?? '');
    $price = (float)($_POST['price'] ?? 0.0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    $image_path = '';
    if (!empty($_FILES['menu_image']['name'])) {
        $target_dir = "uploads/";
        $image_path = $target_dir . basename($_FILES["menu_image"]["name"]);
        move_uploaded_file($_FILES["menu_image"]["tmp_name"], $image_path);
    }
    
    if (empty($item_name) || $price <= 0 || empty($category) || empty($image_path) || empty($description)) {
        $db_error = "All menu fields are required and price must be greater than zero.";
    } else {
        try {
            $stmt = $pdo->prepare("INSERT INTO menu (item_name, price, category, image_url, description) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$item_name, $price, $category, $image_path, $description]);
            $db_msg = "New food item '{$item_name}' added to menu successfully.";
        } catch (PDOException $e) {
            error_log("Menu insert failure: " . $e->getMessage());
            $db_error = "Failed to add menu item.";
        }
    }
}

// 3. Edit Menu Item CRUD
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'edit_menu') {
    $item_id = (int)($_POST['item_id'] ?? 0);
    $item_name = trim($_POST['item_name'] ?? '');
    $price = (float)($_POST['price'] ?? 0.0);
    $category = trim($_POST['category'] ?? '');
    $description = trim($_POST['description'] ?? '');
    
    $image_query = "";
    $params = [$item_name, $price, $category, $description];
    
    if (!empty($_FILES['menu_image']['name'])) {
        $target_dir = "uploads/";
        $image_path = $target_dir . basename($_FILES["menu_image"]["name"]);
        move_uploaded_file($_FILES["menu_image"]["tmp_name"], $image_path);
        $image_query = ", image_url = ?";
        array_splice($params, 4, 0, $image_path);
    }
    
    if ($item_id <= 0 || empty($item_name) || $price <= 0 || empty($category) || empty($description)) {
        $db_error = "All menu fields are required and price must be greater than zero.";
    } else {
        try {
            $sql = "UPDATE menu SET item_name = ?, price = ?, category = ?, description = ?" . $image_query . " WHERE id = ?";
            $params[] = $item_id;
            $stmt = $pdo->prepare($sql);
            $stmt->execute($params);
            $db_msg = "Menu item '{$item_name}' updated successfully.";
            
            header("Location: admin_dashboard.php?tab=menu&msg=" . urlencode($db_msg));
            exit;
        } catch (PDOException $e) {
            error_log("Menu update failure: " . $e->getMessage());
            $db_error = "Failed to update menu item.";
        }
    }
}

// 4. Delete Menu Item CRUD
if (isset($_GET['delete_menu'])) {
    $delete_id = (int)$_GET['delete_menu'];
    if ($delete_id > 0) {
        try {
            $stmt = $pdo->prepare("DELETE FROM menu WHERE id = ?");
            $stmt->execute([$delete_id]);
            $db_msg = "Menu item removed successfully.";
            header("Location: admin_dashboard.php?tab=menu&msg=" . urlencode($db_msg));
            exit;
        } catch (PDOException $e) {
            error_log("Menu deletion failure: " . $e->getMessage());
            $db_error = "Failed to delete item. It may be linked to existing order items.";
        }
    }
}

// Check for redirection messages
if (isset($_GET['msg'])) {
    $db_msg = $_GET['msg'];
}

// Determine active tab
$active_tab = isset($_GET['tab']) ? $_GET['tab'] : 'orders';

// -------------------------------------------------------------
// Database queries for Dashboard
// -------------------------------------------------------------
try {
    // 1. Calculate Metrics
    // Total Revenue (Completed orders)
    $revenue_stmt = $pdo->query("SELECT SUM(total_price) FROM orders WHERE status = 'Completed'");
    $total_revenue = (float)$revenue_stmt->fetchColumn();
    
    // Total Orders Count
    $orders_count_stmt = $pdo->query("SELECT COUNT(*) FROM orders");
    $total_orders = (int)$orders_count_stmt->fetchColumn();
    
    // Pending Orders Count
    $pending_stmt = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'Pending'");
    $pending_orders = (int)$pending_stmt->fetchColumn();
    
    // Total Menu items
    $menu_count_stmt = $pdo->query("SELECT COUNT(*) FROM menu");
    $total_menu_items = (int)$menu_count_stmt->fetchColumn();

    // 2. Fetch Orders list with customer details
    $orders_stmt = $pdo->query("
        SELECT o.*, u.username, u.email, u.phone 
        FROM orders o 
        JOIN users u ON o.user_id = u.id 
        ORDER BY o.created_at DESC
    ");
    $orders = $orders_stmt->fetchAll();
    
    // Fetch all items grouped by order for nested display
    $order_details = [];
    if (!empty($orders)) {
        $detail_stmt = $pdo->query("
            SELECT oi.*, m.item_name, m.category 
            FROM order_items oi 
            JOIN menu m ON oi.menu_id = m.id
        ");
        $all_items = $detail_stmt->fetchAll();
        foreach ($all_items as $item) {
            $order_details[$item['order_id']][] = $item;
        }
    }

    // 3. Fetch Menu listing
    $menu_stmt = $pdo->query("SELECT * FROM menu ORDER BY category ASC, item_name ASC");
    $menu_list = $menu_stmt->fetchAll();

    // 4. Fetch details of item being edited (if any)
    $edit_item = null;
    if (isset($_GET['edit_menu'])) {
        $edit_id = (int)$_GET['edit_menu'];
        if ($edit_id > 0) {
            $edit_stmt = $pdo->prepare("SELECT * FROM menu WHERE id = ?");
            $edit_stmt->execute([$edit_id]);
            $edit_item = $edit_stmt->fetch();
        }
    }
} catch (PDOException $e) {
    error_log("Dashboard query failures: " . $e->getMessage());
    $total_revenue = 0.0;
    $total_orders = 0;
    $pending_orders = 0;
    $total_menu_items = 0;
    $orders = [];
    $menu_list = [];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | CraveBites</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- FontAwesome icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Custom Theme Styles -->
    <link rel="stylesheet" href="css/style.css?v=1.1">
    <style>
        /* Bulletproof form label visibility to override Bootstrap default text-muted */
        .cart-card label.text-muted, 
        .cart-card label {
            color: #b2bec3 !important; /* Brighter, readable light gray */
            font-weight: 500;
            display: inline-block;
            margin-bottom: 6px;
        }
    </style>
</head>
<body>


    <!-- Admin Panel Fixed Header -->
    <nav class="navbar navbar-expand-lg fixed-top navbar-dark bg-dark">
        <div class="container-fluid px-4">
            <a class="navbar-brand" href="admin_dashboard.php">Crave<span>Bites</span> <span class="badge bg-danger ms-2 fs-6">Admin Panel</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#adminNavbar">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse justify-content-end" id="adminNavbar">
                <span class="navbar-text text-light me-4">
                    <i class="fas fa-user-shield me-2 text-warning"></i> Logged in as: <strong><?php echo htmlspecialchars($_SESSION['admin_username']); ?></strong>
                </span>
                <div class="d-flex gap-2">
                    <a href="index.php" target="_blank" class="btn btn-outline-custom" style="padding: 5px 15px;"><i class="fas fa-eye me-1"></i> Storefront</a>
                    <a href="logout.php" class="btn btn-danger" style="padding: 5px 15px;"><i class="fas fa-sign-out-alt me-1"></i> Logout</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Main Workspace container -->
    <main class="container-fluid px-4" style="margin-top: 90px; margin-bottom: 50px;">
        
        <!-- Alerts display -->
        <?php if (!empty($db_msg)): ?>
            <div class="alert alert-success border-0 rounded-3 shadow-sm py-3 mb-4 alert-dismissible fade show" role="alert">
                <i class="fas fa-circle-check me-2"></i> <?php echo htmlspecialchars($db_msg); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>
        <?php if (!empty($db_error)): ?>
            <div class="alert alert-danger border-0 rounded-3 shadow-sm py-3 mb-4 alert-dismissible fade show" role="alert">
                <i class="fas fa-circle-exclamation me-2"></i> <?php echo htmlspecialchars($db_error); ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        <?php endif; ?>

        <!-- KPI Metrics Grid -->
        <div class="row g-3 mb-4">
            <div class="col-sm-6 col-md-3">
                <div class="card bg-dark border-secondary p-3 h-100 shadow-sm d-flex flex-row align-items-center gap-3">
                    <div class="bg-warning text-dark p-3 rounded-circle"><i class="fas fa-wallet fa-2x"></i></div>
                    <div>
                        <div class="text-muted small">Total Revenue</div>



                        <!-- $ to RS.-->
                         <!-- $ to RS.-->
                        <h3 class="fw-bold text-light mb-0">$<?php echo number_format($total_revenue, 2); ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-sm-6 col-md-3">
                <div class="card bg-dark border-secondary p-3 h-100 shadow-sm d-flex flex-row align-items-center gap-3">
                    <div class="bg-primary text-light p-3 rounded-circle"><i class="fas fa-clipboard-list fa-2x"></i></div>
                    <div>
                        <div class="text-muted small">Total Orders</div>
                        <h3 class="fw-bold text-light mb-0"><?php echo $total_orders; ?></h3>
                    </div>
                </div>
            </div>
            
            <div class="col-sm-6 col-md-3">
                <div class="card bg-dark border-secondary p-3 h-100 shadow-sm d-flex flex-row align-items-center gap-3">
                    <div class="bg-info text-dark p-3 rounded-circle"><i class="fas fa-clock fa-2x"></i></div>
                    <div>
                        <div class="text-muted small">Pending Orders</div>
                        <h3 class="fw-bold text-light mb-0"><?php echo $pending_orders; ?></h3>
                    </div>
                </div>
            </div>

            <div class="col-sm-6 col-md-3">
                <div class="card bg-dark border-secondary p-3 h-100 shadow-sm d-flex flex-row align-items-center gap-3">
                    <div class="bg-success text-light p-3 rounded-circle"><i class="fas fa-burger fa-2x"></i></div>
                    <div>
                        <div class="text-muted small">Menu Items</div>
                        <h3 class="fw-bold text-light mb-0"><?php echo $total_menu_items; ?></h3>
                    </div>
                </div>
            </div>
        </div>

        <!-- Navigation Tabs -->
        <ul class="nav nav-tabs border-secondary mb-4" id="adminTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <a class="nav-link bg-transparent border-0 text-light fw-bold py-3 px-4 <?php echo $active_tab === 'orders' ? 'active text-warning border-bottom border-warning border-3' : ''; ?>" 
                   href="admin_dashboard.php?tab=orders" role="tab"><i class="fas fa-cart-shopping me-2"></i> Orders Management</a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link bg-transparent border-0 text-light fw-bold py-3 px-4 <?php echo $active_tab === 'menu' ? 'active text-warning border-bottom border-warning border-3' : ''; ?>" 
                   href="admin_dashboard.php?tab=menu" role="tab"><i class="fas fa-list me-2"></i> Menu Catalog CRUD</a>
            </li>
        </ul>

        <!-- Tab content container -->
        <div class="tab-content">
            
            <!-- TAB 1: Orders List -->
            <div class="tab-pane fade <?php echo $active_tab === 'orders' ? 'show active' : ''; ?>" id="orders" role="tabpanel">
                <div class="table-responsive-custom shadow">
                    <table class="table table-custom align-middle">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer Details</th>
                                <th>Ordered Dishes & Quantities</th>
                                <th>Total Bill</th>
                                <th>Order Status</th>
                                <th>Order Date</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($orders)): ?>
                                <?php foreach ($orders as $ord): ?>
                                    <tr>
                                        <td class="fw-bold text-light">#<?php echo $ord['id']; ?></td>
                                        <td>
                                            <div class="text-light fw-semibold"><?php echo htmlspecialchars($ord['username']); ?></div>
                                            <div class="small text-muted"><i class="far fa-envelope me-1"></i><?php echo htmlspecialchars($ord['email']); ?></div>
                                            <div class="small text-muted"><i class="fas fa-phone me-1"></i><?php echo htmlspecialchars($ord['phone']); ?></div>
                                        </td>
                                        <td>
                                            <ul class="list-unstyled mb-0 small text-light">
                                                <?php 
                                                $oid = $ord['id'];
                                                if (isset($order_details[$oid])) {
                                                    foreach ($order_details[$oid] as $itm) {
                                                        echo "<li><i class='fas fa-utensils text-warning me-2'></i>" . htmlspecialchars($itm['item_name']) . " <strong>x" . $itm['quantity'] . "</strong></li>";
                                                    }
                                                } else {
                                                    echo "<li class='text-muted'>No items</li>";
                                                }
                                                ?>
                                            </ul>
                                        </td>








                                        
                                        <!-- $ to Rs.-->
                                         <!-- $ to RS.-->
                                        <td class="fw-bold text-warning fs-5">$<?php echo number_format($ord['total_price'], 2); ?></td>
                                        <td>
                                            <!-- Dynamic Dropdown Form for Updating Status -->
                                            <form action="admin_dashboard.php" method="POST" class="d-inline-flex gap-2">
                                                <input type="hidden" name="action" value="update_status">
                                                <input type="hidden" name="order_id" value="<?php echo $ord['id']; ?>">
                                                
                                                <select name="status" class="form-select form-select-sm bg-dark text-light border-secondary rounded-pill" onchange="this.form.submit()" aria-label="Change status">
                                                    <option value="Pending" <?php echo $ord['status'] === 'Pending' ? 'selected' : ''; ?>>Pending</option>
                                                    <option value="Processing" <?php echo $ord['status'] === 'Processing' ? 'selected' : ''; ?>>Processing</option>
                                                    <option value="Completed" <?php echo $ord['status'] === 'Completed' ? 'selected' : ''; ?>>Completed</option>
                                                    <option value="Cancelled" <?php echo $ord['status'] === 'Cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                                                </select>
                                            </form>
                                        </td>
                                        <td class="small"><?php echo date('M d, Y h:i A', strtotime($ord['created_at'])); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="6" class="text-center py-5 text-muted">
                                        <i class="fas fa-receipt fa-3x mb-3"></i>
                                        <div>No incoming orders in database yet.</div>
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: Menu CRUD -->
            <div class="tab-pane fade <?php echo $active_tab === 'menu' ? 'show active' : ''; ?>" id="menu" role="tabpanel">
                <div class="row g-4">
                    
                    <!-- Left CRUD Form Panel (Add / Edit Item) -->
                    <div class="col-lg-4">
                        <div class="cart-card">
                            <h4 class="mb-4">
                                <?php echo $edit_item ? 'Edit Menu Item' : 'Add New Menu Item'; ?>
                            </h4>
                            
                            <form action="admin_dashboard.php" method="POST" enctype="multipart/form-data">
                                <input type="hidden" name="action" value="<?php echo $edit_item ? 'edit_menu' : 'add_menu'; ?>">
                                <?php if ($edit_item): ?>
                                    <input type="hidden" name="item_id" value="<?php echo $edit_item['id']; ?>">
                                <?php endif; ?>
                                
                                <div class="mb-3">
                                    <label class="form-label text-muted">Food Dish Name</label>
                                    <input type="text" name="item_name" class="form-control bg-dark text-light border-secondary" required placeholder="e.g. Classic Cheeseburger" value="<?php echo $edit_item ? htmlspecialchars($edit_item['item_name']) : ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted">Price ($)</label>
                                    <input type="number" step="0.01" name="price" class="form-control bg-dark text-light border-secondary" required placeholder="e.g. 10.99" value="<?php echo $edit_item ? htmlspecialchars($edit_item['price']) : ''; ?>">
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted">Category</label>
                                    <select name="category" class="form-select bg-dark text-light border-secondary" required>
                                        <option value="">Select Category</option>
                                        <option value="Breakfast" <?php echo ($edit_item && $edit_item['category'] === 'Breakfast') ? 'selected' : ''; ?>>Breakfast</option>
                                        <option value="Lunch" <?php echo ($edit_item && $edit_item['category'] === 'Lunch') ? 'selected' : ''; ?>>Lunch</option>
                                        <option value="Dinner" <?php echo ($edit_item && $edit_item['category'] === 'Dinner') ? 'selected' : ''; ?>>Dinner</option>
                                        <option value="Desserts" <?php echo ($edit_item && $edit_item['category'] === 'Desserts') ? 'selected' : ''; ?>>Desserts</option>
                                    </select>
                                </div>

                                <div class="mb-3">
                                    <label class="form-label text-muted">Image Upload</label>
                                    <input type="file" name="menu_image" class="form-control bg-dark text-light border-secondary" <?php echo $edit_item ? '' : 'required'; ?>>
                                </div>

                                <div class="mb-4">
                                    <label class="form-label text-muted">Description</label>
                                    <textarea name="description" rows="3" class="form-control bg-dark text-light border-secondary" required placeholder="Describe ingredients, taste..." style="resize: none;"><?php echo $edit_item ? htmlspecialchars($edit_item['description']) : ''; ?></textarea>
                                </div>

                                <button type="submit" class="btn btn-primary-custom w-100 py-3">
                                    <?php echo $edit_item ? 'Update Menu Item' : 'Create Menu Item'; ?>
                                </button>
                                
                                <?php if ($edit_item): ?>
                                    <a href="admin_dashboard.php?tab=menu" class="btn btn-outline-custom w-100 py-3 mt-2">Cancel Edit</a>
                                <?php endif; ?>
                            </form>
                        </div>
                    </div>

                    <!-- Right Listing Table Panel (Read / Delete) -->
                    <div class="col-lg-8">
                        <div class="table-responsive-custom shadow">
                            <table class="table table-custom align-middle">
                                <thead>
                                    <tr>
                                        <th>Dish</th>
                                        <th>Category</th>
                                        <th>Price</th>
                                        <th>Description</th>
                                        <th class="text-center">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php if (!empty($menu_list)): ?>
                                        <?php foreach ($menu_list as $item): ?>
                                            <tr>
                                                <td>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <img src="<?php echo htmlspecialchars($item['image_url']); ?>" alt="<?php echo htmlspecialchars($item['item_name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 8px;">
                                                        <div class="fw-bold text-light"><?php echo htmlspecialchars($item['item_name']); ?></div>
                                                    </div>
                                                </td>
                                                <td>
                                                    <span class="badge bg-secondary"><?php echo htmlspecialchars($item['category']); ?></span>
                                                </td>








                                                <!-- $ to Rs.-->
                                                 <!-- $ to Rs-->
                                                <td class="fw-bold text-warning">$<?php echo number_format($item['price'], 2); ?></td>
                                                <td class="small text-muted" style="max-width: 250px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                                                    <?php echo htmlspecialchars($item['description']); ?>
                                                </td>
                                                <td>
                                                    <div class="d-flex justify-content-center gap-2">
                                                        <a href="admin_dashboard.php?tab=menu&edit_menu=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-warning rounded-pill px-3" title="Edit item"><i class="far fa-edit"></i> Edit</a>
                                                        <a href="admin_dashboard.php?tab=menu&delete_menu=<?php echo $item['id']; ?>" class="btn btn-sm btn-outline-danger rounded-pill px-3" onclick="return confirm('Are you sure you want to delete this food item? This will also remove it from order histories.')" title="Delete item"><i class="far fa-trash-can"></i> Delete</a>
                                                    </div>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    <?php else: ?>
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="fas fa-burger fa-3x mb-3"></i>
                                                <div>No menu items exist in database. Add one above.</div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </main>

    <!-- Footer -->
    <footer class="text-center mt-auto">
        <div class="container">
            <p class="text-muted small mb-0">&copy; <?php echo date('Y'); ?> CraveBites Administration Dashboard. All rights reserved.</p>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
