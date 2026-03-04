<?php
declare(strict_types=1);

require __DIR__ . '/config.php';
require_admin();

$pdo = get_db_connection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        http_response_code(400);
        $error = 'Invalid security token. Please try again.';
    } else {
        if (isset($_POST['create_product'])) {
            $name = trim($_POST['product_name'] ?? '');
            $type = trim($_POST['product_type'] ?? '');
            $rate = (float)($_POST['interest_rate'] ?? 0);
            if ($name !== '' && $type !== '') {
                $stmt = $pdo->prepare('INSERT INTO financial_products (name, type, interest_rate, created_at) VALUES (:name, :type, :rate, NOW())');
                $stmt->execute([
                    'name' => $name,
                    'type' => $type,
                    'rate' => $rate,
                ]);
            } else {
                $error = 'Product name and type are required.';
            }
        }
        if (isset($_POST['change_role'])) {
            $userId = (int)($_POST['user_id'] ?? 0);
            $role = $_POST['role'] === 'admin' ? 'admin' : 'user';
            if ($userId > 0) {
                $stmt = $pdo->prepare('UPDATE users SET role = :role WHERE id = :id');
                $stmt->execute(['role' => $role, 'id' => $userId]);
            }
        }
    }
}

$users = $pdo->query('SELECT id, name, email, role, created_at FROM users ORDER BY created_at DESC')->fetchAll();
$products = $pdo->query('SELECT id, name, type, interest_rate, created_at FROM financial_products ORDER BY created_at DESC')->fetchAll();

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars(APP_NAME); ?> - Admin panel</title>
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
                <div style="font-size:0.8rem;color:#6b7280;">Admin: <?php echo htmlspecialchars($_SESSION['user_name'] ?? ''); ?></div>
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
            <a href="settings.php" class="nav-link">
                <span class="icon">⚙️</span>
                Settings
            </a>
            <div class="nav-section-title">Admin</div>
            <a href="admin.php" class="nav-link active">
                <span class="icon">🛠</span>
                Admin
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
                <h1>Admin panel</h1>
                <p>User management, product configuration, and system overview.</p>
            </div>
        </header>

        <section class="grid-2">
            <div class="card">
                <div class="card-header">
                    <h3>Users</h3>
                </div>
                <table class="table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Email</th>
                        <th>Role</th>
                        <th>Joined</th>
                        <th>Action</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($users as $user): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($user['name']); ?></td>
                            <td><?php echo htmlspecialchars($user['email']); ?></td>
                            <td><?php echo htmlspecialchars($user['role']); ?></td>
                            <td><?php echo htmlspecialchars($user['created_at']); ?></td>
                            <td>
                                <form method="post" style="display:inline-flex;gap:0.25rem;align-items:center;">
                                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                                    <input type="hidden" name="user_id" value="<?php echo (int)$user['id']; ?>">
                                    <select name="role" style="font-size:0.8rem;">
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>user</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>admin</option>
                                    </select>
                                    <button type="submit" name="change_role" class="btn-secondary" style="padding:0.25rem 0.6rem;">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <div class="card">
                <div class="card-header">
                    <h3>Financial products</h3>
                </div>
                <?php if (!empty($error)): ?>
                    <p style="color:#fca5a5;font-size:0.85rem;margin-bottom:0.75rem;"><?php echo htmlspecialchars($error); ?></p>
                <?php endif; ?>
                <form method="post" style="margin-bottom:1rem;">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars(csrf_token()); ?>">
                    <input type="hidden" name="create_product" value="1">
                    <div class="form-group">
                        <label for="product_name">Name</label>
                        <input type="text" id="product_name" name="product_name" required placeholder="e.g. High-yield savings">
                    </div>
                    <div class="form-group">
                        <label for="product_type">Type</label>
                        <select id="product_type" name="product_type" required>
                            <option value="">Select type</option>
                            <option value="savings">Savings</option>
                            <option value="loan">Loan</option>
                            <option value="investment">Investment</option>
                        </select>
                    </div>
                    <div class="form-group">
                        <label for="interest_rate">Interest / APY (%)</label>
                        <input type="number" step="0.01" id="interest_rate" name="interest_rate">
                    </div>
                    <button type="submit" class="btn-primary">Add product</button>
                </form>

                <table class="table">
                    <thead>
                    <tr>
                        <th>Name</th>
                        <th>Type</th>
                        <th>Rate</th>
                        <th>Created</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($products as $p): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($p['name']); ?></td>
                            <td><?php echo htmlspecialchars($p['type']); ?></td>
                            <td><?php echo number_format((float)$p['interest_rate'], 2); ?>%</td>
                            <td><?php echo htmlspecialchars($p['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    </main>
</div>
</body>
</html>

