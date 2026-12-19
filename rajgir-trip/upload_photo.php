<?php
session_start();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rajgir_trip';

$error_message = '';
$success_message = '';

// Allow participant to clear verification
if (isset($_GET['action']) && $_GET['action'] === 'signout') {
    unset($_SESSION['participant_id'], $_SESSION['participant_name'], $_SESSION['participant_roll']);
    header('Location: upload_photo.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $error_message = 'Invalid security token. Please refresh the page and try again.';
    } else {
        $form_action = $_POST['form_action'] ?? '';

        // Step 1: Verify participant against trip_registrations
        if ($form_action === 'verify') {
            $roll_number = trim($_POST['roll_number'] ?? '');
            $email       = trim($_POST['email'] ?? '');

            if ($roll_number === '' || $email === '') {
                $error_message = 'Please enter both your Roll Number and registered Email.';
            } else {
                $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
                if ($conn->connect_error) {
                    $error_message = 'Database connection failed.';
                } else {
                    $stmt = $conn->prepare("SELECT id, full_name, roll_number FROM trip_registrations WHERE roll_number = ? AND LOWER(email) = LOWER(?) LIMIT 1");
                    if ($stmt) {
                        $stmt->bind_param('ss', $roll_number, $email);
                        $stmt->execute();
                        $res = $stmt->get_result();
                        $user = $res->fetch_assoc();
                        $stmt->close();

                        if ($user) {
                            session_regenerate_id(true);
                            $_SESSION['participant_id']   = (int)$user['id'];
                            $_SESSION['participant_name'] = $user['full_name'];
                            $_SESSION['participant_roll'] = $user['roll_number'];
                        } else {
                            $error_message = 'No registration found matching that Roll Number and Email.';
                        }
                    } else {
                        $error_message = 'Could not verify participant right now.';
                    }
                    $conn->close();
                }
            }
        }

        // Step 2: Upload photo (requires verified participant session)
        if ($form_action === 'upload' && !empty($_SESSION['participant_id'])) {
            $caption = trim($_POST['caption'] ?? '');
            if (mb_strlen($caption) > 255) {
                $caption = mb_substr($caption, 0, 255);
            }

            if (!isset($_FILES['photo']) || $_FILES['photo']['error'] === UPLOAD_ERR_NO_FILE) {
                $error_message = 'Please choose an image file to upload.';
            } elseif ($_FILES['photo']['error'] !== UPLOAD_ERR_OK) {
                $error_message = 'Upload failed. Please try a smaller image (max 5 MB).';
            } elseif ($_FILES['photo']['size'] > 5 * 1024 * 1024) {
                $error_message = 'File is too large. Maximum allowed size is 5 MB.';
            } else {
                $tmp_path = $_FILES['photo']['tmp_name'];
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime = $finfo->file($tmp_path);

                $allowed_mimes = [
                    'image/jpeg' => 'jpg',
                    'image/png'  => 'png',
                    'image/webp' => 'webp',
                ];

                if (!isset($allowed_mimes[$mime])) {
                    $error_message = 'Only JPG, PNG, and WebP images are allowed.';
                } else {
                    $upload_dir = __DIR__ . '/uploads';
                    if (!is_dir($upload_dir)) {
                        mkdir($upload_dir, 0755, true);
                    }

                    $ext = $allowed_mimes[$mime];
                    $new_filename = bin2hex(random_bytes(16)) . '.' . $ext;
                    $dest_path = $upload_dir . '/' . $new_filename;

                    if (move_uploaded_file($tmp_path, $dest_path)) {
                        @chmod($dest_path, 0644);

                        $conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
                        if ($conn->connect_error) {
                            @unlink($dest_path);
                            $error_message = 'Database connection failed.';
                        } else {
                            $stmt = $conn->prepare(
                                "INSERT INTO trip_photos (registration_id, file_name, caption, status)
                                 VALUES (?, ?, ?, 'pending')"
                            );
                            if ($stmt) {
                                $reg_id = (int)$_SESSION['participant_id'];
                                $stmt->bind_param('iss', $reg_id, $new_filename, $caption);
                                if ($stmt->execute()) {
                                    $success_message = 'Photo uploaded! It will appear in the gallery once the admin approves it.';
                                } else {
                                    @unlink($dest_path);
                                    $error_message = 'Could not save photo record. Please try again.';
                                }
                                $stmt->close();
                            } else {
                                @unlink($dest_path);
                                $error_message = 'Database error. Please ensure the trip_photos table is created.';
                            }
                            $conn->close();
                        }
                    } else {
                        $error_message = 'Failed to save uploaded file on the server.';
                    }
                }
            }
        }
    }
}

$is_verified = !empty($_SESSION['participant_id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Upload Trip Photos | S.P. Jain College Rajgir Trip</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container">
        <header class="header">
            <span class="badge">S.P. Jain College</span>
            <h1>Upload Rajgir Trip Photos</h1>
            <p>Share your favorite moments from the trip. Photos appear in the gallery after admin approval.</p>
        </header>

        <?php if ($success_message !== ''): ?>
            <div class="alert alert-success">
                <strong>Uploaded!</strong> <?php echo htmlspecialchars($success_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (!$is_verified): ?>
            <form action="upload_photo.php" method="POST" class="trip-form" autocomplete="on">
                <input type="hidden" name="form_action" value="verify">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                    <label for="roll_number">Roll Number <span class="required">*</span></label>
                    <input type="text" name="roll_number" id="roll_number" placeholder="Enter your registered roll number" required maxlength="30">
                </div>

                <div class="form-group">
                    <label for="email">Registered Email <span class="required">*</span></label>
                    <input type="email" name="email" id="email" placeholder="Enter the email you registered with" required maxlength="120">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Verify &amp; Continue</button>
                </div>
            </form>
        <?php else: ?>
            <div class="verified-banner">
                Signed in as <strong><?php echo htmlspecialchars($_SESSION['participant_name'], ENT_QUOTES, 'UTF-8'); ?></strong>
                (Roll: <?php echo htmlspecialchars($_SESSION['participant_roll'], ENT_QUOTES, 'UTF-8'); ?>)
                &mdash; <a href="upload_photo.php?action=signout">Switch</a>
            </div>

            <form action="upload_photo.php" method="POST" enctype="multipart/form-data" class="trip-form">
                <input type="hidden" name="form_action" value="upload">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">

                <div class="form-group">
                    <label for="photo">Select Photo (JPG, PNG, or WebP &mdash; Max 5 MB) <span class="required">*</span></label>
                    <input type="file" name="photo" id="photo" accept="image/jpeg,image/png,image/webp" required>
                </div>

                <div class="form-group">
                    <label for="caption">Caption (Optional)</label>
                    <input type="text" name="caption" id="caption" placeholder="e.g., Group photo at Vishwa Shanti Stupa" maxlength="255">
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Upload Photo</button>
                </div>
            </form>
        <?php endif; ?>

        <footer class="footer">
            <a href="gallery.php">View Photo Gallery</a>
            &nbsp;|&nbsp;
            <a href="index.php">Registration Form</a>
        </footer>
    </main>
</body>
</html>
