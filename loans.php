<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/loans_service.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$pdo = get_db_connection();

$simulation = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $principal = (float)($_POST['principal'] ?? 0);
        $rate = (float)($_POST['rate'] ?? 0);
        $years = (int)($_POST['tenure_years'] ?? 0);
        $productName = trim((string)($_POST['product_name'] ?? 'Loan'));

        $simulation = loans_simulate($principal, $rate, $years);
        if (!$simulation['success']) {
            $error = implode(' ', $simulation['errors']);
        } else {
            $stmt = $pdo->prepare('
                INSERT INTO loans (user_id, product_name, principal, interest_rate, tenure_years, monthly_payment, outstanding_principal, next_due_date, status, created_at)
                VALUES (:uid, :name, :principal, :rate, :tenure, :emi, :outstanding, DATE_ADD(CURDATE(), INTERVAL 30 DAY), :status, NOW())
            ');
            $stmt->execute([
                'uid' => $userId,
                'name' => $productName === '' ? 'Simulated loan' : $productName,
                'principal' => $principal,
                'rate' => $rate,
                'tenure' => $years,
                'emi' => $simulation['emi'],
                'outstanding' => $principal,
                'status' => 'Healthy',
            ]);
            $success = 'Loan simulation saved.';
        }
    }
}

$stmt = $pdo->prepare('SELECT id, product_name, principal, interest_rate, tenure_years, monthly_payment, outstanding_principal, next_due_date, status FROM loans WHERE user_id = :uid ORDER BY created_at DESC');
$stmt->execute(['uid' => $userId]);
$loans = $stmt->fetchAll() ?: [];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Loans &amp; Mortgages</title>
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
            <a href="loans.php" class="nav-link active">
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
                <h1>Loans &amp; Mortgages</h1>
                <p>Simulate repayment schedules and track your EMI exposure.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Loan simulator</h3>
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
                        <label for="product_name">Product name</label>
                        <input type="text" id="product_name" name="product_name" placeholder="e.g. Home mortgage">
                    </div>
                    <div class="form-group">
                        <label for="principal">Principal (USD)</label>
                        <input type="number" step="0.01" id="principal" name="principal" required>
                    </div>
                    <div class="form-group">
                        <label for="rate">Interest rate (annual %)</label>
                        <input type="number" step="0.01" id="rate" name="rate" required>
                    </div>
                    <div class="form-group">
                        <label for="tenure_years">Term (years)</label>
                        <input type="number" id="tenure_years" name="tenure_years" required>
                    </div>
                    <button type="submit" class="btn-primary">Calculate &amp; save</button>
                </form>

                <?php if ($simulation && $simulation['success']): ?>
                    <div style="margin-top:1rem;font-size:0.9rem;">
                        <div><strong>Monthly payment:</strong> $<?php echo number_format($simulation['emi'], 2); ?></div>
                        <div><strong>Total payable:</strong> $<?php echo number_format($simulation['total_payable'], 2); ?></div>
                        <div><strong>Total interest:</strong> $<?php echo number_format($simulation['total_interest'], 2); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Amortization (first 12 months)</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Month</th>
                        <th>Payment</th>
                        <th>Principal</th>
                        <th>Interest</th>
                        <th>Balance</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($simulation && $simulation['success']): ?>
                        <?php foreach (array_slice($simulation['schedule'], 0, 12) as $row): ?>
                            <tr>
                                <td><?php echo (int)$row['month']; ?></td>
                                <td>$<?php echo number_format($row['payment'], 2); ?></td>
                                <td>$<?php echo number_format($row['principal'], 2); ?></td>
                                <td>$<?php echo number_format($row['interest'], 2); ?></td>
                                <td>$<?php echo number_format($row['balance'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="color:#6b7280;">Run a simulation to see the amortization schedule.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <section>
            <div class="card">
                <div class="card-header">
                    <h3>Saved loans</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Product</th>
                        <th>Principal</th>
                        <th>Rate</th>
                        <th>Term</th>
                        <th>Monthly EMI</th>
                        <th>Outstanding</th>
                        <th>Next due</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($loans): ?>
                        <?php foreach ($loans as $loan): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($loan['product_name']); ?></td>
                                <td>$<?php echo number_format((float)$loan['principal'], 2); ?></td>
                                <td><?php echo number_format((float)$loan['interest_rate'], 2); ?>%</td>
                                <td><?php echo (int)$loan['tenure_years']; ?>y</td>
                                <td>$<?php echo number_format((float)$loan['monthly_payment'], 2); ?></td>
                                <td>$<?php echo number_format((float)$loan['outstanding_principal'], 2); ?></td>
                                <td><?php echo htmlspecialchars($loan['next_due_date']); ?></td>
                                <td><span class="status-pill <?php echo $loan['status'] === 'Healthy' ? 'success' : 'info'; ?>"><?php echo htmlspecialchars($loan['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="color:#6b7280;">No saved loans yet. Run a simulation to create one.</td>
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

