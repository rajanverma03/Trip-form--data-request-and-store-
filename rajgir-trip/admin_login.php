<?php
session_start();

// If already logged in, go directly to the registrations page
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: view_registrations.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Default admin credentials (change these before deploying!)
// To generate a new password hash, run:
//   php -r "echo password_hash('your_new_password', PASSWORD_DEFAULT) . PHP_EOL;"
$admin_username = 'admin';
$admin_password_hash = '$2y$12$1F2.23NJSENXaKji..Z6Z.rgSpTH3bRaZmJfBZgOb2AZBHs5ZTFum'; // admin123

$error_message = '';
$max_attempts = 5;
$lockout_seconds = 300; // 5 minutes

if (!isset($_SESSION['login_attempts'])) {
    $_SESSION['login_attempts'] = 0;
    $_SESSION['login_lock_until'] = 0;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $now = time();

    if ($now < $_SESSION['login_lock_until']) {
        $wait = $_SESSION['login_lock_until'] - $now;
        $error_message = "Too many failed attempts. Please wait {$wait} seconds and try again.";
    } elseif (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $error_message = 'Invalid security token. Please refresh and try again.';
    } else {
        $username = trim($_POST['username'] ?? '');
        $password = $_POST['password'] ?? '';

        if ($username === $admin_username && password_verify($password, $admin_password_hash)) {
            session_regenerate_id(true);
            $_SESSION['login_attempts'] = 0;
            $_SESSION['login_lock_until'] = 0;
            $_SESSION['admin_logged_in'] = true;
            $_SESSION['admin_username'] = $username;
            header('Location: view_registrations.php');
            exit;
        } else {
            $_SESSION['login_attempts']++;
            if ($_SESSION['login_attempts'] >= $max_attempts) {
                $_SESSION['login_lock_until'] = $now + $lockout_seconds;
                $_SESSION['login_attempts'] = 0;
                $error_message = 'Too many failed attempts. Login locked for 5 minutes.';
            } else {
                $remaining = $max_attempts - $_SESSION['login_attempts'];
                $error_message = "Invalid username or password. ({$remaining} attempts remaining)";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Login | S.P. Jain College Rajgir Trip</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <header class="header">
            <span class="badge">S.P. Jain College</span>
            <h1>Admin Login</h1>
            <p>Sign in to view Rajgir trip registrations.</p>
        </header>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="admin_login.php" method="POST" class="trip-form" autocomplete="off">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label for="username">Username <span class="required">*</span></label>
                <input type="text" name="username" id="username" placeholder="Enter admin username" required>
            </div>

            <div class="form-group">
                <label for="password">Password <span class="required">*</span></label>
                <input type="password" name="password" id="password" placeholder="Enter admin password" required>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Login</button>
            </div>
        </form>

        <footer class="footer">
            <a href="index.php">&larr; Back to Registration Form</a>
        </footer>
    </main>
</body>
</html>
