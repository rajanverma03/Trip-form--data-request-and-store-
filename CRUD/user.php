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
    <title>Create user</title>
    <link
      href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.9/dist/css/bootstrap.min.css"
      rel="stylesheet"
    />
  </head>
  <body>
    <div class="container my-5">
      <?php if ($success): ?>
        <div class="alert alert-success" role="status">Data inserted successfully.</div>
      <?php endif; ?>
      <?php if ($errors !== []): ?>
        <div class="alert alert-danger" role="alert">
          <ul class="mb-0">
            <?php foreach ($errors as $error): ?>
              <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
            <?php endforeach; ?>
          </ul>
        </div>
      <?php endif; ?>
      <form method="post">

        <div class="form-group">
          <label for="name">Name</label>
          <input
            type="text"
            class="form-control"
            placeholder="Enter your name"
            id="name" name="name" autocomplete="name" required maxlength="100"
            value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>

        <div class="form-group">
          <label for="email">Email</label>
          <input
            type="email"
            class="form-control"
            placeholder="Enter your Email"
            id="email" name="email" autocomplete="email" required maxlength="254"
            value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>
        
        <div class="form-group">
          <label for="phone">Phone number</label>
          <input
            type="tel"
            class="form-control"
            placeholder="Enter your Phone no."
            id="phone" name="phone" autocomplete="tel" required minlength="10" maxlength="10" pattern="[0-9]{10}"
            value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
          >
        </div>
        
        <div class="form-group">
          <label for="password">Password</label>
          <input
            type="password"
            class="form-control"
            placeholder="Enter your Password"
            id="password" name="password" autocomplete="new-password" required minlength="8"
          >
        </div>
        <button type="submit" class="btn btn-primary" name="submit">Submit</button>
      </form>
    </div>
  </body>
</html>
