
<?php

// Initially, success message is hidden
$success = false;
$errors = [];
$name = '';
$age = '';
$email = '';
$phone = '';
$description = '';

// Process the form only after it has been submitted.
if ($_SERVER["REQUEST_METHOD"] === "POST") {

    // 4. Receive form data
    $name = trim($_POST['name'] ?? '');
    $age = filter_input(INPUT_POST, 'age', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 18, 'max_range' => 120],
    ]);
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if ($name === '' || mb_strlen($name) > 100) {
        $errors[] = 'Enter a name of no more than 100 characters.';
    }
    if ($age === false) {
        $errors[] = 'Enter an age between 18 and 120.';
    }
    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
        $errors[] = 'Enter a valid email address.';
    }
    if ($phone === '' || !preg_match('/^[0-9+() -]{7,25}$/', $phone)) {
        $errors[] = 'Enter a valid phone number.';
    }
    if (mb_strlen($description) > 1000) {
        $errors[] = 'Additional information must be 1,000 characters or fewer.';
    }

    if ($errors === []) {

        try {
            mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
            $con = new mysqli('localhost', 'root', '', 'Rajgir_Trip');
            $con->set_charset('utf8mb4');

            $sql = 'INSERT INTO `rajgir_participants`
                    (`name`, `age`, `e-mail`, `phone`, `description`, `date`)
                    VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP())';
            $stmt = $con->prepare($sql);
            $stmt->bind_param('sisss', $name, $age, $email, $phone, $description);
            $stmt->execute();
            $stmt->close();
            $con->close();
            $success = true;
        } catch (mysqli_sql_exception $exception) {
            error_log($exception->getMessage());
            $errors[] = 'Your response could not be saved. Please try again later.';
        }
    }
}

?>

<!-- __________________________________________ -->


<!doctype html>
<html lang="en">
  <head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>TRIP FORM</title>
    <link rel="stylesheet" href="index.css" />
  </head>
  <body>
        <!-- <img class="bg" src="sp-jain-college-sasaram-colleges.jpg" alt="sp. jain"> -->
        <div class="container">
            <h1>Welcome to S.P Jain College RAJGIR Trip</h1>
            <p>Please enter your details below to join this trip.</p>

            <?php if ($success): ?>

                <p class="success-message">
                    Your response has been submitted successfully!
                </p>

            <?php endif; ?>

            <?php if ($errors !== []): ?>
                <div class="error-message" role="alert">
                    <ul>
                        <?php foreach ($errors as $error): ?>
                            <li><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <form action="index.php" method="post">

                <label for="name">Name</label>
                <input
                    type="text"
                    id="name"
                    name="name"
                    placeholder="Enter your name"
                    required
                    maxlength="100"
                    autocomplete="name"
                    value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="age">Age</label>
                <input
                    type="number"
                    id="age"
                    name="age"
                    placeholder="Enter your age"
                    min="18"
                    max="120"
                    required
                    value="<?= htmlspecialchars((string) $age, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="email">Email</label>
                <input
                    type="email"
                    id="email"
                    name="email"
                    placeholder="Enter your e-mail"
                    required
                    maxlength="254"
                    autocomplete="email"
                    value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="phone">Phone number</label>
                <input
                    type="tel"
                    id="phone"
                    name="phone"
                    placeholder="Enter your phone number"
                    required
                    maxlength="25"
                    autocomplete="tel"
                    value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
                >

                <label for="description">Additional information</label>
                <textarea
                    id="description"
                    name="description"
                    placeholder="Enter any other information"
                    rows="5"
                    maxlength="1000"
                ><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></textarea>

                <button class="btn" type="submit">Submit</button>

            </form>
        </div>
    
    </body>
</html>

