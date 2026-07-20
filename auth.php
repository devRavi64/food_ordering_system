<?php
// Start secure session if not already started
if (session_status() === PHP_SESSION_NONE) {
    // Enable session security cookies
    ini_set('session.cookie_httponly', 1);
    ini_set('session.use_only_cookies', 1);
    session_start();
}

// Sanitize cart session format (protect against old structure operand crashes)
if (isset($_SESSION['cart'])) {
    if (!is_array($_SESSION['cart'])) {
        $_SESSION['cart'] = [];
    } else {
        foreach ($_SESSION['cart'] as $key => $val) {
            if (!is_numeric($key) || !is_numeric($val)) {
                unset($_SESSION['cart'][$key]);
            } else {
                $_SESSION['cart'][$key] = (int)$val;
            }
        }
    }
}

require_once 'config.php';


/**
 * Checks if a customer is logged in
 */
function is_logged_in() {
    return isset($_SESSION['user_id']);
}

/**
 * Checks if an administrator is logged in
 */
function is_admin_logged_in() {
    return isset($_SESSION['admin_id']);
}

/**
 * Enforce login for customer-facing protected pages
 */
function require_login() {
    if (!is_logged_in()) {
        $_SESSION['error_msg'] = "You must be logged in to access that page.";
        header("Location: login.php");
        exit;
    }
}

/**
 * Enforce admin login for admin-facing protected pages
 */
function require_admin() {
    if (!is_admin_logged_in()) {
        header("Location: admin_login.php");
        exit;
    }
}

/**
 * Registers a new customer
 */
function register_user($pdo, $username, $email, $password, $phone) {
    // Basic sanitization
    $username = trim(htmlspecialchars($username));
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    $phone = trim(htmlspecialchars($phone));
    
    // Server-side validation
    if (empty($username) || empty($email) || empty($password) || empty($phone)) {
        return "All fields are required.";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return "Invalid email address.";
    }
    
    if (strlen($password) < 6) {
        return "Password must be at least 6 characters long.";
    }
    
    try {
        // Check if user already exists
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR username = ?");
        $stmt->execute([$email, $username]);
        if ($stmt->fetch()) {
            return "Username or email is already registered.";
        }
        
        // Hash password and insert
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, email, password, phone) VALUES (?, ?, ?, ?)");
        $stmt->execute([$username, $email, $hashed_password, $phone]);
        
        return true; // Registration successful
    } catch (PDOException $e) {
        error_log("Registration error: " . $e->getMessage());
        return "Registration failed. Please try again.";
    }
}

/**
 * Authenticates a customer
 */
function login_user($pdo, $email, $password) {
    $email = trim(filter_var($email, FILTER_SANITIZE_EMAIL));
    
    if (empty($email) || empty($password)) {
        return "All fields are required.";
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            // Regeneration to prevent session fixation
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email'] = $user['email'];
            $_SESSION['phone'] = $user['phone'];
            return true;
        }
        
        return "Incorrect email or password.";
    } catch (PDOException $e) {
        error_log("Login error: " . $e->getMessage());
        return "Login failed. Please try again.";
    }
}

/**
 * Authenticates an administrator
 */
function login_admin($pdo, $username_or_email, $password) {
    $username_or_email = trim($username_or_email);
    
    if (empty($username_or_email) || empty($password)) {
        return "All fields are required.";
    }
    
    try {
        // Check by username or email
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? OR email = ?");
        $stmt->execute([$username_or_email, $username_or_email]);
        $admin = $stmt->fetch();
        
        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_email'] = $admin['email'];
            return true;
        }
        
        return "Incorrect credentials.";
    } catch (PDOException $e) {
        error_log("Admin Login error: " . $e->getMessage());
        return "Login failed. Please try again.";
    }
}

/**
 * Unified login: checks admin table first, then users table.
 * Returns: 'admin' | 'user' on success, or an error string on failure.
 */
function unified_login($pdo, $identifier, $password) {
    $identifier = trim($identifier);

    if (empty($identifier) || empty($password)) {
        return 'All fields are required.';
    }

    try {
        // 1. Check admin table (by username OR email)
        $stmt = $pdo->prepare("SELECT * FROM admin WHERE username = ? OR email = ?");
        $stmt->execute([$identifier, $identifier]);
        $admin = $stmt->fetch();

        if ($admin && password_verify($password, $admin['password'])) {
            session_regenerate_id(true);
            $_SESSION['admin_id']       = $admin['id'];
            $_SESSION['admin_username'] = $admin['username'];
            $_SESSION['admin_email']    = $admin['email'];
            return 'admin';
        }

        // 2. Check users table (by email OR username)
        $stmt2 = $pdo->prepare("SELECT * FROM users WHERE email = ? OR username = ?");
        $stmt2->execute([$identifier, $identifier]);
        $user = $stmt2->fetch();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['email']    = $user['email'];
            $_SESSION['phone']    = $user['phone'];
            return 'user';
        }

        return 'Incorrect username/email or password.';
    } catch (PDOException $e) {
        error_log("Unified login error: " . $e->getMessage());
        return 'Login failed. Please try again.';
    }
}
?>
