<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/auth_service.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$profile = auth_get_profile($userId);
$message = null;
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $section = $_POST['section'] ?? '';
        if ($section === 'profile') {
            $result = auth_update_profile($userId, [
                'name' => $_POST['name'] ?? '',
                'currency' => $_POST['currency'] ?? 'USD',
                'locale' => $_POST['locale'] ?? 'en-US',
            ]);
            if ($result['success']) {
                $message = 'Profile updated.';
                $profile = auth_get_profile($userId);
            } else {
                $error = implode(' ', $result['errors']);
            }
        } elseif ($section === 'password') {
            $result = auth_change_password(
                $userId,
                $_POST['current_password'] ?? '',
                $_POST['new_password'] ?? ''
            );
            if ($result['success']) {
                $message = 'Password changed successfully.';
            } else {
                $error = implode(' ', $result['errors']);
            }
        } elseif ($section === 'security') {
            $twoFactor = isset($_POST['two_factor']) && $_POST['two_factor'] === '1';
            $alerts = isset($_POST['alerts']) && $_POST['alerts'] === '1';
            $result = auth_update_security_settings($userId, $twoFactor, $alerts);
            if ($result['success']) {
                $message = 'Security preferences updated.';
            } else {
                $error = 'Could not update security settings.';
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Settings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="public/css/styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
</head>
<body>
<div class="app-shell">
    <aside class="sidebar">
        <div class="sidebar-header">
            <div class="brand-logo">FH</div>
            <div>
                <div style="font-size:0.95rem;font-weight:600;">FinanceHub</div>
                <div style="font-size:0.8rem;color:#6b7280;">Hi, <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'User'); ?></div>
            </div>
        </div>
        <nav class="sidebar-nav">
            <div class="nav-section-title">Overview</div>
            <a href="dashboard.php" class="nav-link">
                <span class="icon">📊</span>
                Dashboard
            </a>
            <a href="accounts.php" class="nav-link">
                <span class="icon">💳</span>
                Accounts
            </a>
            <a href="transactions.php" class="nav-link">
                <span class="icon">📜</span>
                Transactions
            </a>
            <a href="crypto.php" class="nav-link">
                <span class="icon">🪙</span>
                Crypto Portfolio
            </a>
            <a href="savings.php" class="nav-link">
                <span class="icon">🏦</span>
                Savings
            </a>
            <a href="loans.php" class="nav-link">
                <span class="icon">🏠</span>
                Loans &amp; Mortgages
            </a>
            <a href="analytics.php" class="nav-link">
                <span class="icon">📈</span>
                Analytics
            </a>
            <a href="assistant.php" class="nav-link">
                <span class="icon">🤖</span>
                AI Assistant
            </a>
            <a href="settings.php" class="nav-link active">
                <span class="icon">⚙️</span>
                Settings
            </a>
        </nav>
        <div class="sidebar-footer">
            <div>Secure session active</div>
            <form method="post" action="logout.php">
                <button type="submit" class="btn-secondary">Sign out</button>
            </form>
        </div>
    </aside>

    <main class="app-main">
        <header class="app-header">
            <div class="app-header-title">
                <h1>Settings</h1>
                <p>Manage your profile, password, and security preferences.</p>
            </div>
        </header>

        <?php if ($error): ?>
            <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
        <?php endif; ?>
        <?php if ($message): ?>
            <p style="color:#bbf7d0;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($message); ?></p>
        <?php endif; ?>

        <section class="grid-3">
            <div class="card">
                <div class="card-header">
                    <h3>Profile</h3>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="section" value="profile">
                    <div class="form-group">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" required value="<?php echo htmlspecialchars($profile['name'] ?? ''); ?>">
                    </div>
                    <div class="form-group">
                        <label>Email (read-only)</label>
                        <input type="email" value="<?php echo htmlspecialchars($profile['email'] ?? ''); ?>" disabled>
                    </div>
                    <div class="form-group">
                        <label for="currency">Default currency</label>
                        <select id="currency" name="currency">
                            <?php
                            $currency = $profile['currency'] ?? 'USD';
                            foreach (['USD','EUR','GBP','NGN'] as $c): ?>
                                <option value="<?php echo $c; ?>" <?php echo $currency === $c ? 'selected' : ''; ?>>
                                    <?php echo $c; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="locale">Locale</label>
                        <select id="locale" name="locale">
                            <?php
                            $locale = $profile['locale'] ?? 'en-US';
                            foreach (['en-US','en-GB','en-NG'] as $loc): ?>
                                <option value="<?php echo $loc; ?>" <?php echo $locale === $loc ? 'selected' : ''; ?>>
                                    <?php echo $loc; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <button type="submit" class="btn-primary">Save profile</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Password</h3>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="section" value="password">
                    <div class="form-group">
                        <label for="current_password">Current password</label>
                        <input type="password" id="current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="form-group">
                        <label for="new_password">New password (min 8 chars)</label>
                        <input type="password" id="new_password" name="new_password" required autocomplete="new-password">
                    </div>
                    <button type="submit" class="btn-primary">Change password</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Security & notifications</h3>
                </div>
                <?php
                $twoFactor = !empty($profile['two_factor_enabled']);
                $alerts = !empty($profile['alerts_enabled']);
                ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="section" value="security">
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="two_factor" value="1" <?php echo $twoFactor ? 'checked' : ''; ?>>
                            Enable simulated two-factor authentication
                        </label>
                    </div>
                    <div class="form-group">
                        <label>
                            <input type="checkbox" name="alerts" value="1" <?php echo $alerts ? 'checked' : ''; ?>>
                            Receive email-style alerts for unusual activity
                        </label>
                    </div>
                    <button type="submit" class="btn-primary">Save security settings</button>
                </form>
            </div>
        </section>
    </main>
</div>
</body>
</html>

