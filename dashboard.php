<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require __DIR__ . '/services/dashboard_service.php';
require_login();

$userId = (int)$_SESSION['user_id'];
$overview = dashboard_get_overview($userId);
$totalBalance = $overview['totals']['cash'];
$totalCrypto = $overview['totals']['crypto'];
$totalDebt = $overview['totals']['debt'];
$monthlyEmi = $overview['totals']['monthly_emi'];

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Dashboard</title>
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
            <a href="dashboard.php" class="nav-link active">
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
                <h1>Personalized financial cockpit</h1>
                <p>Live view of cash, crypto, savings, and risk with smart guidance.</p>
            </div>
            <div class="app-header-metrics">
                <div class="chip">AI assistant online</div>
            </div>
        </header>

        <section class="grid-3">
            <div class="card">
                <div class="card-header">
                    <h3>Total net worth</h3>
                    <span class="badge">Overview</span>
                </div>
                <div class="metric-value">
                    $<?php echo number_format($totalBalance + $totalCrypto - $totalDebt, 2); ?>
                </div>
                <div class="metric-sub">Cash + crypto − liabilities</div>
                <div class="metric-trend positive">▲ Simulated +3.4% vs last month</div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Cash & savings</h3>
                    <span class="badge">Accounts</span>
                </div>
                <div class="metric-value">
                    $<?php echo number_format($totalBalance, 2); ?>
                </div>
                <div class="metric-sub">Across all current and savings accounts</div>
                <div class="metric-trend">Target allocation: 30% cash, 20% safety</div>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Monthly EMI exposure</h3>
                    <span class="badge">Debt</span>
                </div>
                <div class="metric-value">
                    $<?php echo number_format($monthlyEmi, 2); ?>
                </div>
                <div class="metric-sub">Total monthly repayments across active loans</div>
                <div class="metric-trend <?php echo $monthlyEmi > 0 ? 'negative' : 'positive'; ?>">
                    <?php if ($monthlyEmi > 0): ?>
                        ▲ Keep EMIs under 35% of income
                    <?php else: ?>
                        ✓ No active EMI commitments
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Income vs expenses</h3>
                    <span class="badge">Last 12 months</span>
                </div>
                <canvas id="incomeExpenseChart" height="140"></canvas>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Portfolio allocation</h3>
                    <span class="badge">Assets</span>
                </div>
                <canvas id="allocationChart" height="140"></canvas>
            </div>
        </section>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Recent transactions</h3>
                    <span class="badge">Last 5</span>
                </div>
                <table class="table" id="recentTransactionsTable">
                    <thead>
                    <tr>
                        <th>Date</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Amount</th>
                    </tr>
                    </thead>
                    <tbody>
                    <!-- Filled dynamically via JS from analytics API -->
                    </tbody>
                </table>
            </div>
            <div class="card">
                <div class="card-header">
                    <h3>Upcoming EMIs & goals</h3>
                    <span class="badge">Planning</span>
                </div>
                <table class="table" id="emiTable">
                    <thead>
                    <tr>
                        <th>Product</th>
                        <th>Next due</th>
                        <th>EMI</th>
                        <th>Status</th>
                    </tr>
                    </thead>
                    <tbody>
                    <!-- Filled dynamically via JS -->
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>

<button class="assistant-toggle" id="assistantToggle">AI</button>
<div class="assistant-panel" id="assistantPanel">
    <div class="assistant-header">
        <div>
            <h3>FinCoach AI</h3>
            <div class="assistant-status">Real-time tips & budgeting</div>
        </div>
        <button type="button" class="btn-secondary" id="assistantClose" style="padding:0.2rem 0.6rem;font-size:0.75rem;">×</button>
    </div>
    <div class="assistant-messages" id="assistantMessages">
        <div class="assistant-message bot">
            Hi <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'there'); ?> 👋<br>
            I can help you understand your spending, EMIs, and savings strategy.<br>
            Try: “How much can I safely spend on dining?” or “Optimize my EMI load”.
        </div>
    </div>
    <form class="assistant-input" id="assistantForm">
        <input type="text" id="assistantInput" placeholder="Ask about budget, savings, loans..." autocomplete="off">
        <button type="submit">Send</button>
    </form>
</div>

<script src="public/js/app.js"></script>
</body>
</html>

