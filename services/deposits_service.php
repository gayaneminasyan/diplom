<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function deposits_create(int $userId, float $amount, float $rate, int $termMonths, ?string $startDate = null): array
{
    $pdo = get_db_connection();
    if ($amount <= 0 || $rate <= 0 || $termMonths <= 0) {
        return ['success' => false, 'errors' => ['Amount, rate, and term must be positive.']];
    }

    $start = $startDate ?: date('Y-m-d');
    $startTs = strtotime($start);
    $maturityTs = strtotime("+$termMonths months", $startTs);
    $maturity = date('Y-m-d', $maturityTs);

    $years = $termMonths / 12;
    $expected = $amount * pow(1 + $rate / 100, $years);

    $stmt = $pdo->prepare('
        INSERT INTO deposits (user_id, amount, interest_rate, term_months, start_date, maturity_date, expected_return, created_at)
        VALUES (:uid, :amount, :rate, :term, :start, :maturity, :expected, NOW())
    ');
    $stmt->execute([
        'uid' => $userId,
        'amount' => $amount,
        'rate' => $rate,
        'term' => $termMonths,
        'start' => $start,
        'maturity' => $maturity,
        'expected' => $expected,
    ]);

    return ['success' => true];
}

function deposits_get_active(int $userId): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT * FROM deposits WHERE user_id = :uid ORDER BY start_date DESC');
    $stmt->execute(['uid' => $userId]);
    $rows = $stmt->fetchAll() ?: [];

    $today = new DateTimeImmutable('today');
    foreach ($rows as &$row) {
        $start = new DateTimeImmutable($row['start_date']);
        $maturity = new DateTimeImmutable($row['maturity_date']);
        $totalDays = max($maturity->diff($start)->days, 1);
        $elapsedDays = min($today->diff($start)->days, $totalDays);

        $progress = $elapsedDays / $totalDays;
        $earnings = ((float)$row['expected_return'] - (float)$row['amount']) * $progress;
        $row['accrued_earnings'] = $earnings;
        $row['is_matured'] = $today >= $maturity;
    }

    return $rows;
}

