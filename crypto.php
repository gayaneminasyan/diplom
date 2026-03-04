<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require_login();

$pdo = get_db_connection();
$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $symbol = strtoupper(trim($_POST['symbol'] ?? ''));
        $amount = (float)($_POST['amount'] ?? 0);
        $price = (float)($_POST['purchase_price'] ?? 0);

        if ($symbol === '' || $amount <= 0 || $price <= 0) {
            $error = 'Symbol, amount, and purchase price are required.';
        } else {
            $currentValue = $amount * $price;
            $stmt = $pdo->prepare('INSERT INTO crypto_holdings (user_id, symbol, amount, purchase_price, current_value, created_at) VALUES (:uid, :symbol, :amount, :price, :value, NOW())');
            $stmt->execute([
                'uid' => $userId,
                'symbol' => $symbol,
                'amount' => $amount,
                'price' => $price,
                'value' => $currentValue,
            ]);
        }
    }
}

$stmt = $pdo->prepare('SELECT symbol, amount, purchase_price, current_value FROM crypto_holdings WHERE user_id = :uid ORDER BY created_at DESC');
$stmt->execute(['uid' => $userId]);
$holdings = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Crypto portfolio</title>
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
            <a href="crypto.php" class="nav-link active">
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
                <h1>Crypto portfolio</h1>
                <p>Track simulated holdings and cost basis across coins.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Add holding</h3>
                </div>
                <?php if (!empty($error)): ?>
                    <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <div class="form-group">
                        <label for="symbol">Symbol</label>
                        <input type="text" id="symbol" name="symbol" required placeholder="e.g. BTC, ETH">
                    </div>
                    <div class="form-group">
                        <label for="amount">Amount</label>
                        <input type="number" step="0.00000001" id="amount" name="amount" required>
                    </div>
                    <div class="form-group">
                        <label for="purchase_price">Purchase price (USD)</label>
                        <input type="number" step="0.01" id="purchase_price" name="purchase_price" required>
                    </div>
                    <button type="submit" class="btn-primary">Add holding</button>
                </form>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Your holdings</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Symbol</th>
                        <th>Amount</th>
                        <th>Cost basis</th>
                        <th>Current value</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($holdings): ?>
                        <?php foreach ($holdings as $h): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($h['symbol']); ?></td>
                                <td><?php echo number_format((float)$h['amount'], 8); ?></td>
                                <td>$<?php echo number_format((float)$h['purchase_price'], 2); ?></td>
                                <td>$<?php echo number_format((float)$h['current_value'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="color:#6b7280;">No holdings yet. Add a simulated position to start tracking.</td>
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

