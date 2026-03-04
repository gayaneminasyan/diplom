<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function loans_simulate(float $principal, float $rate, int $years): array
{
    if ($principal <= 0 || $rate <= 0 || $years <= 0) {
        return ['success' => false, 'errors' => ['Principal, rate, and term must be positive.']];
    }
    $monthlyRate = $rate / 12 / 100;
    $n = $years * 12;
    $emi = ($principal * $monthlyRate * pow(1 + $monthlyRate, $n)) / (pow(1 + $monthlyRate, $n) - 1);

    $schedule = [];
    $balance = $principal;
    for ($i = 1; $i <= $n; $i++) {
        $interest = $balance * $monthlyRate;
        $principalPaid = $emi - $interest;
        $balance = max($balance - $principalPaid, 0);
        $schedule[] = [
            'month' => $i,
            'payment' => $emi,
            'principal' => $principalPaid,
            'interest' => $interest,
            'balance' => $balance,
        ];
    }

    return [
        'success' => true,
        'emi' => $emi,
        'total_payable' => $emi * $n,
        'total_interest' => $emi * $n - $principal,
        'schedule' => $schedule,
    ];
}

function loans_record_payment(int $loanId, int $userId, float $amount, string $date): array
{
    $pdo = get_db_connection();
    if ($amount <= 0) {
        return ['success' => false, 'errors' => ['Amount must be positive.']];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT outstanding_principal, interest_rate FROM loans WHERE id = :id AND user_id = :uid FOR UPDATE');
        $stmt->execute(['id' => $loanId, 'uid' => $userId]);
        $loan = $stmt->fetch();
        if (!$loan) {
            $pdo->rollBack();
            return ['success' => false, 'errors' => ['Loan not found.']];
        }

        $interest = $loan['outstanding_principal'] * ($loan['interest_rate'] / 12 / 100);
        $principalPaid = max($amount - $interest, 0);
        $newBalance = max($loan['outstanding_principal'] - $principalPaid, 0);

        $stmt = $pdo->prepare('
            INSERT INTO loan_payments (loan_id, user_id, payment_date, principal_paid, interest_paid, total_paid, created_at)
            VALUES (:loan, :uid, :date, :principal, :interest, :total, NOW())
        ');
        $stmt->execute([
            'loan' => $loanId,
            'uid' => $userId,
            'date' => $date,
            'principal' => $principalPaid,
            'interest' => $interest,
            'total' => $amount,
        ]);

        $stmt = $pdo->prepare('UPDATE loans SET outstanding_principal = :balance WHERE id = :id');
        $stmt->execute(['balance' => $newBalance, 'id' => $loanId]);

        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['Could not record payment.']];
    }
}

