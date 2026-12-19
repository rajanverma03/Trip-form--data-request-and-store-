<?php
session_start();

if (empty($_SESSION['admin_logged_in'])) {
    header('Location: admin_login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: view_registrations.php');
    exit;
}

$csrf_token = $_POST['csrf_token'] ?? '';
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrf_token)) {
    header('Location: view_registrations.php?msg=invalid_token');
    exit;
}

$id = isset($_POST['id']) ? (int)$_POST['id'] : 0;
if ($id <= 0) {
    header('Location: view_registrations.php?msg=invalid');
    exit;
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rajgir_trip';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    header('Location: view_registrations.php?msg=dberror');
    exit;
}

// Collect uploaded photo files so we can remove them from disk too
$photo_files = [];
$pf = $conn->prepare("SELECT file_name FROM trip_photos WHERE registration_id = ?");
if ($pf) {
    $pf->bind_param('i', $id);
    $pf->execute();
    $res = $pf->get_result();
    while ($p = $res->fetch_assoc()) {
        $photo_files[] = basename($p['file_name']);
    }
    $pf->close();
}

$stmt = $conn->prepare("DELETE FROM trip_registrations WHERE id = ?");
if ($stmt) {
    $stmt->bind_param('i', $id);
    $stmt->execute();
    $deleted = $stmt->affected_rows > 0;
    $stmt->close();
    $conn->close();

    if ($deleted) {
        foreach ($photo_files as $fname) {
            $path = __DIR__ . '/uploads/' . $fname;
            if (is_file($path)) {
                @unlink($path);
            }
        }
    }

    header('Location: view_registrations.php?msg=' . ($deleted ? 'deleted' : 'notfound'));
    exit;
}

$conn->close();
header('Location: view_registrations.php?msg=dberror');
exit;
