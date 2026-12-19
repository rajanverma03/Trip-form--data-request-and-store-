<?php
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rajgir_trip';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
$error_message = '';
$rows = [];

if ($conn->connect_error) {
    $error_message = 'Database connection failed: ' . $conn->connect_error;
} else {
    $result = $conn->query("SELECT id, full_name, age, gender, email, phone, department, roll_number, other_info, created_at FROM trip_registrations ORDER BY created_at DESC");
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $result->free();
    } else {
        $error_message = 'Could not fetch registrations.';
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Registrations | S.P. Jain College Rajgir Trip</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container container-wide">
        <header class="header">
            <span class="badge">S.P. Jain College</span>
            <h1>Rajgir Trip Registrations</h1>
            <p>All student submissions stored in MySQL (`trip_registrations`).</p>
        </header>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <div class="table-wrapper">
            <?php if (empty($rows)): ?>
                <div class="empty-state">No registrations found yet.</div>
            <?php else: ?>
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Full Name</th>
                            <th>Age</th>
                            <th>Gender</th>
                            <th>Email</th>
                            <th>Phone</th>
                            <th>Department</th>
                            <th>Roll No.</th>
                            <th>Notes</th>
                            <th>Submitted At</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($rows as $row): ?>
                            <tr>
                                <td><?php echo (int)$row['id']; ?></td>
                                <td><?php echo htmlspecialchars($row['full_name'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo (int)$row['age']; ?></td>
                                <td><?php echo htmlspecialchars($row['gender'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['phone'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['department'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['roll_number'], ENT_QUOTES, 'UTF-8'); ?></td>
                                <td class="notes"><?php echo htmlspecialchars($row['other_info'] ?? '', ENT_QUOTES, 'UTF-8'); ?></td>
                                <td><?php echo htmlspecialchars($row['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>

        <footer class="footer">
            <a href="index.php">&larr; Back to Registration Form</a>
            &nbsp;|&nbsp;
            <a href="logout.php">Logout</a>
        </footer>
    </main>
</body>
</html>
