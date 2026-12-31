<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireAdminLogin();

$message = '';
$error = '';

if (empty($_SESSION['popup_settings_csrf'])) {
    $_SESSION['popup_settings_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['popup_settings_csrf'];

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS popup_notifications (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        message TEXT NOT NULL,
        image_url VARCHAR(500) DEFAULT NULL,
        button_text VARCHAR(100) DEFAULT NULL,
        button_url VARCHAR(500) DEFAULT NULL,
        is_active TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);
{
    $columns = $pdo->query("SHOW COLUMNS FROM popup_notifications")->fetchAll(PDO::FETCH_COLUMN);
    if (!in_array('popup_type', $columns, true)) {
        $pdo->exec("ALTER TABLE popup_notifications ADD COLUMN popup_type VARCHAR(20) NOT NULL DEFAULT 'both' AFTER image_url");
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if (in_array($action, ['add', 'update'], true)) {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $title = trim($_POST['title'] ?? '');
            $popupMessage = trim($_POST['message'] ?? '');
            $buttonText = trim($_POST['button_text'] ?? '');
            $buttonUrl = trim($_POST['button_url'] ?? '');
            $popupType = $_POST['popup_type'] ?? 'both';
            $isActive = isset($_POST['is_active']) ? 1 : 0;
            $imageUrl = trim($_POST['existing_image'] ?? '');

            if (!in_array($popupType, ['message', 'image', 'both'], true)) {
                $error = 'Choose a valid popup type.';
            } elseif (in_array($popupType, ['message', 'both'], true) && ($title === '' || $popupMessage === '')) {
                $error = 'Title and message are required for message popups.';
            } elseif (in_array($popupType, ['image', 'both'], true) && $imageUrl === '' && empty($_FILES['image']['name'])) {
                $error = 'Popup image is required for image popups.';
            } elseif ($buttonUrl !== '' && filter_var($buttonUrl, FILTER_VALIDATE_URL) === false) {
                $error = 'Enter a valid button URL, including http:// or https://.';
            } else {
                if (!empty($_FILES['image']['name']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
                    $extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['image']['tmp_name']);

                    if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) {
                        $error = 'Only JPG, PNG, GIF, or WebP images are allowed.';
                    } elseif ($_FILES['image']['size'] > 5 * 1024 * 1024) {
                        $error = 'Popup image must be 5 MB or smaller.';
                    } else {
                        $uploadDir = __DIR__ . '/../uploads/popups';
                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                            $error = 'Could not create the popup upload directory.';
                        } else {
                            $filename = 'popup_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
                            if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadDir . '/' . $filename)) {
                                $imageUrl = 'uploads/popups/' . $filename;
                            } else {
                                $error = 'Could not save the popup image.';
                            }
                        }
                    }
                } elseif (!empty($_FILES['image']['name'])) {
                    $error = 'The popup image upload failed.';
                }

                if ($error === '') {
                    try {
                        if ($action === 'add') {
                            $stmt = $pdo->prepare(
                                'INSERT INTO popup_notifications (title, message, image_url, popup_type, button_text, button_url, is_active) VALUES (?, ?, ?, ?, ?, ?, ?)'
                            );
                            $stmt->execute([$title, $popupMessage, $imageUrl ?: null, $popupType, $buttonText ?: null, $buttonUrl ?: null, $isActive]);
                            $message = 'Popup created successfully.';
                        } else {
                            $stmt = $pdo->prepare(
                                'UPDATE popup_notifications SET title=?, message=?, image_url=?, popup_type=?, button_text=?, button_url=?, is_active=? WHERE id=?'
                            );
                            $stmt->execute([$title, $popupMessage, $imageUrl ?: null, $popupType, $buttonText ?: null, $buttonUrl ?: null, $isActive, $id]);
                            $message = 'Popup updated successfully.';
                        }
                    } catch (PDOException $e) {
                        error_log('popup-settings save error: ' . $e->getMessage());
                        $error = 'Could not save popup settings.';
                    }
                }
            }
        } elseif ($action === 'toggle') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $pdo->prepare('UPDATE popup_notifications SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
                $message = 'Popup status updated.';
            }
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $pdo->prepare('SELECT image_url FROM popup_notifications WHERE id = ?');
                $stmt->execute([$id]);
                $popup = $stmt->fetch();
                $pdo->prepare('DELETE FROM popup_notifications WHERE id = ?')->execute([$id]);
                if ($popup && !empty($popup['image_url'])) {
                    $path = __DIR__ . '/../' . ltrim($popup['image_url'], '/');
                    if (str_starts_with(realpath($path) ?: '', realpath(__DIR__ . '/../uploads') ?: '') && is_file($path)) {
                        unlink($path);
                    }
                }
                $message = 'Popup deleted successfully.';
            }
        }
    }
}

$editPopup = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM popup_notifications WHERE id = ?');
    $stmt->execute([$editId]);
    $editPopup = $stmt->fetch();
}

$popups = $pdo->query('SELECT * FROM popup_notifications ORDER BY created_at DESC, id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Popup Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: Inter, sans-serif; background: #f1f5f9; color: #1e293b; }
        .shell { max-width: 1180px; margin: 0 auto; padding: 32px 20px 60px; }
        .topbar { display:flex; align-items:center; justify-content:space-between; gap:16px; margin-bottom:24px; }
        .topbar-actions { display:flex; flex-wrap:wrap; justify-content:flex-end; gap:8px; }
        .topbar h1 { margin:0; font-size:28px; }
        .topbar p { margin:6px 0 0; color:#64748b; }
        .grid { display:grid; grid-template-columns:340px minmax(0,1fr); gap:20px; align-items:start; }
        .card { border:1px solid #e2e8f0; border-radius:16px; background:#fff; box-shadow:0 12px 30px rgba(15,23,42,.06); overflow:hidden; }
        .card-header { display:flex; justify-content:space-between; align-items:center; padding:18px 20px; border-bottom:1px solid #e2e8f0; }
        .card-header h2 { margin:0; font-size:17px; }
        .form { padding:20px; }
        .field { margin-bottom:14px; }
        .field label { display:block; margin-bottom:7px; font-size:13px; font-weight:700; }
        .field input, .field textarea { width:100%; border:1px solid #cbd5e1; border-radius:10px; padding:11px 12px; font:500 14px Inter,sans-serif; }
        .field textarea { min-height:100px; resize:vertical; }
        .field input:focus, .field textarea:focus { border-color:#5D5CDE; outline:none; box-shadow:0 0 0 3px rgba(93,92,222,.1); }
        .check { display:flex; align-items:center; gap:8px; font-size:14px; color:#64748b; }
        .check input { width:18px; height:18px; }
        .btn { display:inline-flex; align-items:center; justify-content:center; gap:8px; min-height:40px; padding:9px 12px; border:0; border-radius:9px; background:#e2e8f0; color:#334155; text-decoration:none; font:700 13px Inter,sans-serif; cursor:pointer; }
        .btn-primary { background:linear-gradient(135deg,#5D5CDE,#4A49B8); color:#fff; }
        .btn-danger { background:#fff1f2; color:#be123c; }
        .alert { margin-bottom:18px; padding:14px 16px; border-radius:12px; border:1px solid; }
        .alert-success { background:#ecfdf5; border-color:#a7f3d0; color:#047857; }
        .alert-error { background:#fff1f2; border-color:#fecdd3; color:#be123c; }
        .table-wrap { overflow-x:auto; }
        table { width:100%; border-collapse:collapse; }
        th, td { padding:14px 16px; border-bottom:1px solid #e2e8f0; text-align:left; }
        th { background:#f8fafc; color:#64748b; font-size:12px; text-transform:uppercase; }
        td { font-size:14px; }
        .status { display:inline-flex; align-items:center; gap:6px; padding:5px 9px; border-radius:999px; font-size:12px; font-weight:700; }
        .status-active { background:#ecfdf5; color:#047857; }
        .status-inactive { background:#f1f5f9; color:#64748b; }
        .actions { display:flex; gap:7px; align-items:center; }
        .preview { width:70px; height:46px; object-fit:cover; border-radius:8px; border:1px solid #e2e8f0; }
        @media (max-width:860px) { .grid { grid-template-columns:1fr; } }
    </style>
    <link rel="stylesheet" href="admin-shell.css">
    <script defer src="admin-shell.js"></script>
</head>
<body>
<main class="shell">
    <header class="topbar">
        <div><h1><i class="fa-solid fa-window-restore"></i> Popup Manager</h1><p>Create and manage website popups.</p></div>
        <div class="topbar-actions">
            <a class="btn" href="index.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a class="btn" href="ad-settings.php"><i class="fa-solid fa-bullhorn"></i> Ads</a>
            <a class="btn" href="../setup_admin.php"><i class="fa-solid fa-user-shield"></i> Admins</a>
        </div>
    </header>
    <?php if ($message): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

    <div class="grid">
        <section class="card">
            <div class="card-header">
                <h2><i class="fa-solid fa-<?php echo $editPopup ? 'pen-to-square' : 'plus'; ?>"></i> <?php echo $editPopup ? 'Edit Popup' : 'Add Popup'; ?></h2>
                <?php if ($editPopup): ?><a class="btn" href="popup-settings.php">Cancel</a><?php endif; ?>
            </div>
            <form class="form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="<?php echo $editPopup ? 'update' : 'add'; ?>">
                <?php if ($editPopup): ?>
                    <input type="hidden" name="id" value="<?php echo (int)$editPopup['id']; ?>">
                    <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($editPopup['image_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <div class="field"><label for="popup_type">Popup Type</label><select id="popup_type" name="popup_type" onchange="toggleQrPopupFields()"><option value="both" <?php echo ($editPopup['popup_type'] ?? 'both') === 'both' ? 'selected' : ''; ?>>Title + Message + Image</option><option value="image" <?php echo ($editPopup['popup_type'] ?? '') === 'image' ? 'selected' : ''; ?>>Image Only</option><option value="message" <?php echo ($editPopup['popup_type'] ?? '') === 'message' ? 'selected' : ''; ?>>Message Only</option></select></div>
                <div class="field popup-content-field"><label for="title">Title</label><input id="title" name="title" value="<?php echo htmlspecialchars($editPopup['title'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Welcome offer"></div>
                <div class="field popup-content-field"><label for="message">Message</label><textarea id="message" name="message" placeholder="Enter popup message"><?php echo htmlspecialchars($editPopup['message'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
                <div class="field"><label for="button_text">Button Text</label><input id="button_text" name="button_text" value="<?php echo htmlspecialchars($editPopup['button_text'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Learn more"></div>
                <div class="field"><label for="button_url">Button URL</label><input id="button_url" name="button_url" type="url" value="<?php echo htmlspecialchars($editPopup['button_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://example.com"></div>
                <div class="field"><label for="image">Popup Image</label><input id="image" name="image" type="file" accept="image/jpeg,image/png,image/gif,image/webp"></div>
                <label class="check"><input type="checkbox" name="is_active" <?php echo !$editPopup || (int)$editPopup['is_active'] === 1 ? 'checked' : ''; ?>> Active popup</label>
                <div style="margin-top:16px"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-<?php echo $editPopup ? 'floppy-disk' : 'plus'; ?>"></i> <?php echo $editPopup ? 'Save Changes' : 'Add Popup'; ?></button></div>
            </form>
        </section>

        <section class="card">
            <div class="card-header"><h2><i class="fa-solid fa-list"></i> Popups</h2><span style="color:#64748b;font-size:13px"><?php echo count($popups); ?> total</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Popup</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($popups as $popup): ?>
                        <tr>
                            <td>
                                <?php if (!empty($popup['image_url'])): ?><img class="preview" src="../<?php echo htmlspecialchars($popup['image_url'], ENT_QUOTES, 'UTF-8'); ?>" alt=""><?php endif; ?>
                                <strong><?php echo htmlspecialchars($popup['title'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <span style="color:#64748b"><?php echo htmlspecialchars(mb_substr($popup['message'], 0, 70), ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td><span class="status <?php echo (int)$popup['is_active'] === 1 ? 'status-active' : 'status-inactive'; ?>"><i class="fa-solid fa-<?php echo (int)$popup['is_active'] === 1 ? 'circle-check' : 'circle-pause'; ?>"></i><?php echo (int)$popup['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
                            <td><div class="actions">
                                <a class="btn" href="popup-settings.php?edit=<?php echo (int)$popup['id']; ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                                <form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$popup['id']; ?>"><button class="btn" type="submit"><i class="fa-solid fa-power-off"></i> <?php echo (int)$popup['is_active'] === 1 ? 'Deactivate' : 'Activate'; ?></button></form>
                                <form method="post" style="display:inline" onsubmit="return confirm('Delete this popup?')"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$popup['id']; ?>"><button class="btn btn-danger" type="submit"><i class="fa-solid fa-trash"></i> Delete</button></form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
<script>
function toggleQrPopupFields() {
    const type = document.getElementById('popup_type').value;
    document.querySelectorAll('.popup-content-field').forEach((field) => {
        field.style.display = type === 'image' ? 'none' : 'block';
    });
    document.getElementById('button_text').closest('.field').style.display = type === 'image' ? 'none' : 'block';
    document.getElementById('button_url').closest('.field').style.display = type === 'image' ? 'none' : 'block';
}
toggleQrPopupFields();
</script>
</body>
</html>
