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

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    die('Database connection failed.');
}

// Handle Approve / Reject / Delete actions (POST + CSRF)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $csrf_token = $_POST['csrf_token'] ?? '';
    $photo_id   = isset($_POST['photo_id']) ? (int)$_POST['photo_id'] : 0;
    $action     = $_POST['action'] ?? '';
    $redirect_status = $_POST['current_status'] ?? 'all';

    if (!hash_equals($_SESSION['csrf_token'], $csrf_token)) {
        $conn->close();
        header('Location: manage_photos.php?msg=invalid_token&status=' . urlencode($redirect_status));
        exit;
    }

    if ($photo_id > 0) {
        if ($action === 'approve' || $action === 'reject') {
            $new_status = $action === 'approve' ? 'approved' : 'rejected';
            $stmt = $conn->prepare("UPDATE trip_photos SET status = ? WHERE id = ?");
            if ($stmt) {
                $stmt->bind_param('si', $new_status, $photo_id);
                $stmt->execute();
                $stmt->close();
            }
            $conn->close();
            header('Location: manage_photos.php?msg=' . $action . 'd&status=' . urlencode($redirect_status));
            exit;
        }

        if ($action === 'delete') {
            $stmt = $conn->prepare("SELECT file_name FROM trip_photos WHERE id = ?");
            $file_to_delete = null;
            if ($stmt) {
                $stmt->bind_param('i', $photo_id);
                $stmt->execute();
                $res = $stmt->get_result();
                $row = $res->fetch_assoc();
                if ($row) {
                    $file_to_delete = basename($row['file_name']);
                }
                $stmt->close();
            }

            if ($file_to_delete !== null) {
                $del = $conn->prepare("DELETE FROM trip_photos WHERE id = ?");
                if ($del) {
                    $del->bind_param('i', $photo_id);
                    $del->execute();
                    $del->close();
                }
                $full_path = __DIR__ . '/uploads/' . $file_to_delete;
                if (is_file($full_path)) {
                    @unlink($full_path);
                }
            }

            $conn->close();
            header('Location: manage_photos.php?msg=deleted&status=' . urlencode($redirect_status));
            exit;
        }
    }
}

$status_filter = $_GET['status'] ?? 'pending';
$allowed_filters = ['all', 'pending', 'approved', 'rejected'];
if (!in_array($status_filter, $allowed_filters, true)) {
    $status_filter = 'pending';
}

$stats = ['total' => 0, 'pending' => 0, 'approved' => 0, 'rejected' => 0];
$stat_res = $conn->query("SELECT status, COUNT(*) AS cnt FROM trip_photos GROUP BY status");
if ($stat_res) {
    while ($s = $stat_res->fetch_assoc()) {
        $st = $s['status'];
        $c = (int)$s['cnt'];
        if (isset($stats[$st])) {
            $stats[$st] = $c;
        }
        $stats['total'] += $c;
    }
    $stat_res->free();
}

$photos = [];
$sql = "SELECT p.id, p.file_name, p.caption, p.status, p.uploaded_at, r.full_name, r.roll_number
        FROM trip_photos p
        INNER JOIN trip_registrations r ON r.id = p.registration_id";
if ($status_filter !== 'all') {
    $sql .= " WHERE p.status = ?";
}
$sql .= " ORDER BY p.uploaded_at DESC";

$stmt = $conn->prepare($sql);
if ($stmt) {
    if ($status_filter !== 'all') {
        $stmt->bind_param('s', $status_filter);
    }
    $stmt->execute();
    $res = $stmt->get_result();
    while ($row = $res->fetch_assoc()) {
        $photos[] = $row;
    }
    $stmt->close();
}
$conn->close();

$messages = [
    'approved'      => ['type' => 'success', 'text' => 'Photo approved and is now visible in the gallery.'],
    'rejectd'       => ['type' => 'success', 'text' => 'Photo rejected and hidden from the gallery.'],
    'deleted'       => ['type' => 'success', 'text' => 'Photo permanently deleted.'],
    'invalid_token' => ['type' => 'error',   'text' => 'Security token mismatch. Please try again.'],
];
$flash = $messages[$_GET['msg'] ?? ''] ?? null;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Photos | Admin Panel</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container container-wide">
        <header class="header">
            <span class="badge">Admin Panel</span>
            <h1>Manage Trip Photos</h1>
            <p>Review, approve, reject, or delete participant-uploaded photos.</p>
        </header>

        <?php if ($flash): ?>
            <div class="alert alert-<?php echo $flash['type']; ?>">
                <?php echo htmlspecialchars($flash['text'], ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <section class="stats-grid">
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['total']; ?></div>
                <div class="stat-label">Total Photos</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['pending']; ?></div>
                <div class="stat-label">Pending</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['approved']; ?></div>
                <div class="stat-label">Approved</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?php echo $stats['rejected']; ?></div>
                <div class="stat-label">Rejected</div>
            </div>
        </section>

        <div class="admin-toolbar">
            <div class="toolbar-actions">
                <?php foreach (['pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected', 'all' => 'All'] as $key => $label): ?>
                    <a href="manage_photos.php?status=<?php echo $key; ?>" class="btn btn-sm <?php echo $status_filter === $key ? 'btn-primary' : 'btn-secondary'; ?>">
                        <?php echo $label; ?>
                    </a>
                <?php endforeach; ?>
            </div>

            <div class="toolbar-actions">
                <a href="view_registrations.php" class="btn btn-secondary btn-sm">Registrations</a>
                <a href="gallery.php" class="btn btn-success btn-sm">View Gallery</a>
                <a href="logout.php" class="btn btn-danger btn-sm">Logout</a>
            </div>
        </div>

        <?php if (empty($photos)): ?>
            <div class="empty-state">No photos found in this category.</div>
        <?php else: ?>
            <section class="gallery-grid">
                <?php foreach ($photos as $photo): ?>
                    <?php $img_src = 'uploads/' . rawurlencode($photo['file_name']); ?>
                    <article class="photo-card">
                        <a href="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                            <img src="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" alt="Uploaded trip photo" loading="lazy">
                        </a>
                        <div class="photo-body">
                            <span class="status-pill status-<?php echo htmlspecialchars($photo['status'], ENT_QUOTES, 'UTF-8'); ?>">
                                <?php echo htmlspecialchars(ucfirst($photo['status']), ENT_QUOTES, 'UTF-8'); ?>
                            </span>
                            <?php if (!empty($photo['caption'])): ?>
                                <p class="photo-caption"><?php echo htmlspecialchars($photo['caption'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                            <p class="photo-meta">
                                <?php echo htmlspecialchars($photo['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                                (Roll: <?php echo htmlspecialchars($photo['roll_number'], ENT_QUOTES, 'UTF-8'); ?>)<br>
                                <?php echo htmlspecialchars($photo['uploaded_at'], ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <div class="photo-actions">
                                <?php if ($photo['status'] !== 'approved'): ?>
                                    <form action="manage_photos.php" method="POST">
                                        <input type="hidden" name="photo_id" value="<?php echo (int)$photo['id']; ?>">
                                        <input type="hidden" name="action" value="approve">
                                        <input type="hidden" name="current_status" value="<?php echo htmlspecialchars($status_filter, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" class="btn btn-success btn-xs">Approve</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ($photo['status'] !== 'rejected'): ?>
                                    <form action="manage_photos.php" method="POST">
                                        <input type="hidden" name="photo_id" value="<?php echo (int)$photo['id']; ?>">
                                        <input type="hidden" name="action" value="reject">
                                        <input type="hidden" name="current_status" value="<?php echo htmlspecialchars($status_filter, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                        <button type="submit" class="btn btn-secondary btn-xs">Reject</button>
                                    </form>
                                <?php endif; ?>
                                <form action="manage_photos.php" method="POST" onsubmit="return confirm('Permanently delete this photo?');">
                                    <input type="hidden" name="photo_id" value="<?php echo (int)$photo['id']; ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <input type="hidden" name="current_status" value="<?php echo htmlspecialchars($status_filter, ENT_QUOTES, 'UTF-8'); ?>">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8'); ?>">
                                    <button type="submit" class="btn btn-danger btn-xs">Delete</button>
                                </form>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
