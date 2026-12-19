<?php
$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'rajgir_trip';

$photos = [];
$error_message = '';

$conn = new mysqli($db_host, $db_user, $db_pass, $db_name);
if ($conn->connect_error) {
    $error_message = 'Database connection failed.';
} else {
    $sql = "SELECT p.id, p.file_name, p.caption, p.uploaded_at, r.full_name
            FROM trip_photos p
            INNER JOIN trip_registrations r ON r.id = p.registration_id
            WHERE p.status = 'approved'
            ORDER BY p.uploaded_at DESC";
    $result = $conn->query($sql);
    if ($result) {
        while ($row = $result->fetch_assoc()) {
            $photos[] = $row;
        }
        $result->free();
    } else {
        $error_message = 'Could not load gallery right now. Please make sure trip_photos table exists.';
    }
    $conn->close();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Photo Gallery | S.P. Jain College Rajgir Trip</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <main class="container container-wide">
        <header class="header">
            <span class="badge">S.P. Jain College</span>
            <h1>Rajgir Trip Photo Gallery</h1>
            <p>Browse and download approved trip memories shared by participants.</p>
        </header>

        <div class="admin-toolbar" style="justify-content: center;">
            <div class="toolbar-actions">
                <a href="upload_photo.php" class="btn btn-primary btn-sm">Upload Your Photo</a>
                <a href="index.php" class="btn btn-secondary btn-sm">Registration Form</a>
            </div>
        </div>

        <?php if ($error_message !== ''): ?>
            <div class="alert alert-error">
                <strong>Error:</strong> <?php echo htmlspecialchars($error_message, ENT_QUOTES, 'UTF-8'); ?>
            </div>
        <?php endif; ?>

        <?php if (empty($photos)): ?>
            <div class="empty-state">No approved photos yet. Be the first participant to share one!</div>
        <?php else: ?>
            <section class="gallery-grid">
                <?php foreach ($photos as $photo): ?>
                    <?php $img_src = 'uploads/' . rawurlencode($photo['file_name']); ?>
                    <article class="photo-card">
                        <a href="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener">
                            <img src="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" alt="<?php echo htmlspecialchars($photo['caption'] ?: 'Rajgir Trip Photo', ENT_QUOTES, 'UTF-8'); ?>" loading="lazy">
                        </a>
                        <div class="photo-body">
                            <?php if (!empty($photo['caption'])): ?>
                                <p class="photo-caption"><?php echo htmlspecialchars($photo['caption'], ENT_QUOTES, 'UTF-8'); ?></p>
                            <?php endif; ?>
                            <p class="photo-meta">
                                By <?php echo htmlspecialchars($photo['full_name'], ENT_QUOTES, 'UTF-8'); ?>
                                &middot; <?php echo htmlspecialchars(date('d M Y', strtotime($photo['uploaded_at'])), ENT_QUOTES, 'UTF-8'); ?>
                            </p>
                            <div class="photo-actions">
                                <a href="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" target="_blank" rel="noopener" class="btn btn-secondary btn-xs">View</a>
                                <a href="<?php echo htmlspecialchars($img_src, ENT_QUOTES, 'UTF-8'); ?>" download class="btn btn-primary btn-xs">Download</a>
                            </div>
                        </div>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
