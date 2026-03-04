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
        $email = (string)($_POST['email'] ?? '');
        $result = auth_initiate_password_reset($email);
        if ($result['success']) {
            // For demo/academic purposes we display the token instead of emailing it.
            $info = 'Password reset token (for demo): ' . htmlspecialchars($result['token'], ENT_QUOTES, 'UTF-8');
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
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Password recovery</title>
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
            <h1>Reset your password</h1>
            <p>Enter your account email to request a reset token.</p>
        </div>
    </div>

    <div class="auth-card">
        <h2>Password recovery</h2>
        <p class="auth-subtitle">Use the token below on the reset form.</p>
        <?php if (!empty($error)): ?>
            <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if (!empty($info)): ?>
            <p style="color:#a5b4fc;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo $info; ?></p>
        <?php endif; ?>
        <form method="post">
            <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
            <div class="form-group">
                <label for="email">Email</label>
                <input type="email" id="email" name="email" required autocomplete="email">
            </div>
            <button type="submit" class="btn-primary">Request reset token</button>
        </form>
        <p class="auth-switch">
            Remembered your password?
            <a href="login.php">Back to sign in</a>
        </p>
    </div>
</div>
</body>
</html>

