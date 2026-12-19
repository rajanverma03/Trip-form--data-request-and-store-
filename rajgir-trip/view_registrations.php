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

$search = trim($_GET['search'] ?? '');
$gender_filter = trim($_GET['gender'] ?? '');
$allowed_genders = ['Male', 'Female', 'Other'];
if (!in_array($gender_filter, $allowed_genders, true)) {
    $gender_filter = '';
}

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
$error_message = '';
$rows = [];
$stats = ['total' => 0, 'Male' => 0, 'Female' => 0, 'Other' => 0];

if ($conn->connect_error) {
    $error_message = 'Database connection failed: ' . $conn->connect_error;
} else {
    // Summary counts (overall)
    $stat_result = $conn->query("SELECT gender, COUNT(*) AS cnt FROM trip_registrations GROUP BY gender");
    if ($stat_result) {
        while ($s = $stat_result->fetch_assoc()) {
            $g = $s['gender'];
            $c = (int)$s['cnt'];
            if (isset($stats[$g])) {
                $stats[$g] = $c;
            }
            $stats['total'] += $c;
        }
        $stat_result->free();
    }

    // Filtered query using prepared statement
    $sql = "SELECT id, full_name, age, gender, email, phone, department, roll_number, other_info, created_at
            FROM trip_registrations WHERE 1=1";
    $types = '';
    $params = [];

    if ($search !== '') {
        $like = '%' . $search . '%';
        $sql .= " AND (full_name LIKE ? OR email LIKE ? OR phone LIKE ? OR department LIKE ? OR roll_number LIKE ?)";
        $types .= 'sssss';
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
        $params[] = $like;
    }

    if ($gender_filter !== '') {
        $sql .= " AND gender = ?";
        $types .= 's';
        $params[] = $gender_filter;
    }

    $sql .= " ORDER BY created_at DESC";

    $stmt = $conn->prepare($sql);
    if ($stmt) {
        if ($types !== '') {
            $stmt->bind_param($types, ...$params);
        }
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $rows[] = $row;
        }
        $stmt->close();
    } else {
        $error_message = 'Could not fetch registrations.';
    }

    $conn->close();
}

// Export filtered rows as CSV
if (isset($_GET['export']) && $_GET['export'] === 'csv' && $error_message === '') {
    header('Content-Type: text/csv; charset=utf-8');
    header('Content-Disposition: attachment; filename="rajgir_trip_registrations.csv"');
    $out = fopen('php://output', 'w');
    fputcsv($out, ['ID', 'Full Name', 'Age', 'Gender', 'Email', 'Phone', 'Department', 'Roll Number', 'Notes', 'Submitted At']);
    foreach ($rows as $row) {
        fputcsv($out, [
            $row['id'],
            $row['full_name'],
            $row['age'],
            $row['gender'],
            $row['email'],
            $row['phone'],
            $row['department'],
            $row['roll_number'],
            $row['other_info'] ?? '',
            $row['created_at'],
        ]);
    }
    fclose($out);
    exit;
}

$messages = [
    'updated'       => ['type' => 'success', 'text' => 'Registration updated successfully.'],
    'deleted'       => ['type' => 'success', 'text' => 'Registration deleted successfully.'],
    'invalid'       => ['type' => 'error',   'text' => 'Invalid registration ID.'],
    'notfound'      => ['type' => 'error',   'text' => 'Registration not found.'],
    'invalid_token' => ['type' => 'error',   'text' => 'Security token mismatch. Please try again.'],
    'dberror'       => ['type' => 'error',   'text' => 'Database error occurred. Please try again.'],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;

$export_query = http_build_query([
    'search' => $search,
    'gender' => $gender_filter,
    'export' => 'csv',
]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Panel | S.P. Jain College Rajgir Trip</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container container-wide">
        <header class="header">
            <span class="badge">Admin Panel</span>
            <h1>Rajgir Trip Registrations</h1>
            <p>Manage, search, update, delete, or export student submissions.</p>
        </header>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['text'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['Male']; ?></div>
                <div class="stat-label">Male</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['Female']; ?></div>
                <div class="stat-label">Female</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['Other']; ?></div>
                <div class="stat-label">Other</div>
            </div>
        </section>

        <div class="admin-toolbar">
            <form action="view_registrations.php" method="GET" class="filter-form">
                <input type="text" name="search" value="<?php echo htmlspecialchars($search, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Search name, email, phone, dept, roll no...">
                <select name="gender">
                    <option value="">All Genders</option>
                    <option value="Male" <?php echo $gender_filter === 'Male' ? 'selected' : ''; ?>>Male</option>
                    <option value="Female" <?php echo $gender_filter === 'Female' ? 'selected' : ''; ?>>Female</option>
                    <option value="Other" <?php echo $gender_filter === 'Other' ? 'selected' : ''; ?>>Other</option>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Filter</button>
                <?php if ($search !== '' || $gender_filter !== ''): ?>
                    <a href="view_registrations.php" class="btn btn-secondary btn-sm">Reset</a>
                <?php endif; ?>
            </form>

            <div class="toolbar-actions">
                <a href="manage_photos.php" class="btn btn-primary btn-sm">Manage Photos</a>
                <a href="view_registrations.php?<?php echo htmlspecialchars($export_query, ENT_QUOTES, 'UTF-8'); ?>" class="btn btn-success btn-sm">Export CSV</a>
                <a href="index.php" class="btn btn-secondary btn-sm">Registration Form</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>

        <div class="table-wrapper">
            <?php if (empty($rows)): ?>
                <div class="empty-state">No registrations found matching your criteria.</div>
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
                            <th>Actions</th>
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
                                <td>
                                    <div class="row-actions">
                                        <a href="edit_registration.php?id=<?php echo (int)$row['id']; ?>" class="btn btn-primary btn-xs">Edit</a>
                                        <form action="delete_registration.php" method="POST" onsubmit="return confirm('Delete registration #<?php echo (int)$row['id']; ?>? This cannot be undone.');">
                                            <input type="hidden" name="id" value="<?php echo (int)$row['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                            <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </main>
</body>
</html>
