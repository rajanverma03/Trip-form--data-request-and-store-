<?php
session_start();

// If already logged in, go directly to the registrations page
if (!empty($_SESSION['admin_logged_in'])) {
    header('Location: view_registrations.php');
    exit;
}

// Default admin credentials (change these before deploying!)
// To generate a new password hash, run:
//   php -r "echo password_hash('your_new_password', PASSWORD_DEFAULT) . PHP_EOL;"
$admin_username = 'admin';
$admin_password_hash = '$2y$12$1F2.23NJSENXaKji..Z6Z.rgSpTH3bRaZmJfBZgOb2AZBHs5ZTFum'; // admin123

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($username === $admin_username && password_verify($password, $admin_password_hash)) {
        session_regenerate_id(true);
        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_username'] = $username;
        header('Location: view_registrations.php');
        exit;
    } else {
        $error_message = 'Invalid username or password.';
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
