<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', ''); // Default password for XAMPP MySQL is empty
define('DB_NAME', 'food_ordering_system');

try {
    // Initialize PDO connection
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];
    
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // Secure connection handling: prevent leaking raw DB credentials but give descriptive debug info
    error_log("Database connection failure: " . $e->getMessage());
    die("<h3>Database Connection Error</h3><p>We are experiencing database connectivity issues. Please ensure MySQL is running in XAMPP and the database is imported.</p>");
}
?>
