<?php
header('Content-Type: application/json');
require_once 'auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit;
}

$menu_id = isset($_POST['menu_id']) ? (int)$_POST['menu_id'] : 0;
$quantity = isset($_POST['quantity']) ? (int)$_POST['quantity'] : 1;

if ($menu_id <= 0 || $quantity <= 0) {
    echo json_encode(['success' => false, 'message' => 'Invalid product parameters.']);
    exit;
}

try {
    // Validate if the menu item actually exists in the database
    $stmt = $pdo->prepare("SELECT id, item_name FROM menu WHERE id = ?");
    $stmt->execute([$menu_id]);
    $item = $stmt->fetch();
    
    if (!$item) {
        echo json_encode(['success' => false, 'message' => 'Menu item does not exist.']);
        exit;
    }
    
    // Initialize cart session if not yet initialized
    if (!isset($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    }
    
    // Add or update quantity
    if (isset($_SESSION['cart'][$menu_id])) {
        $_SESSION['cart'][$menu_id] += $quantity;
    } else {
        $_SESSION['cart'][$menu_id] = $quantity;
    }
    
    // Count total unique or sum items in cart
    $cart_count = array_sum($_SESSION['cart']);
    
    echo json_encode([
        'success' => true,
        'cart_count' => $cart_count,
        'message' => 'Item added successfully.'
    ]);
    exit;
} catch (PDOException $e) {
    error_log("Add to cart DB failure: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Server error occurred.']);
    exit;
}
?>
