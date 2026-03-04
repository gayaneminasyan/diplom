<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require_login();

$pdo = get_db_connection();
$userId = (int)$_SESSION['user_id'];

$emiResult = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $mode = $_POST['mode'] ?? 'loan';
        if ($mode === 'loan') {
            $principal = (float)($_POST['principal'] ?? 0);
            $rate = (float)($_POST['rate'] ?? 0);
            $tenureYears = (int)($_POST['tenure_years'] ?? 0);

            if ($principal > 0 && $rate > 0 && $tenureYears > 0) {
                $monthlyRate = $rate / 12 / 100;
                $n = $tenureYears * 12;
                $emi = ($principal * $monthlyRate * pow(1 + $monthlyRate, $n)) / (pow(1 + $monthlyRate, $n) - 1);
                $totalPayable = $emi * $n;
                $totalInterest = $totalPayable - $principal;

                $emiResult = [
                    'principal' => $principal,
                    'rate' => $rate,
                    'tenure_years' => $tenureYears,
                    'emi' => $emi,
                    'total_payable' => $totalPayable,
                    'total_interest' => $totalInterest,
                ];

                $stmt = $pdo->prepare('INSERT INTO loans (user_id, product_name, principal, interest_rate, tenure_years, monthly_payment, outstanding_principal, next_due_date, status, created_at) VALUES (:uid, :name, :principal, :rate, :tenure, :emi, :outstanding, DATE_ADD(CURDATE(), INTERVAL 30 DAY), :status, NOW())');
                $stmt->execute([
                    'uid' => $userId,
                    'name' => 'Simulated loan',
                    'principal' => $principal,
                    'rate' => $rate,
                    'tenure' => $tenureYears,
                    'emi' => $emi,
                    'outstanding' => $principal,
                    'status' => 'Healthy',
                ]);
            } else {
                $error = 'Please enter valid principal, rate, and tenure.';
            }
        } else {
            $amount = (float)($_POST['savings_amount'] ?? 0);
            $rate = (float)($_POST['savings_rate'] ?? 0);
            $years = (int)($_POST['savings_years'] ?? 0);

            if ($amount > 0 && $rate > 0 && $years > 0) {
                $futureValue = $amount * pow(1 + $rate / 100, $years);
                $emiResult = [
                    'savings_amount' => $amount,
                    'savings_rate' => $rate,
                    'savings_years' => $years,
                    'savings_future_value' => $futureValue,
                ];
            } else {
                $error = 'Please enter valid savings parameters.';
            }
        }
    }
}

$stmt = $pdo->prepare('SELECT product_name, principal, interest_rate, tenure_years, monthly_payment, outstanding_principal, next_due_date, status FROM loans WHERE user_id = :uid ORDER BY created_at DESC');
$stmt->execute(['uid' => $userId]);
$loans = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Savings & loans</title>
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
            <div class="brand-logo">FP</div>
            <div>
                <div style="font-size:0.95rem;font-weight:600;">FinPlan OS</div>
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
                Banking accounts
            </a>
            <a href="crypto.php" class="nav-link">
                <span class="icon">🪙</span>
                Crypto portfolio
            </a>
            <a href="savings_loans.php" class="nav-link active">
                <span class="icon">🏦</span>
                Savings & loans
            </a>
            <a href="analytics.php" class="nav-link">
                <span class="icon">📈</span>
                Advanced analytics
            </a>
            <?php if (current_user_role() === 'admin'): ?>
                <div class="nav-section-title">Admin</div>
                <a href="admin.php" class="nav-link">
                    <span class="icon">🛠</span>
                    Admin panel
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
                <h1>Savings, loans & EMI</h1>
                <p>Run loan simulations and track amortization exposure.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Loan EMI calculator</h3>
                </div>
                <?php if (!empty($error)): ?>
                    <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="mode" value="loan">
                    <div class="form-group">
                        <label for="principal">Principal (USD)</label>
                        <input type="number" step="0.01" id="principal" name="principal" required>
                    </div>
                    <div class="form-group">
                        <label for="rate">Interest rate (annual %)</label>
                        <input type="number" step="0.01" id="rate" name="rate" required>
                    </div>
                    <div class="form-group">
                        <label for="tenure_years">Tenure (years)</label>
                        <input type="number" id="tenure_years" name="tenure_years" required>
                    </div>
                    <button type="submit" class="btn-primary">Calculate EMI & save</button>
                </form>

                <?php if ($emiResult && isset($emiResult['emi'])): ?>
                    <div style="margin-top:1rem;font-size:0.9rem;">
                        <div><strong>Monthly EMI:</strong> $<?php echo number_format($emiResult['emi'], 2); ?></div>
                        <div><strong>Total payable:</strong> $<?php echo number_format($emiResult['total_payable'], 2); ?></div>
                        <div><strong>Total interest:</strong> $<?php echo number_format($emiResult['total_interest'], 2); ?></div>
                    </div>
                <?php endif; ?>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Savings growth simulator</h3>
                </div>
                <form method="post">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="mode" value="savings">
                    <div class="form-group">
                        <label for="savings_amount">Initial savings (USD)</label>
                        <input type="number" step="0.01" id="savings_amount" name="savings_amount" required>
                    </div>
                    <div class="form-group">
                        <label for="savings_rate">Annual return (%)</label>
                        <input type="number" step="0.01" id="savings_rate" name="savings_rate" required>
                    </div>
                    <div class="form-group">
                        <label for="savings_years">Years</label>
                        <input type="number" id="savings_years" name="savings_years" required>
                    </div>
                    <button type="submit" class="btn-primary">Project savings</button>
                </form>

                <?php if ($emiResult && isset($emiResult['savings_future_value'])): ?>
                    <div style="margin-top:1rem;font-size:0.9rem;">
                        <div><strong>Future value:</strong> $<?php echo number_format($emiResult['savings_future_value'], 2); ?></div>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section>
            <div class="card">
                <div class="card-header">
                    <h3>Your loans & EMIs</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Product</th>
                        <th>Principal</th>
                        <th>Rate</th>
                        <th>Tenure</th>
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
                                <td><?php echo (int)$loan['tenure_years']; ?> years</td>
                                <td>$<?php echo number_format((float)$loan['monthly_payment'], 2); ?></td>
                                <td>$<?php echo number_format((float)$loan['outstanding_principal'], 2); ?></td>
                                <td><?php echo htmlspecialchars($loan['next_due_date']); ?></td>
                                <td><span class="status-pill <?php echo $loan['status'] === 'Healthy' ? 'success' : 'info'; ?>"><?php echo htmlspecialchars($loan['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="color:#6b7280;">No loans stored yet. Run a simulation to create your first one.</td>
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

