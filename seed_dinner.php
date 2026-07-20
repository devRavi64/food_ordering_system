<?php
require_once 'config.php';

// Sample Dinner items – using unsplash placeholders
$dinner_items = [
    [
        'item_name' => 'Grilled Salmon',
        'price' => 15.99,
        'category' => 'Dinner',
        'image_url' => 'https://source.unsplash.com/featured/?salmon',
        'description' => 'Freshly grilled salmon with lemon butter sauce.'
    ],
    [
        'item_name' => 'Steak Frites',
        'price' => 18.49,
        'category' => 'Dinner',
        'image_url' => 'https://source.unsplash.com/featured/?steak',
        'description' => 'Juicy sirloin steak served with crispy french fries.'
    ],
    [
        'item_name' => 'Pasta Primavera',
        'price' => 12.75,
        'category' => 'Dinner',
        'image_url' => 'https://source.unsplash.com/featured/?pasta',
        'description' => 'Penne tossed with fresh vegetables and light garlic sauce.'
    ],
];

foreach ($dinner_items as $item) {
    $stmt = $pdo->prepare("INSERT INTO menu (item_name, price, category, image_url, description) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$item['item_name'], $item['price'], $item['category'], $item['image_url'], $item['description']]);
    echo "Inserted {$item['item_name']}\n";
}
?>
