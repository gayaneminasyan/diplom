<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/crypto_service.php';
require_once __DIR__ . '/deposits_service.php';

function dashboard_get_overview(int $userId): array
{
    $pdo = get_db_connection();

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(balance), 0) AS total_balance FROM accounts WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $totalBalance = (float)$stmt->fetch()['total_balance'];

    $crypto = crypto_get_portfolio($userId);
    $totalCrypto = $crypto['total_value'];

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(amount), 0) AS total_deposits FROM deposits WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $totalDeposits = (float)$stmt->fetch()['total_deposits'];

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(outstanding_principal), 0) AS total_debt FROM loans WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $totalDebt = (float)$stmt->fetch()['total_debt'];

    $stmt = $pdo->prepare('SELECT COALESCE(SUM(monthly_payment), 0) AS emi FROM loans WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $monthlyEmi = (float)$stmt->fetch()['emi'];

    $deposits = deposits_get_active($userId);

    $netWorth = $totalBalance + $totalCrypto + $totalDeposits - $totalDebt;

    return [
        'totals' => [
            'cash' => $totalBalance,
            'crypto' => $totalCrypto,
            'deposits' => $totalDeposits,
            'debt' => $totalDebt,
            'net_worth' => $netWorth,
            'monthly_emi' => $monthlyEmi,
        ],
        'crypto' => $crypto,
        'deposits' => $deposits,
    ];
}

