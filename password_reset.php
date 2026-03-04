<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/auth_service.php';

if (is_logged_in()) {
    header('Location: ' . APP_BASE_URL . '/dashboard.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $token = (string)($_POST['token'] ?? '');
        $password = (string)($_POST['password'] ?? '');
        $result = auth_reset_password($token, $password);
        if ($result['success']) {
            $success = 'Your password has been reset. You can now sign in.';
        } else {
            $error = implode(' ', $result['errors']);
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Set new password</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="public/css/styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body class="auth-body">
<div class="auth-container">
    <div class="auth-brand">
        <div class="brand-logo">FP</div>
        <div>
            <h1>Create a new password</h1>
            <p>Paste the reset token and choose a strong password.</p>
        </div>
    </div>

    <div class="auth-card">
        <h2>Set new password</h2>
        <p class="auth-subtitle">Tokens are valid for 1 hour.</p>
        <?php if (!empty($error)): ?>
            <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (!empty($success)): ?>
            <p style="color:#bbf7d0;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($success); ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="form-group">
                <label for="token">Reset token</label>
                <input type="text" id="token" name="token" required>
            </div>
            <div class="form-group">
                <label for="password">New password (min 8 chars)</label>
                <input type="password" id="password" name="password" required autocomplete="new-password">
            </div>
            <button type="submit" class="btn-primary">Update password</button>
        </form>
        <p class="auth-switch">
            Go back to
            <a href="login.php">sign in</a>
        </p>
    </div>
</div>
</body>
</html>

