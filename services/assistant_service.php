<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/dashboard_service.php';
require_once __DIR__ . '/analytics_service.php';

function assistant_generate_reply(int $userId, string $message): string
{
    $overview = dashboard_get_overview($userId);
    $totals = $overview['totals'];

    $lower = mb_strtolower($message);
    $lines = [];

    $lines[] = sprintf(
        "Here is a quick snapshot of your finances: net worth around $%s (cash $%s, crypto $%s, deposits $%s, debt $%s).",
        number_format($totals['net_worth'], 2),
        number_format($totals['cash'], 2),
        number_format($totals['crypto'], 2),
        number_format($totals['deposits'], 2),
        number_format($totals['debt'], 2)
    );

    $currentMonth = date('Y-m');
    $savings = analytics_savings_rate($userId, $currentMonth);
    if ($savings['income'] > 0) {
        $lines[] = sprintf(
            "This month you saved about $%s out of $%s income (savings rate ~%s%%).",
            number_format($savings['savings'], 2),
            number_format($savings['income'], 2),
            number_format($savings['rate_percent'], 1)
        );
    }

    if (strpos($lower, 'budget') !== false || strpos($lower, 'spend') !== false || strpos($lower, 'expense') !== false) {
        $lines[] = "A robust starting point is the 50/30/20 rule: around 50% of net income for essentials, 30% for lifestyle, and 20% for savings and debt.";
        $lines[] = "Based on your current savings rate, consider targeting at least 20–25% and gradually increasing it by 1–2 percentage points every few months.";
    }

    if (strpos($lower, 'emi') !== false || strpos($lower, 'loan') !== false || strpos($lower, 'debt') !== false || strpos($lower, 'mortgage') !== false) {
        $income = max($savings['income'], 1);
        $emiShare = $totals['monthly_emi'] / $income * 100;
        $lines[] = sprintf(
            "Your monthly EMI exposure is around $%s, which is roughly %s%% of your recorded income.",
            number_format($totals['monthly_emi'], 2),
            number_format($emiShare, 1)
        );
        $lines[] = "Try to keep EMIs under 35–40% of your stable net income so that you have enough buffer for savings and unexpected expenses.";
    }

    if (strpos($lower, 'save') !== false || strpos($lower, 'goal') !== false) {
        $target = max($savings['income'] * 0.2, 0);
        $lines[] = sprintf(
            "Given your current income, a reasonable monthly savings target would be around $%s. Split this between emergency fund, long‑term goals, and investments.",
            number_format($target, 2)
        );
    }

    if (strpos($lower, 'crypto') !== false || strpos($lower, 'bitcoin') !== false || strpos($lower, 'eth') !== false) {
        $cryptoShare = $totals['net_worth'] > 0 ? $totals['crypto'] / $totals['net_worth'] * 100 : 0;
        $lines[] = sprintf(
            "Your crypto allocation is around %s%% of your estimated net worth.",
            number_format($cryptoShare, 1)
        );
        $lines[] = "Many planners recommend keeping high‑volatility assets like crypto to 5–10%% of your portfolio unless you have very high risk tolerance.";
    }

    if (count($lines) === 2) {
        $lines[] = "You can ask me things like:\n• “Is my EMI too high?”\n• “How much can I safely spend on dining?”\n• “What savings target should I set for the next 6 months?”";
    }

    return implode("\n\n", $lines);
}

