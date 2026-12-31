<?php
require_once '../includes/config.php';
require_once '../includes/auth.php';

requireAdminLogin();

$message = '';
$error = '';

if (empty($_SESSION['ad_settings_csrf'])) {
    $_SESSION['ad_settings_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['ad_settings_csrf'];

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS custom_ads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        name VARCHAR(150) NOT NULL,
        ad_type VARCHAR(30) NOT NULL,
        content_url VARCHAR(1000) DEFAULT NULL,
        ad_code LONGTEXT,
        placement VARCHAR(50) NOT NULL DEFAULT 'header',
        is_enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$pdo->exec(
    "CREATE TABLE IF NOT EXISTS paid_ads (
        id INT AUTO_INCREMENT PRIMARY KEY,
        ad_name VARCHAR(150) NOT NULL,
        banner_size VARCHAR(100) NOT NULL,
        placement VARCHAR(50) NOT NULL,
        ad_code LONGTEXT NOT NULL,
        is_enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_paid_ads_enabled_placement (is_enabled, placement),
        INDEX idx_paid_ads_created_at (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
);

$placements = [
    'header' => 'Header Banner',
    'sidebar' => 'Sidebar',
    'below_preview' => 'Below QR Preview',
    'faq' => 'FAQ Section',
    'footer' => 'Footer',
    'popup' => 'Popup',
];

$paidAdPlacements = [
    'header_banner' => 'Header Banner (728x90 desktop / 320x50 mobile)',
    'video_preview' => 'Video Preview Banner (300x250)',
    'native_banner' => 'Native Banner (responsive)',
    'main_container_left' => 'Main Container Left (Desktop only)',
    'main_container_right' => 'Main Container Right (Desktop only)',
    'faq_banner' => 'FAQ Banner (468x60)',
    'popup' => 'Popup Ad (300x250)',
    'social_bar' => 'Social Bar (mobile / responsive)',
    'popunder' => 'Popunder (site-wide)',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if ($action === 'add_paid_ad') {
            $adName = trim($_POST['ad_name'] ?? '');
            $bannerSize = trim($_POST['banner_size'] ?? '');
            $placement = trim($_POST['placement'] ?? '');
            $adCode = trim($_POST['ad_code'] ?? '');

            if ($adName === '' || $bannerSize === '' || $placement === '' || $adCode === '') {
                $error = 'Ad name, banner size, placement, and ad code are required.';
            } elseif (!array_key_exists($placement, $paidAdPlacements)) {
                $error = 'Please choose a valid paid ad placement.';
            } elseif (strlen($adCode) > 1000000) {
                $error = 'The ad code is too large.';
            } else {
                try {
                    $stmt = $pdo->prepare(
                        'INSERT INTO paid_ads (ad_name, banner_size, placement, ad_code, is_enabled) VALUES (?, ?, ?, ?, 1)'
                    );
                    $stmt->execute([$adName, $bannerSize, $placement, $adCode]);
                    $message = 'Paid ad added successfully.';
                } catch (PDOException $e) {
                    error_log('ad-settings paid ad add error: ' . $e->getMessage());
                    $error = 'Could not save the paid ad.';
                }
            }
        } elseif ($action === 'toggle_paid_ad') {
            $id = filter_input(INPUT_POST, 'paid_ad_id', FILTER_VALIDATE_INT);
            $isEnabled = ($_POST['is_enabled'] ?? '0') === '1' ? 1 : 0;
            if ($id) {
                $pdo->prepare('UPDATE paid_ads SET is_enabled = ? WHERE id = ?')->execute([$isEnabled, $id]);
                $message = 'Paid ad status updated.';
            }
        } elseif ($action === 'delete_paid_ad') {
            $id = filter_input(INPUT_POST, 'paid_ad_id', FILTER_VALIDATE_INT);
            if ($id) {
                $pdo->prepare('DELETE FROM paid_ads WHERE id = ?')->execute([$id]);
                $message = 'Paid ad deleted successfully.';
            }
        }

        if (in_array($action, ['add', 'update'], true)) {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $name = trim($_POST['name'] ?? '');
            $adType = $_POST['ad_type'] ?? 'image';
            $placement = $_POST['placement'] ?? 'header';
            $contentUrl = trim($_POST['content_url'] ?? '');
            $adCode = trim($_POST['ad_code'] ?? '');
            $existingUrl = trim($_POST['existing_url'] ?? '');
            $isEnabled = isset($_POST['is_enabled']) ? 1 : 0;

            if ($name === '') {
                $error = 'Ad name is required.';
            } elseif (!array_key_exists($placement, $placements)) {
                $error = 'Choose a valid ad placement.';
            } elseif (!in_array($adType, ['image', 'video', 'html'], true)) {
                $error = 'Choose a valid ad type.';
            } else {
                if ($adType === 'image' && !empty($_FILES['ad_file']['name']) && $_FILES['ad_file']['error'] === UPLOAD_ERR_OK) {
                    $allowed = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'gif' => 'image/gif', 'webp' => 'image/webp'];
                    $extension = strtolower(pathinfo($_FILES['ad_file']['name'], PATHINFO_EXTENSION));
                    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($_FILES['ad_file']['tmp_name']);

                    if (!isset($allowed[$extension]) || $allowed[$extension] !== $mime) {
                        $error = 'Only JPG, PNG, GIF, or WebP ad images are allowed.';
                    } elseif ($_FILES['ad_file']['size'] > 10 * 1024 * 1024) {
                        $error = 'Ad image must be 10 MB or smaller.';
                    } else {
                        $uploadDir = __DIR__ . '/../uploads/ads';
                        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
                            $error = 'Could not create the ad upload directory.';
                        } else {
                            $filename = 'ad_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $extension;
                            if (move_uploaded_file($_FILES['ad_file']['tmp_name'], $uploadDir . '/' . $filename)) {
                                $contentUrl = 'uploads/ads/' . $filename;
                            } else {
                                $error = 'Could not save the ad image.';
                            }
                        }
                    }
                } elseif (!empty($_FILES['ad_file']['name'])) {
                    $error = 'The ad image upload failed.';
                }

                if ($adType === 'image' && $contentUrl === '' && $existingUrl !== '') {
                    $contentUrl = $existingUrl;
                }
                if ($adType === 'html') {
                    $contentUrl = null;
                    if ($adCode === '') {
                        $error = 'HTML/JS ad code is required.';
                    }
                } else {
                    $adCode = null;
                    if ($contentUrl === '') {
                        $error = 'Provide an image or video URL.';
                    }
                }

                if ($error === '') {
                    try {
                        if ($action === 'add') {
                            $stmt = $pdo->prepare(
                                'INSERT INTO custom_ads (name, ad_type, content_url, ad_code, placement, is_enabled) VALUES (?, ?, ?, ?, ?, ?)'
                            );
                            $stmt->execute([$name, $adType, $contentUrl, $adCode, $placement, $isEnabled]);
                            $message = 'Advertisement created successfully.';
                        } else {
                            $stmt = $pdo->prepare(
                                'UPDATE custom_ads SET name=?, ad_type=?, content_url=?, ad_code=?, placement=?, is_enabled=? WHERE id=?'
                            );
                            $stmt->execute([$name, $adType, $contentUrl, $adCode, $placement, $isEnabled, $id]);
                            $message = 'Advertisement updated successfully.';
                        }
                    } catch (PDOException $e) {
                        error_log('ad-settings save error: ' . $e->getMessage());
                        $error = 'Could not save the advertisement.';
                    }
                }
            }
        } elseif ($action === 'toggle') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $pdo->prepare('UPDATE custom_ads SET is_enabled = 1 - is_enabled WHERE id = ?')->execute([$id]);
                $message = 'Advertisement status updated.';
            }
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if ($id) {
                $stmt = $pdo->prepare('SELECT content_url FROM custom_ads WHERE id = ?');
                $stmt->execute([$id]);
                $ad = $stmt->fetch();
                $pdo->prepare('DELETE FROM custom_ads WHERE id = ?')->execute([$id]);
                if ($ad && str_starts_with($ad['content_url'] ?? '', 'uploads/ads/')) {
                    $path = __DIR__ . '/../' . $ad['content_url'];
                    if (str_starts_with(realpath($path) ?: '', realpath(__DIR__ . '/../uploads') ?: '') && is_file($path)) {
                        unlink($path);
                    }
                }
                $message = 'Advertisement deleted successfully.';
            }
        }
    }
}

$editAd = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT * FROM custom_ads WHERE id = ?');
    $stmt->execute([$editId]);
    $editAd = $stmt->fetch();
}

$ads = $pdo->query('SELECT * FROM custom_ads ORDER BY created_at DESC, id DESC')->fetchAll();
$paidAds = $pdo->query('SELECT * FROM paid_ads ORDER BY created_at DESC, id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Ad Manager</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * { box-sizing: border-box; }
        body { margin:0; font-family:Inter,sans-serif; background:#f1f5f9; color:#1e293b; }
        .shell { max-width:1180px; margin:0 auto; padding:32px 20px 60px; }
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
        .field input, .field textarea, .field select { width:100%; border:1px solid #cbd5e1; border-radius:10px; padding:11px 12px; font:500 14px Inter,sans-serif; background:#fff; }
        .field textarea { min-height:110px; resize:vertical; font-family:ui-monospace,monospace; }
        .field input:focus, .field textarea:focus, .field select:focus { border-color:#5D5CDE; outline:none; box-shadow:0 0 0 3px rgba(93,92,222,.1); }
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
        <div><h1><i class="fa-solid fa-bullhorn"></i> Ad Manager</h1><p>Create and manage image, video, and HTML advertisements.</p></div>
        <div class="topbar-actions">
            <a class="btn" href="index.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a class="btn" href="popup-settings.php"><i class="fa-solid fa-window-restore"></i> Popups</a>
            <a class="btn" href="../setup_admin.php"><i class="fa-solid fa-user-shield"></i> Admins</a>
        </div>
    </header>
    <?php if ($message): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>

    <div class="grid">
        <section class="card">
            <div class="card-header">
                <h2><i class="fa-solid fa-<?php echo $editAd ? 'pen-to-square' : 'plus'; ?>"></i> <?php echo $editAd ? 'Edit Advertisement' : 'Add Advertisement'; ?></h2>
                <?php if ($editAd): ?><a class="btn" href="ad-settings.php">Cancel</a><?php endif; ?>
            </div>
            <form class="form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="<?php echo $editAd ? 'update' : 'add'; ?>">
                <?php if ($editAd): ?>
                    <input type="hidden" name="id" value="<?php echo (int)$editAd['id']; ?>">
                    <input type="hidden" name="existing_url" value="<?php echo htmlspecialchars($editAd['content_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>">
                <?php endif; ?>
                <div class="field"><label for="name">Ad Name</label><input id="name" name="name" required value="<?php echo htmlspecialchars($editAd['name'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="Homepage Banner"></div>
                <div class="field"><label for="ad_type">Ad Type</label><select id="ad_type" name="ad_type" onchange="toggleAdFields()">
                    <option value="image" <?php echo ($editAd['ad_type'] ?? 'image') === 'image' ? 'selected' : ''; ?>>Image</option>
                    <option value="video" <?php echo ($editAd['ad_type'] ?? '') === 'video' ? 'selected' : ''; ?>>Video URL</option>
                    <option value="html" <?php echo ($editAd['ad_type'] ?? '') === 'html' ? 'selected' : ''; ?>>HTML / JS Code</option>
                </select></div>
                <div class="field"><label for="placement">Placement</label><select id="placement" name="placement">
                    <?php foreach ($placements as $value => $label): ?>
                        <option value="<?php echo htmlspecialchars($value); ?>" <?php echo ($editAd['placement'] ?? 'header') === $value ? 'selected' : ''; ?>><?php echo htmlspecialchars($label); ?></option>
                    <?php endforeach; ?>
                </select></div>
                <div class="field" id="imageField"><label for="ad_file">Ad Image</label><input id="ad_file" name="ad_file" type="file" accept="image/jpeg,image/png,image/gif,image/webp"></div>
                <div class="field" id="urlField"><label for="content_url">Image / Video URL</label><input id="content_url" name="content_url" type="url" value="<?php echo htmlspecialchars($editAd['content_url'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="https://example.com/ad.jpg"></div>
                <div class="field" id="codeField" style="display:none"><label for="ad_code">HTML / JavaScript Code</label><textarea id="ad_code" name="ad_code" placeholder="<div>Ad code</div>"><?php echo htmlspecialchars($editAd['ad_code'] ?? '', ENT_QUOTES, 'UTF-8'); ?></textarea></div>
                <label class="check"><input type="checkbox" name="is_enabled" <?php echo !$editAd || (int)$editAd['is_enabled'] === 1 ? 'checked' : ''; ?>> Enabled advertisement</label>
                <div style="margin-top:16px"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-<?php echo $editAd ? 'floppy-disk' : 'plus'; ?>"></i> <?php echo $editAd ? 'Save Changes' : 'Add Advertisement'; ?></button></div>
            </form>
        </section>

        <section class="card">
            <div class="card-header"><h2><i class="fa-solid fa-list"></i> Advertisements</h2><span style="color:#64748b;font-size:13px"><?php echo count($ads); ?> total</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Ad</th><th>Placement</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($ads as $ad): ?>
                        <tr>
                            <td>
                                <?php if ($ad['ad_type'] === 'image' && !empty($ad['content_url'])): ?><img class="preview" src="<?php echo str_starts_with($ad['content_url'], 'uploads/') ? '../' . htmlspecialchars($ad['content_url'], ENT_QUOTES, 'UTF-8') : htmlspecialchars($ad['content_url'], ENT_QUOTES, 'UTF-8'); ?>" alt=""><?php endif; ?>
                                <strong><?php echo htmlspecialchars($ad['name'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <span style="color:#64748b"><?php echo htmlspecialchars(strtoupper($ad['ad_type']), ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($placements[$ad['placement']] ?? $ad['placement'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="status <?php echo (int)$ad['is_enabled'] === 1 ? 'status-active' : 'status-inactive'; ?>"><i class="fa-solid fa-<?php echo (int)$ad['is_enabled'] === 1 ? 'circle-check' : 'circle-pause'; ?>"></i><?php echo (int)$ad['is_enabled'] === 1 ? 'Enabled' : 'Disabled'; ?></span></td>
                            <td><div class="actions">
                                <a class="btn" href="ad-settings.php?edit=<?php echo (int)$ad['id']; ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                                <form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$ad['id']; ?>"><button class="btn" type="submit"><i class="fa-solid fa-power-off"></i> <?php echo (int)$ad['is_enabled'] === 1 ? 'Disable' : 'Enable'; ?></button></form>
                                <form method="post" style="display:inline" onsubmit="return confirm('Delete this advertisement?')"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$ad['id']; ?>"><button class="btn btn-danger" type="submit"><i class="fa-solid fa-trash"></i> Delete</button></form>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
    <section class="card" style="margin-top:20px">
        <div class="card-header">
            <h2><i class="fa-solid fa-money-check-dollar"></i> Paid Ad Networks</h2>
            <span style="color:#64748b;font-size:13px"><?php echo count($paidAds); ?> total</span>
        </div>
        <div class="grid" style="grid-template-columns:340px minmax(0,1fr)">
            <form class="form" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="add_paid_ad">
                <div class="field"><label for="paid_ad_name">Ad Name</label><input id="paid_ad_name" name="ad_name" required placeholder="Header Network Ad"></div>
                <div class="field"><label for="paid_banner_size">Banner Size</label><input id="paid_banner_size" name="banner_size" required placeholder="728x90 / 300x250 / responsive"></div>
                <div class="field">
                    <label for="paid_placement">Placement</label>
                    <select id="paid_placement" name="placement" required>
                        <option value="">Select placement</option>
                        <?php foreach ($paidAdPlacements as $value => $label): ?>
                            <option value="<?php echo htmlspecialchars($value); ?>"><?php echo htmlspecialchars($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field"><label for="paid_ad_code">JavaScript / Iframe Ad Code</label><textarea id="paid_ad_code" name="ad_code" required placeholder="<script>...</script>"></textarea></div>
                <button class="btn btn-primary" type="submit"><i class="fa-solid fa-plus"></i> Add Paid Ad</button>
            </form>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Paid Ad</th><th>Placement</th><th>Status</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($paidAds as $paidAd): ?>
                        <tr>
                            <td>
                                <strong><?php echo htmlspecialchars($paidAd['ad_name'], ENT_QUOTES, 'UTF-8'); ?></strong><br>
                                <span style="color:#64748b"><?php echo htmlspecialchars($paidAd['banner_size'], ENT_QUOTES, 'UTF-8'); ?></span>
                            </td>
                            <td><?php echo htmlspecialchars($paidAdPlacements[$paidAd['placement']] ?? $paidAd['placement'], ENT_QUOTES, 'UTF-8'); ?></td>
                            <td><span class="status <?php echo (int)$paidAd['is_enabled'] === 1 ? 'status-active' : 'status-inactive'; ?>"><?php echo (int)$paidAd['is_enabled'] === 1 ? 'Enabled' : 'Disabled'; ?></span></td>
                            <td>
                                <div class="actions">
                                    <form method="post" style="display:inline">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="toggle_paid_ad">
                                        <input type="hidden" name="paid_ad_id" value="<?php echo (int)$paidAd['id']; ?>">
                                        <input type="hidden" name="is_enabled" value="<?php echo (int)$paidAd['is_enabled'] === 1 ? '0' : '1'; ?>">
                                        <button class="btn" type="submit"><?php echo (int)$paidAd['is_enabled'] === 1 ? 'Disable' : 'Enable'; ?></button>
                                    </form>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Delete this paid ad?')">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                                        <input type="hidden" name="action" value="delete_paid_ad">
                                        <input type="hidden" name="paid_ad_id" value="<?php echo (int)$paidAd['id']; ?>">
                                        <button class="btn btn-danger" type="submit"><i class="fa-solid fa-trash"></i> Delete</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </section>
</main>
<script>
function toggleAdFields() {
    const type = document.getElementById('ad_type').value;
    document.getElementById('imageField').style.display = type === 'image' ? 'block' : 'none';
    document.getElementById('urlField').style.display = type === 'image' || type === 'video' ? 'block' : 'none';
    document.getElementById('codeField').style.display = type === 'html' ? 'block' : 'none';
}
toggleAdFields();
</script>
</body>
</html>
