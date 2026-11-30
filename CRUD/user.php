<?php
declare(strict_types=1);

require_once 'connect.php';

$errors = [];
$success = false;
$name = '';
$email = '';
$phone = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Enter a name of no more than 100 characters.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors[] = 'Enter a valid email address.';
    }
    if (!preg_match('/^[0-9]{10}$/', $phone)) {
        $errors[] = 'Enter a valid 10-digit phone number.';
    }
    if (strlen($password) < 8) {
        $errors[] = 'Use a password with at least 8 characters.';
    }

    if ($errors === []) {
        try {
            // Backticks are required because two existing column names contain spaces or hyphens.
            $statement = $con->prepare(
                'INSERT INTO `crud` (`name`, `e-mail`, `phone no.`, `password`) VALUES (?, ?, ?, ?)'
            );
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            $statement->bind_param('ssss', $name, $email, $phone, $passwordHash);
            $statement->execute();
            $statement->close();
            $success = true;
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Your details could not be saved. Please try again.';
        }
    }
}
?>


<!doctype html>
<html lang="en">
  <head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <meta name="theme-color" content="#f6f7fb" />
    <title>Create account</title>
    <style>
      :root { color-scheme: light; --ink: #182230; --muted: #667085; --line: #dfe3eb; --accent: #155eef; --accent-dark: #004eeb; --surface: #ffffff; --page: #f5f7fb; }
      * { box-sizing: border-box; }
      body { min-width: 320px; margin: 0; color: var(--ink); background: var(--page); font-family: Inter, ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif; }
      .page { min-height: 100vh; display: grid; place-items: center; padding: 32px 20px; }
      .card { width: min(100%, 468px); padding: 40px; background: var(--surface); border: 1px solid #e7eaf0; border-radius: 20px; box-shadow: 0 18px 48px rgba(16, 24, 40, .08); }
      .brand { display: flex; align-items: center; gap: 10px; margin-bottom: 32px; font-size: .9rem; font-weight: 700; letter-spacing: .01em; }
      .brand-mark { display: grid; width: 30px; height: 30px; place-items: center; color: #fff; background: var(--accent); border-radius: 9px; font-size: 1rem; }
      h1 { margin: 0; font-size: 1.75rem; line-height: 1.2; letter-spacing: -.035em; }
      .intro { margin: 10px 0 28px; color: var(--muted); font-size: .94rem; line-height: 1.55; }
      .notice { margin: 0 0 22px; padding: 13px 14px; border-radius: 10px; font-size: .9rem; line-height: 1.45; }
      .notice-success { color: #05603a; background: #ecfdf3; border: 1px solid #abefc6; }
      .notice-error { color: #b42318; background: #fef3f2; border: 1px solid #fecdca; }
      .notice ul { padding-left: 18px; margin: 0; }
      .field { margin-top: 18px; }
      label { display: block; margin-bottom: 7px; color: #344054; font-size: .875rem; font-weight: 600; }
      input { width: 100%; height: 46px; padding: 0 13px; color: var(--ink); background: #fff; border: 1px solid var(--line); border-radius: 9px; outline: none; font: inherit; font-size: .94rem; transition: border-color .15s, box-shadow .15s; }
      input::placeholder { color: #98a2b3; }
      input:hover { border-color: #b8c0cf; }
      input:focus { border-color: var(--accent); box-shadow: 0 0 0 4px rgba(21, 94, 239, .12); }
      .hint { display: block; margin-top: 7px; color: var(--muted); font-size: .78rem; }
      button { width: 100%; height: 47px; margin-top: 28px; border: 0; border-radius: 9px; color: #fff; background: var(--accent); cursor: pointer; font: inherit; font-size: .94rem; font-weight: 650; transition: background .15s, transform .15s, box-shadow .15s; }
      button:hover { background: var(--accent-dark); box-shadow: 0 8px 16px rgba(21, 94, 239, .2); }
      button:active { transform: translateY(1px); }
      .footnote { margin: 22px 0 0; color: #98a2b3; font-size: .75rem; line-height: 1.45; text-align: center; }
      @media (max-width: 480px) { .page { padding: 16px; } .card { padding: 28px 22px; border-radius: 16px; } }
    </style>
  </head>
  <body>
    <main class="page">
      <section class="card" aria-labelledby="page-title">
        <div class="brand"><span class="brand-mark" aria-hidden="true">+</span> ACCOUNT PORTAL</div>
        <h1 id="page-title">Create your account</h1>
        <p class="intro">Enter your details below to get started. All fields are required.</p>

      <?php if ($success): ?>
        <div class="notice notice-success" role="status">Your account details have been saved successfully.</div>
      <?php endif; ?>
      <?php if ($errors !== []): ?>
        <div class="notice notice-error" role="alert">
          <ul>
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <form method="post">
        <div class="field">
          <label for="name">Name</label>
          <input
            type="text"
            placeholder="Your full name"
            id="name" name="name" autocomplete="name" required maxlength="100"
            value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>

        <div class="field">
          <label for="email">Email</label>
          <input
            type="email"
            placeholder="you@example.com"
            id="email" name="email" autocomplete="email" required maxlength="254"
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>
        
        <div class="field">
          <label for="phone">Phone number</label>
          <input
            type="tel"
            placeholder="10-digit mobile number"
            id="phone" name="phone" autocomplete="tel" required minlength="10" maxlength="10" pattern="[0-9]{10}"
            value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>
        
        <div class="field">
          <label for="password">Password</label>
          <input
            type="password"
            placeholder="Create a password"
            id="password" name="password" autocomplete="new-password" required minlength="8"
          >
          <span class="hint">Use at least 8 characters.</span>
        </div>
        <button type="submit" name="submit">Create account</button>
      </form>
      <p class="footnote">Your details are stored securely.</p>
      </section>
    </main>
  </body>
</html>
