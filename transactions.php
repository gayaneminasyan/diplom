<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/accounts_service.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$pdo = get_db_connection();

// Handle new transaction
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $type = (string)($_POST['type'] ?? 'income');
        $accountId = (int)($_POST['account_id'] ?? 0);
        $targetAccountId = isset($_POST['target_account_id']) ? (int)$_POST['target_account_id'] : null;
        $amount = (float)($_POST['amount'] ?? 0);
        $description = trim((string)($_POST['description'] ?? ''));

        if ($accountId <= 0 || $amount <= 0 || $description === '') {
            $error = 'Account, positive amount, and description are required.';
        } else {
            $txType = $type === 'income' ? 'deposit' : ($type === 'transfer' ? 'transfer' : 'withdrawal');
            $result = accounts_process_transaction(
                $userId,
                $accountId,
                $txType,
                $amount,
                $description,
                $targetAccountId
            );
            if (!$result['success']) {
                $error = implode(' ', $result['errors']);
            } else {
                $success = 'Transaction recorded successfully.';
            }
        }
    }
}

// Filters
$filters = [];
if (!empty($_GET['from'])) {
    $filters['from'] = $_GET['from'];
}
if (!empty($_GET['to'])) {
    $filters['to'] = $_GET['to'];
}
if (!empty($_GET['type'])) {
    $filters['type'] = $_GET['type'];
}
if (!empty($_GET['category'])) {
    $filters['category'] = $_GET['category'];
}

$transactions = accounts_get_transactions($userId, $filters);

// All accounts for dropdowns
$accounts = accounts_get_all($userId);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Transactions</title>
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
            <a href="transactions.php" class="nav-link active">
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
                <h1>Transactions</h1>
                <p>View and manage your income, expenses, and transfers.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Add transaction</h3>
                </div>
                <?php if (!empty($error)): ?>
                    <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <?php if (!empty($success)): ?>
                    <p style="color:#bbf7d0;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($success); ?></p>
                <?php endif; ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <div class="form-group">
                        <label for="type">Type</label>
                        <select id="type" name="type" required>
                            <option value="income">Income</option>
                            <option value="expense">Expense</option>
                            <option value="transfer">Transfer</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="account_id">From account</label>
                        <select id="account_id" name="account_id" required>
                            <option value="">Select account</option>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?php echo (int)$acc['id']; ?>">
                                    <?php echo htmlspecialchars($acc['account_name']) . ' (' . htmlspecialchars($acc['currency']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="target_account_id">To account (for transfers)</label>
                        <select id="target_account_id" name="target_account_id">
                            <option value="">None</option>
                            <?php foreach ($accounts as $acc): ?>
                                <option value="<?php echo (int)$acc['id']; ?>">
                                    <?php echo htmlspecialchars($acc['account_name']) . ' (' . htmlspecialchars($acc['currency']) . ')'; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="amount">Amount</label>
                        <input type="number" step="0.01" id="amount" name="amount" required>
                    </div>
                    <div class="form-group">
                        <label for="description">Description</label>
                        <input type="text" id="description" name="description" required placeholder="e.g. Salary, groceries, rent">
                    </div>
                    <button type="submit" class="btn-primary">Save transaction</button>
                </form>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Filters</h3>
                </div>
                <form method="get">
                    <div class="form-group">
                        <label for="from">From date</label>
                        <input type="date" id="from" name="from" value="<?php echo isset($filters['from']) ? htmlspecialchars($filters['from']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="to">To date</label>
                        <input type="date" id="to" name="to" value="<?php echo isset($filters['to']) ? htmlspecialchars($filters['to']) : ''; ?>">
                    </div>
                    <div class="form-group">
                        <label for="filter_type">Type</label>
                        <select id="filter_type" name="type">
                            <option value="">All</option>
                            <option value="income" <?php echo (isset($filters['type']) && $filters['type'] === 'income') ? 'selected' : ''; ?>>Income</option>
                            <option value="expense" <?php echo (isset($filters['type']) && $filters['type'] === 'expense') ? 'selected' : ''; ?>>Expense</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="category">Category</label>
                        <input type="text" id="category" name="category" value="<?php echo isset($filters['category']) ? htmlspecialchars($filters['category']) : ''; ?>" placeholder="e.g. Food, Transport">
                    </div>
                    <button type="submit" class="btn-primary">Apply filters</button>
                </form>
            </div>
        </section>

        <section>
            <div class="card">
                <div class="card-header">
                    <h3>Transaction history</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($transactions): ?>
                        <?php foreach ($transactions as $tx): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($tx['date']); ?></td>
                                <td><?php echo htmlspecialchars($tx['category']); ?></td>
                                <td><?php echo htmlspecialchars($tx['description']); ?></td>
                                <td style="color:<?php echo $tx['amount'] < 0 ? '#f97373' : '#4ade80'; ?>;">
                                    <?php echo $tx['amount'] < 0 ? '-' : '+'; ?>$<?php echo number_format(abs((float)$tx['amount']), 2); ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="4" style="color:#6b7280;">No transactions match your filters yet.</td>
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

