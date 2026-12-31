<?php
require_once 'includes/config.php';
require_once 'includes/auth.php';

if (!checkSessionTimeout() || !isAdminLoggedIn()) {
    header('Location: admin/login.php');
    exit;
}

$currentAdmin = getCurrentAdmin();
$message = '';
$error = '';

if (empty($_SESSION['setup_admin_csrf'])) {
    $_SESSION['setup_admin_csrf'] = bin2hex(random_bytes(32));
}
$csrfToken = $_SESSION['setup_admin_csrf'];

function validUsername(string $value): bool {
    return strlen($value) >= 3 && strlen($value) <= 100
        && preg_match('/^[A-Za-z0-9_.-]+$/', $value);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
        $error = 'Invalid security token. Refresh the page and try again.';
    } else {
        $action = $_POST['action'] ?? '';

        if (in_array($action, ['add', 'update'], true)) {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            $username = trim($_POST['username'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $password = $_POST['password'] ?? '';
            $isActive = isset($_POST['is_active']) ? 1 : 0;

            if (!validUsername($username)) {
                $error = 'Username must be 3-100 characters: letters, numbers, dots, underscores, or hyphens.';
            } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
                $error = 'Enter a valid email address.';
            } elseif (($action === 'add' && strlen($password) < 8) || ($action === 'update' && $password !== '' && strlen($password) < 8)) {
                $error = 'Password must be at least 8 characters.';
            } else {
                try {
                    if ($action === 'update' && $id) {
                        $stmt = $pdo->prepare('SELECT id FROM admin_users WHERE id = ?');
                        $stmt->execute([$id]);
                        $existing = $stmt->fetch();
                        if (!$existing) {
                            $error = 'Admin account not found.';
                        } elseif ((int)$id === (int)$currentAdmin['id'] && $isActive === 0) {
                            $error = 'You cannot deactivate your own account.';
                        } elseif ($password === '') {
                            $stmt = $pdo->prepare('UPDATE admin_users SET username=?, email=?, is_active=? WHERE id=?');
                            $stmt->execute([$username, $email, $isActive, $id]);
                            $message = 'Admin account updated.';
                        } else {
                            $stmt = $pdo->prepare('UPDATE admin_users SET username=?, email=?, password=?, is_active=? WHERE id=?');
                            $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $isActive, $id]);
                            $message = 'Admin account and password updated.';
                        }
                    } elseif ($action === 'add') {
                        $stmt = $pdo->prepare('INSERT INTO admin_users (username, email, password, is_active) VALUES (?, ?, ?, ?)');
                        $stmt->execute([$username, $email, password_hash($password, PASSWORD_DEFAULT), $isActive]);
                        $message = 'Admin account created.';
                    }
                } catch (PDOException $e) {
                    if ((int)($e->errorInfo[1] ?? 0) === 1062) {
                        $error = 'That username or email is already in use.';
                    } else {
                        error_log('setup_admin error: ' . $e->getMessage());
                        $error = 'Unable to save the admin account.';
                    }
                }
            }
        } elseif ($action === 'toggle') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                $error = 'Invalid admin account.';
            } elseif ((int)$id === (int)$currentAdmin['id']) {
                $error = 'You cannot deactivate or reactivate your own account.';
            } else {
                $pdo->prepare('UPDATE admin_users SET is_active = 1 - is_active WHERE id = ?')->execute([$id]);
                $message = 'Admin status updated.';
            }
        } elseif ($action === 'delete') {
            $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
            if (!$id) {
                $error = 'Invalid admin account.';
            } elseif ((int)$id === (int)$currentAdmin['id']) {
                $error = 'You cannot delete your currently logged-in account.';
            } else {
                $activeCount = (int)$pdo->query('SELECT COUNT(*) FROM admin_users WHERE is_active = 1')->fetchColumn();
                $stmt = $pdo->prepare('SELECT is_active FROM admin_users WHERE id = ?');
                $stmt->execute([$id]);
                $target = $stmt->fetch();
                if (!$target) {
                    $error = 'Admin account not found.';
                } elseif ((int)$target['is_active'] === 1 && $activeCount <= 1) {
                    $error = 'Cannot delete the last active administrator.';
                } else {
                    $pdo->prepare('DELETE FROM admin_users WHERE id = ?')->execute([$id]);
                    $message = 'Admin account deleted.';
                }
            }
        }
    }
}

$editUser = null;
$editId = filter_input(INPUT_GET, 'edit', FILTER_VALIDATE_INT);
if ($editId) {
    $stmt = $pdo->prepare('SELECT id, username, email, is_active, last_login, created_at FROM admin_users WHERE id = ?');
    $stmt->execute([$editId]);
    $editUser = $stmt->fetch();
}

$admins = $pdo->query('SELECT id, username, email, is_active, login_attempts, last_login, created_at FROM admin_users ORDER BY created_at DESC, id DESC')->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Management</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css">
    <style>
        * { box-sizing:border-box; }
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
        .field input { width:100%; height:46px; padding:0 12px; border:1px solid #cbd5e1; border-radius:10px; font:500 14px Inter,sans-serif; }
        .field input:focus { border-color:#5D5CDE; outline:none; box-shadow:0 0 0 3px rgba(93,92,222,.1); }
        .check { display:flex; align-items:center; gap:8px; color:#64748b; font-size:14px; }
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
        .muted { color:#64748b; }
        @media (max-width:860px) { .grid { grid-template-columns:1fr; } }
    </style>
</head>
<body>
<main class="shell">
    <header class="topbar">
        <div><h1><i class="fa-solid fa-user-shield"></i> Admin Management</h1><p>Create, edit, activate, or remove administrator accounts.</p></div>
        <div class="topbar-actions">
            <a class="btn" href="admin/index.php"><i class="fa-solid fa-gauge-high"></i> Dashboard</a>
            <a class="btn" href="admin/popup-settings.php"><i class="fa-solid fa-window-restore"></i> Popups</a>
            <a class="btn" href="admin/ad-settings.php"><i class="fa-solid fa-bullhorn"></i> Ads</a>
        </div>
    </header>
    <?php if ($message): ?><div class="alert alert-success"><i class="fa-solid fa-circle-check"></i> <?php echo htmlspecialchars($message, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <?php if ($error): ?><div class="alert alert-error"><i class="fa-solid fa-circle-exclamation"></i> <?php echo htmlspecialchars($error, ENT_QUOTES, 'UTF-8'); ?></div><?php endif; ?>
    <div class="grid">
        <section class="card">
            <div class="card-header"><h2><i class="fa-solid fa-<?php echo $editUser ? 'pen-to-square' : 'user-plus'; ?>"></i> <?php echo $editUser ? 'Edit Admin' : 'Add New Admin'; ?></h2><?php if ($editUser): ?><a class="btn" href="setup_admin.php">Cancel</a><?php endif; ?></div>
            <form class="form" method="post">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>">
                <input type="hidden" name="action" value="<?php echo $editUser ? 'update' : 'add'; ?>">
                <?php if ($editUser): ?><input type="hidden" name="id" value="<?php echo (int)$editUser['id']; ?>"><?php endif; ?>
                <div class="field"><label for="username">Username</label><input id="username" name="username" required maxlength="100" value="<?php echo htmlspecialchars($editUser['username'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="admin_name"></div>
                <div class="field"><label for="email">Email</label><input id="email" name="email" type="email" required maxlength="255" value="<?php echo htmlspecialchars($editUser['email'] ?? '', ENT_QUOTES, 'UTF-8'); ?>" placeholder="admin@example.com"></div>
                <div class="field"><label for="password"><?php echo $editUser ? 'New Password (optional)' : 'Password'; ?></label><input id="password" name="password" type="password" <?php echo $editUser ? '' : 'required'; ?> minlength="8" placeholder="Minimum 8 characters"></div>
                <label class="check"><input type="checkbox" name="is_active" <?php echo !$editUser || (int)$editUser['is_active'] === 1 ? 'checked' : ''; ?>> Active account</label>
                <div style="margin-top:16px"><button class="btn btn-primary" type="submit"><i class="fa-solid fa-<?php echo $editUser ? 'floppy-disk' : 'plus'; ?>"></i> <?php echo $editUser ? 'Save Changes' : 'Add Admin'; ?></button></div>
            </form>
        </section>
        <section class="card">
            <div class="card-header"><h2><i class="fa-solid fa-users"></i> Administrators</h2><span class="muted"><?php echo count($admins); ?> accounts</span></div>
            <div class="table-wrap">
                <table>
                    <thead><tr><th>Admin</th><th>Status</th><th>Last Login</th><th>Actions</th></tr></thead>
                    <tbody>
                    <?php foreach ($admins as $admin): ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($admin['username'], ENT_QUOTES, 'UTF-8'); ?></strong><br><span class="muted"><?php echo htmlspecialchars($admin['email'], ENT_QUOTES, 'UTF-8'); ?></span></td>
                            <td><span class="status <?php echo (int)$admin['is_active'] === 1 ? 'status-active' : 'status-inactive'; ?>"><i class="fa-solid fa-<?php echo (int)$admin['is_active'] === 1 ? 'circle-check' : 'circle-pause'; ?>"></i><?php echo (int)$admin['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
                            <td class="muted"><?php echo $admin['last_login'] ? htmlspecialchars($admin['last_login'], ENT_QUOTES, 'UTF-8') : 'Never'; ?></td>
                            <td><div class="actions">
                                <a class="btn" href="setup_admin.php?edit=<?php echo (int)$admin['id']; ?>"><i class="fa-solid fa-pen"></i> Edit</a>
                                <?php if ((int)$admin['id'] !== (int)$currentAdmin['id']): ?>
                                    <form method="post" style="display:inline"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="id" value="<?php echo (int)$admin['id']; ?>"><button class="btn" type="submit"><i class="fa-solid fa-power-off"></i><?php echo (int)$admin['is_active'] === 1 ? 'Deactivate' : 'Activate'; ?></button></form>
                                    <form method="post" style="display:inline" onsubmit="return confirm('Delete this administrator account?')"><input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken, ENT_QUOTES, 'UTF-8'); ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="id" value="<?php echo (int)$admin['id']; ?>"><button class="btn btn-danger" type="submit"><i class="fa-solid fa-trash"></i> Delete</button></form>
                                <?php endif; ?>
                            </div></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</main>
</body>
</html>
