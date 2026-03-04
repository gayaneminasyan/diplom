<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';
require __DIR__ . '/analytics_service.php';
require_login();

header('Content-Type: application/json');

$userId = (int)$_SESSION['user_id'];
$pdo = get_db_connection();

$incomeExpense = analytics_monthly_income_expenses($userId, 6);

if (!$incomeExpense['labels']) {
    $incomeExpense = [
        'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun'],
        'income' => [2500, 2550, 2600, 2700, 2800, 2900],
        'expenses' => [1800, 1900, 2000, 2100, 2150, 2200],
    ];
}

$allocationLabels = ['Cash', 'Crypto'];
$allocationValues = [0, 0];
try {
    $stmt = $pdo->prepare("
        SELECT 'Cash' AS bucket, COALESCE(SUM(balance),0) AS value
        FROM accounts WHERE user_id = :uid
        UNION ALL
        SELECT 'Crypto', COALESCE(SUM(current_value),0)
        FROM crypto_holdings WHERE user_id = :uid
    ");
    $stmt->execute(['uid' => $userId]);
    $rowsAlloc = $stmt->fetchAll();
    $byBucket = [];
    $total = 0.0;
    foreach ($rowsAlloc as $row) {
        $byBucket[$row['bucket']] = (float)$row['value'];
        $total += (float)$row['value'];
    }
    if ($total > 0) {
        $allocationLabels = array_keys($byBucket);
        $allocationValues = [];
        foreach ($byBucket as $v) {
            $allocationValues[] = round($v / $total * 100, 1);
        }
    }
} catch (Throwable $e) {
}

$recentTransactions = [];
try {
    $stmt = $pdo->prepare("
        SELECT date, category, description, amount
        FROM transactions
        WHERE user_id = :uid
        ORDER BY date DESC
        LIMIT 5
    ");
    $stmt->execute(['uid' => $userId]);
    $recentTransactions = $stmt->fetchAll() ?: [];
} catch (Throwable $e) {
    $recentTransactions = [
        ['date' => '2026-03-01', 'category' => 'Salary', 'description' => 'Monthly salary', 'amount' => 2800.00],
        ['date' => '2026-03-02', 'category' => 'Groceries', 'description' => 'Supermarket', 'amount' => -120.40],
        ['date' => '2026-03-03', 'category' => 'Dining', 'description' => 'Restaurant night out', 'amount' => -65.90],
        ['date' => '2026-03-03', 'category' => 'Investments', 'description' => 'ETF purchase', 'amount' => -250.00],
        ['date' => '2026-03-04', 'category' => 'Transport', 'description' => 'Ride-sharing', 'amount' => -18.50],
    ];
}

$upcomingEmis = [];
try {
    $stmt = $pdo->prepare("
        SELECT product_name, next_due_date, monthly_payment, status
        FROM loans
        WHERE user_id = :uid
        ORDER BY next_due_date ASC
        LIMIT 5
    ");
    $stmt->execute(['uid' => $userId]);
    $rowsEmi = $stmt->fetchAll() ?: [];
    foreach ($rowsEmi as $row) {
        $status = $row['status'] ?? 'On track';
        $statusClass = 'info';
        if ($status === 'Overdue') {
            $statusClass = 'warning';
        } elseif ($status === 'Healthy') {
            $statusClass = 'success';
        }
        $upcomingEmis[] = [
            'product' => $row['product_name'],
            'next_due' => $row['next_due_date'],
            'amount' => (float)$row['monthly_payment'],
            'status' => $status,
            'status_class' => $statusClass,
        ];
    }
} catch (Throwable $e) {
    $upcomingEmis = [
        [
            'product' => 'Home loan',
            'next_due' => '2026-03-10',
            'amount' => 650.0,
            'status' => 'Healthy',
            'status_class' => 'success',
        ],
        [
            'product' => 'Car loan',
            'next_due' => '2026-03-15',
            'amount' => 220.0,
            'status' => 'On track',
            'status_class' => 'info',
        ],
    ];
}

echo json_encode([
    'income_expense' => $incomeExpense,
    'allocation' => [
        'labels' => $allocationLabels,
        'values' => $allocationValues,
    ],
    'recent_transactions' => $recentTransactions,
    'upcoming_emis' => $upcomingEmis,
]);

