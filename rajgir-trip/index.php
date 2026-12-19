<?php
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Database configuration (update these if your MySQL credentials differ)
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rajgir_trip';

$insert_success = isset($_GET['success']) && $_GET['success'] === '1';
$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $error_message = 'Invalid security token. Please refresh the page and try again.';
    } else {
        // Retrieve and trim form inputs
        $full_name   = trim($_POST['full_name'] ?? '');
        $age         = trim($_POST['age'] ?? '');
        $gender      = trim($_POST['gender'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $department  = trim($_POST['department'] ?? '');
        $roll_number = trim($_POST['roll_number'] ?? '');
        $other_info  = trim($_POST['other_info'] ?? '');

        // Basic server-side validation
        if ($full_name === '' || $age === '' || $gender === '' || $email === '' || $phone === '' || $department === '' || $roll_number === '') {
            $error_message = 'Please fill in all required fields.';
        } elseif (!in_array($gender, ['Male', 'Female', 'Other'], true)) {
            $error_message = 'Please select a valid gender.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } elseif (!ctype_digit($age) || (int)$age < 15 || (int)$age > 100) {
            $error_message = 'Please enter a valid age between 15 and 100.';
        } else {
            $age_int = (int)$age;

            // Connect to MySQL
            $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);

            if ($conn->connect_error) {
                $error_message = 'Database connection failed: ' . $conn->connect_error;
            } else {
                // Prevent duplicate roll number or email
                $dup = $conn->prepare("SELECT id FROM trip_registrations WHERE roll_number = ? OR LOWER(email) = LOWER(?) LIMIT 1");
                $is_duplicate = false;
                if ($dup) {
                    $dup->bind_param('ss', $roll_number, $email);
                    $dup->execute();
                    $dup->store_result();
                    $is_duplicate = $dup->num_rows > 0;
                    $dup->close();
                }

                if ($is_duplicate) {
                    $error_message = 'A registration with this Roll Number or Email already exists.';
                } else {
                    $stmt = $conn->prepare(
                        "INSERT INTO trip_registrations (full_name, age, gender, email, phone, department, roll_number, other_info)
                         VALUES (?, ?, ?, ?, ?, ?, ?, ?)"
                    );

                    if ($stmt) {
                        $stmt->bind_param(
                            'sissssss',
                            $full_name,
                            $age_int,
                            $gender,
                            $email,
                            $phone,
                            $department,
                            $roll_number,
                            $other_info
                        );

                        if ($stmt->execute()) {
                            $stmt->close();
                            $conn->close();
                            header('Location: index.php?success=1');
                            exit;
                        } else {
                            $error_message = 'Failed to save your registration. Please try again.';
                        }

                        $stmt->close();
                    } else {
                        $error_message = 'Database query preparation failed.';
                    }
                }

                $conn->close();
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
    <title>Rajgir Trip Form | S.P. Jain College</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <header class="header">
            <span class="badge">S.P. Jain College</span>
            <h1>Rajgir Trip Registration Form</h1>
            <p>Enter your details below to confirm your participation in the college trip to Rajgir.</p>
        </header>

        <?php if ($insert_success): ?>
            <div class="alert alert-success">
                <strong>Success!</strong> Thanks for submitting your form. We are happy to see you joining us for the Rajgir trip!
            </div>
        <?php endif; ?>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="index.php" method="POST" class="trip-form" autocomplete="on">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
            <div class="form-group">
                <label for="full_name">Full Name <span class="required">*</span></label>
                <input type="text" name="full_name" id="full_name" placeholder="Enter your full name" required maxlength="100">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="age">Age <span class="required">*</span></label>
                    <input type="number" name="age" id="age" placeholder="Enter your age" min="15" max="100" required>
                </div>

                <div class="form-group">
                    <label for="gender">Gender <span class="required">*</span></label>
                    <select name="gender" id="gender" required>
                        <option value="" disabled selected>Select gender</option>
                        <option value="Male">Male</option>
                        <option value="Female">Female</option>
                        <option value="Other">Other</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" name="email" id="email" placeholder="Enter your email" required maxlength="120">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" name="phone" id="phone" placeholder="Enter your phone number" pattern="[0-9+\-\s]{7,15}" required maxlength="15">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="department">Department / Course <span class="required">*</span></label>
                    <input type="text" name="department" id="department" placeholder="e.g., BCA, B.Sc, B.Com" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="roll_number">Roll Number <span class="required">*</span></label>
                    <input type="text" name="roll_number" id="roll_number" placeholder="Enter your roll number" required maxlength="30">
                </div>
            </div>

            <div class="form-group">
                <label for="other_info">Additional Information (Optional)</label>
                <textarea name="other_info" id="other_info" rows="4" placeholder="Any dietary needs, medical info, or other notes..."></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Submit Registration</button>
                <button type="reset" class="btn btn-secondary">Reset</button>
            </div>
        </form>

        <footer class="footer">
            <a href="gallery.php">Photo Gallery</a>
            &nbsp;|&nbsp;
            <a href="upload_photo.php">Upload Trip Photos</a>
        </footer>
    </main>
</body>
</html>
