<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/accounts_service.php';
require_login();

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $result = accounts_create(
            $userId,
            (string)($_POST['account_name'] ?? ''),
            (string)($_POST['type'] ?? ''),
            (string)($_POST['currency'] ?? 'USD'),
            (float)($_POST['balance'] ?? 0)
        );
        if (!$result['success']) {
            $error = implode(' ', $result['errors']);
        }
    }
}

$accounts = accounts_get_all($userId);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Banking accounts</title>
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
            <a href="accounts.php" class="nav-link active">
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
            <a href="settings.php" class="nav-link">
                <span class="icon">⚙️</span>
                Settings
            </a>
            <?php if (current_user_role() === 'admin'): ?>
                <div class="nav-section-title">Admin</div>
                <a href="admin.php" class="nav-link">
                    <span class="icon">🛠</span>
                    Admin
                </a>
            <?php endif; ?>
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
                <h1>Banking accounts</h1>
                <p>Manage multi-currency current, savings, and card accounts.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Add new account</h3>
                </div>
                <?php if (!empty($error)): ?>
                    <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <div class="form-group">
                        <label for="account_name">Account name</label>
                        <input type="text" id="account_name" name="account_name" required placeholder="e.g. Main current account">
                    </div>
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select id="type" name="type" required>
                            <option value="">Select type</option>
                            <option value="current">Current</option>
                            <option value="savings">Savings</option>
                            <option value="card">Card</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="currency">Currency</label>
                        <select id="currency" name="currency">
                            <option value="USD">USD</option>
                            <option value="EUR">EUR</option>
                            <option value="GBP">GBP</option>
                            <option value="NGN">NGN</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="balance">Initial balance</label>
                        <input type="number" step="0.01" id="balance" name="balance" value="0">
                    </div>
                    <button type="submit" class="btn-primary">Create account</button>
                </form>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Your accounts</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Currency</th>
                        <th>Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($accounts): ?>
                        <?php foreach ($accounts as $acc): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($acc['account_name']); ?></td>
                                <td><?php echo htmlspecialchars(ucfirst($acc['type'])); ?></td>
                                <td><?php echo htmlspecialchars($acc['currency']); ?></td>
                                <td>$<?php echo number_format((float)$acc['balance'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="color:#6b7280;">No accounts yet. Add your first account to get started.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>

