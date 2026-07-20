<?php
require_once 'auth.php';

// Redirect if already logged in
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $confirm_password = $_POST['confirm_password'] ?? '';
    $phone = $_POST['phone'] ?? '';
    
    if ($password !== $confirm_password) {
        $error = "Passwords do not match.";
    } else {
        $res = register_user($pdo, $username, $email, $password, $phone);
        if ($res === true) {
            $_SESSION['success_msg'] = "Registration successful! You can now log in.";
            header("Location: login.php");
            exit;
        } else {
            $error = $res;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register | CraveBites</title>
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
                </ul>
                <div class="d-flex align-items-center gap-3">
                    <a href="login.php" class="btn btn-outline-custom">Login</a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Registration Card Form Wrapper -->
    <div class="container" style="margin-top: 100px; margin-bottom: 50px;">
        <div class="auth-container">
            <div class="auth-card">
                <h2>Join CraveBites</h2>
                <p class="text-center text-muted mb-4">Create your account to order gourmet food instantly.</p>
                
                <?php if (!empty($error)): ?>
                    <div class="alert alert-danger border-0 rounded-3 shadow-sm py-3" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i> <?php echo htmlspecialchars($error); ?>
                    </div>
                <?php endif; ?>

                <form action="register.php" method="POST" onsubmit="return validateRegisterForm(event)">
                    
                    <div class="mb-3">
                        <label for="username" class="form-label">Username</label>
                        <input type="text" name="username" id="username" class="form-control" placeholder="e.g. foodlover1" required value="<?php echo htmlspecialchars($_POST['username'] ?? ''); ?>">
                        <div class="invalid-feedback">Username must be at least 3 characters.</div>
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label">Email Address</label>
                        <input type="email" name="email" id="email" class="form-control" placeholder="name@example.com" required value="<?php echo htmlspecialchars($_POST['email'] ?? ''); ?>">
                        <div class="invalid-feedback">Please enter a valid email address.</div>
                    </div>

                    <div class="mb-3">
                        <label for="phone" class="form-label">Phone Number</label>
                        <input type="tel" name="phone" id="phone" class="form-control" placeholder="e.g. 123-456-7890" required value="<?php echo htmlspecialchars($_POST['phone'] ?? ''); ?>">
                        <div class="invalid-feedback">Please enter a valid 10+ digit phone number.</div>
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label">Password</label>
                        <input type="password" name="password" id="password" class="form-control" placeholder="Minimum 6 characters" required>
                        <div class="invalid-feedback">Password must be at least 6 characters.</div>
                    </div>

                    <div class="mb-4">
                        <label for="confirm_password" class="form-label">Confirm Password</label>
                        <input type="password" name="confirm_password" id="confirm_password" class="form-control" placeholder="Retype password" required>
                        <div class="invalid-feedback">Passwords do not match.</div>
                    </div>

                    <button type="submit" class="btn btn-primary-custom w-100 py-3 mt-2">
                        Create Account <i class="fas fa-arrow-right ms-2"></i>
                    </button>
                </form>

                <div class="text-center mt-4">
                    <p class="mb-0 text-muted">Already have an account? <a href="login.php" class="text-warning text-decoration-none fw-bold">Sign In</a></p>
                </div>
            </div>
        </div>
    </div>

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
