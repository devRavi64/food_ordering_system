<?php
header('Content-Type: application/json');
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$menu_id = isset($_POST['menu_id']) ? (int)$_POST['menu_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 0;
$action = isset($_POST['action']) ? $_POST['action'] : '';

if ($menu_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product code.']);
    exit;
}

// Initialize cart if not set
if (!isset($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

try {
    if ($action === 'remove') {
        // Remove item from session
        if (isset($_SESSION['cart'][$menu_id])) {
            unset($_SESSION['cart'][$menu_id]);
        }
    } else {
        // Update item quantity
        if ($quantity <= 0) {
            echo json_encode(['success' => false, 'message' => 'Quantity must be at least 1.']);
            exit;
        }
        
        // Check if item exists
        $stmt = $pdo->prepare("SELECT id FROM menu WHERE id = ?");
        $stmt->execute([$menu_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Menu item not found.']);
            exit;
        }
        
        $_SESSION['cart'][$menu_id] = $quantity;
    }
    
    // Calculate new stats
    $cart_count = array_sum($_SESSION['cart']);
    $item_subtotal = 0.0;
    $cart_total = 0.0;
    
    if ($cart_count > 0) {
        // Get all menu item details present in the cart
        $placeholders = implode(',', array_fill(0, count($_SESSION['cart']), '?'));
        $stmt = $pdo->prepare("SELECT id, price FROM menu WHERE id IN ($placeholders)");
        $stmt->execute(array_keys($_SESSION['cart']));
        $products = $stmt->fetchAll();
        
        foreach ($products as $prod) {
            $pid = $prod['id'];
            $qty = (int)($_SESSION['cart'][$pid] ?? 0);
            $price = (float)$prod['price'];
            $sub = $price * $qty;
            $cart_total += $sub;
            
            if ($pid === $menu_id) {
                $item_subtotal = $sub;
            }
        }
    }
    
    echo json_encode([
        'success' => true,
        'cart_count' => $cart_count,
        'item_subtotal' => $item_subtotal,
        'cart_total' => $cart_total,
        'message' => 'Cart updated successfully.'
    ]);
    exit;
} catch (PDOException $e) {
    error_log("Update cart DB failure: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred.']);
    exit;
}
?>
