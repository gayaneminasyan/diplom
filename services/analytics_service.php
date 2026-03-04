<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function analytics_monthly_income_expenses(int $userId, int $months = 6): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT DATE_FORMAT(date, '%b %Y') AS month_label,
               SUM(CASE WHEN amount >= 0 THEN amount ELSE 0 END) AS income,
               SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END) AS expenses
        FROM transactions
        WHERE user_id = :uid
          AND date >= DATE_SUB(CURDATE(), INTERVAL :months MONTH)
        GROUP BY DATE_FORMAT(date, '%Y-%m')
        ORDER BY MIN(date)
    ");
    $stmt->bindValue('uid', $userId, PDO::PARAM_INT);
    $stmt->bindValue('months', $months, PDO::PARAM_INT);
    $stmt->execute();
    $rows = $stmt->fetchAll() ?: [];

    if (!$rows) {
        return [
            'labels' => [],
            'income' => [],
            'expenses' => [],
        ];
    }

    $labels = [];
    $income = [];
    $expenses = [];
    foreach ($rows as $row) {
        $labels[] = $row['month_label'];
        $income[] = (float)$row['income'];
        $expenses[] = (float)$row['expenses'];
    }
    return compact('labels', 'income', 'expenses');
}

function analytics_spending_by_category(int $userId, string $from, string $to): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT category, SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END) AS total
        FROM transactions
        WHERE user_id = :uid
          AND date BETWEEN :from AND :to
        GROUP BY category
        ORDER BY total DESC
    ");
    $stmt->execute([
        'uid' => $userId,
        'from' => $from,
        'to' => $to,
    ]);
    $rows = $stmt->fetchAll() ?: [];

    $labels = [];
    $values = [];
    foreach ($rows as $row) {
        $labels[] = $row['category'];
        $values[] = (float)$row['total'];
    }

    return ['labels' => $labels, 'values' => $values];
}

function analytics_savings_rate(int $userId, string $month): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT
          SUM(CASE WHEN amount >= 0 THEN amount ELSE 0 END) AS income,
          SUM(CASE WHEN amount < 0 THEN -amount ELSE 0 END) AS expenses
        FROM transactions
        WHERE user_id = :uid
          AND DATE_FORMAT(date, '%Y-%m') = :month
    ");
    $stmt->execute([
        'uid' => $userId,
        'month' => $month,
    ]);
    $row = $stmt->fetch() ?: ['income' => 0, 'expenses' => 0];
    $income = (float)$row['income'];
    $expenses = (float)$row['expenses'];
    $savings = max($income - $expenses, 0);
    $rate = $income > 0 ? round($savings / $income * 100, 1) : 0.0;

    return [
        'income' => $income,
        'expenses' => $expenses,
        'savings' => $savings,
        'rate_percent' => $rate,
    ];
}

function analytics_export_csv(int $userId, string $from, string $to): string
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("
        SELECT date, category, description, amount
        FROM transactions
        WHERE user_id = :uid
          AND date BETWEEN :from AND :to
        ORDER BY date ASC, created_at ASC
    ");
    $stmt->execute([
        'uid' => $userId,
        'from' => $from,
        'to' => $to,
    ]);
    $rows = $stmt->fetchAll() ?: [];

    $fh = fopen('php://temp', 'r+');
    fputcsv($fh, ['Date', 'Category', 'Description', 'Amount']);
    foreach ($rows as $row) {
        fputcsv($fh, [$row['date'], $row['category'], $row['description'], $row['amount']]);
    }
    rewind($fh);
    $csv = stream_get_contents($fh);
    fclose($fh);
    return $csv !== false ? $csv : '';
}

