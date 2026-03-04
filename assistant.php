<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require_login();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - AI Assistant</title>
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
            <a href="assistant.php" class="nav-link active">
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
                <h1>AI Financial Assistant</h1>
                <p>Ask questions about your budget, savings, loans, and investments.</p>
            </div>
        </header>

        <section>
            <div class="card" style="max-width:720px;">
                <div class="assistant-panel" id="assistantPanel" style="position:relative;right:auto;bottom:auto;width:100%;box-shadow:none;">
                    <div class="assistant-header">
                        <div>
                            <h3>FinCoach AI</h3>
                            <div class="assistant-status">Connected to your FinanceHub data</div>
                        </div>
                    </div>
                    <div class="assistant-messages" id="assistantMessages">
                        <div class="assistant-message bot">
                            Hi <?php echo htmlspecialchars($_SESSION['user_name'] ?? 'there'); ?>,<br>
                            I can analyze your cash flow, savings, loans, and crypto to suggest a safer allocation and healthier spending pattern.<br>
                            Ask something like “How healthy is my savings rate?” or “Is my loan burden too high?”.
                        </div>
                    </div>
                    <form class="assistant-input" id="assistantForm">
                        <input type="text" id="assistantInput" placeholder="Type your financial question..." autocomplete="off">
                        <button type="submit">Send</button>
                    </form>
                </div>
            </div>
        </section>
    </main>
</div>

<script src="public/js/app.js"></script>
<script>
// Disable floating toggle on this page
document.addEventListener('DOMContentLoaded', () => {
  const toggle = document.getElementById('assistantToggle');
  if (toggle) toggle.style.display = 'none';
});
</script>
</body>
</html>

