<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/deposits_service.php';
require_login();

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        $amount = (float)($_POST['amount'] ?? 0);
        $rate = (float)($_POST['rate'] ?? 0);
        $term = (int)($_POST['term_months'] ?? 0);
        $result = deposits_create($userId, $amount, $rate, $term);
        if (!$result['success']) {
            $error = implode(' ', $result['errors']);
        } else {
            $success = 'Savings deposit created successfully.';
        }
    }
}

$deposits = deposits_get_active($userId);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Savings</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="public/css/styles.css">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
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
            <a href="savings.php" class="nav-link active">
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
                <h1>Savings</h1>
                <p>Create fixed-term deposits and track their growth over time.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>New savings deposit</h3>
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
                        <label for="amount">Amount (USD)</label>
                        <input type="number" step="0.01" id="amount" name="amount" required>
                    </div>
                    <div class="form-group">
                        <label for="rate">Interest rate (annual %)</label>
                        <input type="number" step="0.01" id="rate" name="rate" required>
                    </div>
                    <div class="form-group">
                        <label for="term_months">Term length (months)</label>
                        <input type="number" id="term_months" name="term_months" required>
                    </div>
                    <button type="submit" class="btn-primary">Create deposit</button>
                </form>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Growth overview</h3>
                </div>
                <canvas id="savingsChart" height="160"></canvas>
            </div>
        </section>

        <section>
            <div class="card">
                <div class="card-header">
                    <h3>Your deposits</h3>
                </div>
                <table class="table" id="depositsTable">
                    <thead>
                    <tr>
                        <th>Start</th>
                        <th>Maturity</th>
                        <th>Amount</th>
                        <th>Rate</th>
                        <th>Term</th>
                        <th>Accrued</th>
                        <th>Expected</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php if ($deposits): ?>
                        <?php foreach ($deposits as $d): ?>
                            <tr>
                                <td><?php echo htmlspecialchars($d['start_date']); ?></td>
                                <td><?php echo htmlspecialchars($d['maturity_date']); ?></td>
                                <td>$<?php echo number_format((float)$d['amount'], 2); ?></td>
                                <td><?php echo number_format((float)$d['interest_rate'], 2); ?>%</td>
                                <td><?php echo (int)$d['term_months']; ?>m</td>
                                <td>$<?php echo number_format((float)$d['accrued_earnings'], 2); ?></td>
                                <td>$<?php echo number_format((float)$d['expected_return'], 2); ?></td>
                                <td>
                                    <span class="status-pill <?php echo $d['is_matured'] ? 'success' : 'info'; ?>">
                                        <?php echo $d['is_matured'] ? 'Matured' : 'Active'; ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="8" style="color:#6b7280;">No deposits yet. Create your first savings deposit.</td>
                        </tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
  const canvas = document.getElementById('savingsChart');
  if (!canvas || typeof Chart === 'undefined') return;

  const rows = Array.from(document.querySelectorAll('#depositsTable tbody tr'));
  const labels = [];
  const values = [];

  rows.forEach((tr) => {
    const tds = tr.querySelectorAll('td');
    if (tds.length >= 7) {
      const start = tds[0].textContent || '';
      const expectedStr = tds[6].textContent || '';
      const expected = parseFloat(expectedStr.replace(/[^0-9.-]/g, '')) || 0;
      if (expected > 0) {
        labels.push(start);
        values.push(expected);
      }
    }
  });

  if (!labels.length) return;

  new Chart(canvas.getContext('2d'), {
    type: 'line',
    data: {
      labels,
      datasets: [
        {
          label: 'Expected value at maturity (USD)',
          data: values,
          borderColor: '#22c55e',
          backgroundColor: 'rgba(34,197,94,0.15)',
          tension: 0.35,
          fill: true,
        },
      ],
    },
    options: {
      plugins: {
        legend: { labels: { color: '#9ca3af' } },
      },
      scales: {
        x: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(31,41,55,0.6)' } },
        y: { ticks: { color: '#6b7280' }, grid: { color: 'rgba(31,41,55,0.6)' } },
      },
    },
  });
});
</script>
</body>
</html>

