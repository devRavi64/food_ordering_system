<?php
require_once 'auth.php';

// If already logged in as admin → admin dashboard
if (is_admin_logged_in()) {
    header("Location: admin_dashboard.php");
    exit;
}
// If already logged in as customer → home
if (is_logged_in()) {
    header("Location: index.php");
    exit;
}

$error   = '';
$success = '';

// Carry over any flash messages
if (isset($_SESSION['success_msg'])) { $success = $_SESSION['success_msg']; unset($_SESSION['success_msg']); }
if (isset($_SESSION['error_msg']))   { $error   = $_SESSION['error_msg'];   unset($_SESSION['error_msg']);   }

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $identifier = trim($_POST['identifier'] ?? '');
    $password   = $_POST['password'] ?? '';

    $result = unified_login($pdo, $identifier, $password);

    if ($result === 'admin') {
        header("Location: admin_dashboard.php");
        exit;
    } elseif ($result === 'user') {
        // Smart redirect: go to cart if items are waiting, otherwise home
        header(!empty($_SESSION['cart']) ? "Location: cart.php" : "Location: index.php");
        exit;
    } else {
        $error = $result; // error string returned by unified_login()
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login | CraveBites</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="css/style.css?v=1.1">
    <style>
        /* Role indicator badges on the card */
        .role-badge {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 6px 16px;
            border-radius: 50px;
            font-size: .82rem;
            font-weight: 600;
            border: 1px solid var(--border-color);
            background: rgba(255,255,255,.04);
            color: var(--text-muted);
            transition: all .3s;
        }
        .role-badge .dot {
            width: 8px; height: 8px;
            border-radius: 50%;
        }
        .dot-admin  { background: #e74c3c; }
        .dot-user   { background: #2ecc71; }
        /* Subtle hint text that fades in when the field is focused */
        .hint-box {
            font-size: .8rem;
            color: var(--text-muted);
            text-align: center;
            margin-top: 6px;
            min-height: 1.2rem;
        }
    </style>
</head>
<body>

<!-- Navbar -->
<nav class="navbar navbar-expand-lg fixed-top navbar-dark">
    <div class="container">
        <a class="navbar-brand" href="index.php">Crave<span>Bites</span></a>
        <div class="d-flex align-items-center gap-3">
            <a href="register.php" class="btn btn-outline-custom">Create Account</a>
        </div>
    </div>
</nav>

<!-- Unified Login Card -->
<div class="container" style="margin-top:120px; margin-bottom:60px;">
    <div class="auth-container">
        <div class="auth-card">

            <!-- Header -->
            <div class="text-center mb-4">
                <h2 class="mb-2">Welcome to CraveBites</h2>
                <p class="text-muted mb-3">One login for everyone — we'll take you to the right place.</p>

                <!-- Role badges (decorative, not selectable) -->
                <div class="d-flex justify-content-center gap-2">
                    <span class="role-badge">
                        <span class="dot dot-user"></span> Customer
                    </span>
                    <span class="role-badge">
                        <span class="dot dot-admin"></span> Admin
                    </span>
                </div>
            </div>

            <!-- Flash messages -->
            <?php if (!empty($success)): ?>
                <div class="alert alert-success border-0 rounded-3 py-3 mb-4" role="alert">
                    <i class="fas fa-circle-check me-2"></i><?php echo htmlspecialchars($success); ?>
                </div>
            <?php endif; ?>
            <?php if (!empty($error)): ?>
                <div class="alert alert-danger border-0 rounded-3 py-3 mb-4" role="alert">
                    <i class="fas fa-circle-exclamation me-2"></i><?php echo htmlspecialchars($error); ?>
                </div>
            <?php endif; ?>

            <!-- Form -->
            <form action="login.php" method="POST" id="loginForm" novalidate>

                <div class="mb-3">
                    <label for="identifier" class="form-label">
                        <i class="fas fa-user me-1 text-warning"></i> Username or Email
                    </label>
                    <input
                        type="text"
                        name="identifier"
                        id="identifier"
                        class="form-control"
                        placeholder="admin  /  your@email.com"
                        required
                        autocomplete="username"
                        value="<?php echo htmlspecialchars($_POST['identifier'] ?? ''); ?>"
                    >
                    <div class="hint-box" id="hintBox"></div>
                    <div class="invalid-feedback">Please enter your username or email.</div>
                </div>

                <div class="mb-4">
                    <label for="password" class="form-label">
                        <i class="fas fa-lock me-1 text-warning"></i> Password
                    </label>
                    <div class="input-group">
                        <input
                            type="password"
                            name="password"
                            id="password"
                            class="form-control"
                            placeholder="Enter your password"
                            required
                            autocomplete="current-password"
                            style="border-radius: 10px 0 0 10px;"
                        >
                        <button
                            type="button"
                            class="btn btn-outline-secondary"
                            id="togglePwd"
                            tabindex="-1"
                            title="Show / hide password"
                            style="border-radius: 0 10px 10px 0; border-color: var(--border-color); color: var(--text-muted);"
                        ><i class="fas fa-eye" id="eyeIcon"></i></button>
                    </div>
                    <div class="invalid-feedback">Please enter your password.</div>
                </div>

                <button type="submit" class="btn btn-primary-custom w-100 py-3" id="submitBtn">
                    Sign In &nbsp;<i class="fas fa-arrow-right-to-bracket"></i>
                </button>
            </form>

            <div class="text-center mt-4">
                <p class="mb-0 text-muted">
                    New here? <a href="register.php" class="text-warning text-decoration-none fw-bold">Create an account</a>
                </p>
            </div>

        </div><!-- /.auth-card -->
    </div><!-- /.auth-container -->
</div>

<!-- Footer -->
<footer class="text-center mt-auto">
    <div class="container">
        <p class="text-muted small mb-0">&copy; <?php echo date('Y'); ?> CraveBites Online Food Ordering System.</p>
    </div>
</footer>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Password show / hide toggle
document.getElementById('togglePwd').addEventListener('click', function () {
    const pwd  = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (pwd.type === 'password') {
        pwd.type = 'text';
        icon.classList.replace('fa-eye', 'fa-eye-slash');
    } else {
        pwd.type = 'password';
        icon.classList.replace('fa-eye-slash', 'fa-eye');
    }
});

// Subtle hint while typing
const identifierInput = document.getElementById('identifier');
const hintBox = document.getElementById('hintBox');
identifierInput.addEventListener('input', function () {
    const val = this.value.trim();
    if (!val) { hintBox.textContent = ''; return; }
    if (val.includes('@')) {
        hintBox.innerHTML = '<i class="fas fa-user-circle me-1"></i> Looks like a customer email — we\'ll check!';
    } else {
        hintBox.innerHTML = '<i class="fas fa-shield-halved me-1"></i> Could be an admin username or customer username — we\'ll detect it.';
    }
});

// Basic client-side validation
document.getElementById('loginForm').addEventListener('submit', function (e) {
    const id  = document.getElementById('identifier');
    const pwd = document.getElementById('password');
    let valid = true;

    [id, pwd].forEach(el => el.classList.remove('is-invalid'));

    if (!id.value.trim())  { id.classList.add('is-invalid');  valid = false; }
    if (!pwd.value.trim()) { pwd.classList.add('is-invalid'); valid = false; }

    if (!valid) e.preventDefault();
});
</script>
</body>
</html>
