<?php
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rajgir_trip';

$id = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_POST['id'] ?? 0);
if ($id <= 0) {
    header('Location: view_registrations.php?msg=invalid');
    exit;
}

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die('Database connection failed: ' . htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8'));
}

$error_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $error_message = 'Invalid security token. Please try again.';
    } else {
        $full_name   = trim($_POST['full_name'] ?? '');
        $age         = trim($_POST['age'] ?? '');
        $gender      = trim($_POST['gender'] ?? '');
        $email       = trim($_POST['email'] ?? '');
        $phone       = trim($_POST['phone'] ?? '');
        $department  = trim($_POST['department'] ?? '');
        $roll_number = trim($_POST['roll_number'] ?? '');
        $other_info  = trim($_POST['other_info'] ?? '');

        $allowed_genders = ['Male', 'Female', 'Other'];

        if ($full_name === '' || $age === '' || $gender === '' || $email === '' || $phone === '' || $department === '' || $roll_number === '') {
            $error_message = 'Please fill in all required fields.';
        } elseif (!in_array($gender, $allowed_genders, true)) {
            $error_message = 'Please select a valid gender.';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_message = 'Please enter a valid email address.';
        } elseif (!ctype_digit($age) || (int)$age < 15 || (int)$age > 100) {
            $error_message = 'Please enter a valid age between 15 and 100.';
        } else {
            $age_int = (int)$age;

            // Check duplicate roll number or email on other records
            $dup = $conn->prepare("SELECT id FROM trip_registrations WHERE (roll_number = ? OR LOWER(email) = LOWER(?)) AND id != ? LIMIT 1");
            $is_duplicate = false;
            if ($dup) {
                $dup->bind_param('ssi', $roll_number, $email, $id);
                $dup->execute();
                $dup->store_result();
                $is_duplicate = $dup->num_rows > 0;
                $dup->close();
            }

            if ($is_duplicate) {
                $error_message = 'Another registration already uses this Roll Number or Email.';
            } else {
                $stmt = $conn->prepare(
                    "UPDATE trip_registrations
                     SET full_name = ?, age = ?, gender = ?, email = ?, phone = ?, department = ?, roll_number = ?, other_info = ?
                     WHERE id = ?"
                );
                if ($stmt) {
                    $stmt->bind_param(
                        'sissssssi',
                        $full_name,
                        $age_int,
                        $gender,
                        $email,
                        $phone,
                        $department,
                        $roll_number,
                        $other_info,
                        $id
                    );
                    if ($stmt->execute()) {
                        $stmt->close();
                        $conn->close();
                        header('Location: view_registrations.php?msg=updated');
                        exit;
                    } else {
                        $error_message = 'Failed to update registration.';
                    }
                    $stmt->close();
                } else {
                    $error_message = 'Database query preparation failed.';
                }
            }
        }
    }
}

$stmt = $conn->prepare("SELECT id, full_name, age, gender, email, phone, department, roll_number, other_info FROM trip_registrations WHERE id = ?");
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();
$record = $result->fetch_assoc();
$stmt->close();
$conn->close();

if (!$record) {
    header('Location: view_registrations.php?msg=notfound');
    exit;
}

// Keep submitted values if validation failed
$values = [
    'full_name'   => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['full_name'] ?? '') : $record['full_name'],
    'age'         => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['age'] ?? '') : (string)$record['age'],
    'gender'      => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['gender'] ?? '') : $record['gender'],
    'email'       => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['email'] ?? '') : $record['email'],
    'phone'       => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['phone'] ?? '') : $record['phone'],
    'department'  => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['department'] ?? '') : $record['department'],
    'roll_number' => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['roll_number'] ?? '') : $record['roll_number'],
    'other_info'  => $_SERVER['REQUEST_METHOD'] === 'POST' ? ($_POST['other_info'] ?? '') : ($record['other_info'] ?? ''),
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Registration #<?php echo (int)$id; ?> | Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <header class="header">
            <span class="badge">Admin Panel</span>
            <h1>Edit Registration #<?php echo (int)$id; ?></h1>
            <p>Update student details and save changes.</p>
        </header>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <form action="edit_registration.php?id=<?php echo (int)$id; ?>" method="POST" class="trip-form" autocomplete="off">
            <input type="hidden" name="id" value="<?php echo (int)$id; ?>">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

            <div class="form-group">
                <label for="full_name">Full Name <span class="required">*</span></label>
                <input type="text" name="full_name" id="full_name" value="<?php echo htmlspecialchars($values['full_name'], ENT_QUOTES, 'UTF-8'); ?>" required maxlength="100">
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="age">Age <span class="required">*</span></label>
                    <input type="number" name="age" id="age" value="<?php echo htmlspecialchars($values['age'], ENT_QUOTES, 'UTF-8'); ?>" min="15" max="100" required>
                </div>

                <div class="form-group">
                    <label for="gender">Gender <span class="required">*</span></label>
                    <select name="gender" id="gender" required>
                        <option value="Male" <?php echo $values['gender'] === 'Male' ? 'selected' : ''; ?>>Male</option>
                        <option value="Female" <?php echo $values['gender'] === 'Female' ? 'selected' : ''; ?>>Female</option>
                        <option value="Other" <?php echo $values['gender'] === 'Other' ? 'selected' : ''; ?>>Other</option>
                    </select>
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="email">Email Address <span class="required">*</span></label>
                    <input type="email" name="email" id="email" value="<?php echo htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8'); ?>" required maxlength="120">
                </div>

                <div class="form-group">
                    <label for="phone">Phone Number <span class="required">*</span></label>
                    <input type="tel" name="phone" id="phone" value="<?php echo htmlspecialchars($values['phone'], ENT_QUOTES, 'UTF-8'); ?>" pattern="[0-9+\-\s]{7,15}" required maxlength="15">
                </div>
            </div>

            <div class="form-row">
                <div class="form-group">
                    <label for="department">Department / Course <span class="required">*</span></label>
                    <input type="text" name="department" id="department" value="<?php echo htmlspecialchars($values['department'], ENT_QUOTES, 'UTF-8'); ?>" required maxlength="100">
                </div>

                <div class="form-group">
                    <label for="roll_number">Roll Number <span class="required">*</span></label>
                    <input type="text" name="roll_number" id="roll_number" value="<?php echo htmlspecialchars($values['roll_number'], ENT_QUOTES, 'UTF-8'); ?>" required maxlength="30">
                </div>
            </div>

            <div class="form-group">
                <label for="other_info">Additional Information (Optional)</label>
                <textarea name="other_info" id="other_info" rows="4"><?php echo htmlspecialchars($values['other_info'], ENT_QUOTES, 'UTF-8'); ?></textarea>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save Changes</button>
                <a href="view_registrations.php" class="btn btn-secondary btn-sm">Cancel</a>
            </div>
        </form>
    </main>
</body>
</html>
