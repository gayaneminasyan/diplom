<?php
declare(strict_types=1);

/**
 * Basic rule-based automatic categorization of a transaction.
 */
function expense_auto_categorize(string $description, float $amount, string $typeHint = ''): string
{
    $text = mb_strtolower($description);

    if ($amount >= 0 || $typeHint === 'deposit') {
        if (str_contains($text, 'salary') || str_contains($text, 'payroll')) {
            return 'Income';
        }
        if (str_contains($text, 'refund')) {
            return 'Income';
        }
    }

    if (str_contains($text, 'uber') || str_contains($text, 'bolt') || str_contains($text, 'taxi')
        || str_contains($text, 'bus') || str_contains($text, 'train')) {
        return 'Transport';
    }
    if (str_contains($text, 'netflix') || str_contains($text, 'spotify') || str_contains($text, 'cinema')
        || str_contains($text, 'movie') || str_contains($text, 'game')) {
        return 'Entertainment';
    }
    if (str_contains($text, 'grocery') || str_contains($text, 'market') || str_contains($text, 'supermarket')
        || str_contains($text, 'restaurant') || str_contains($text, 'cafe') || str_contains($text, 'coffee')
        || str_contains($text, 'pizza') || str_contains($text, 'burger')) {
        return 'Food';
    }
    if (str_contains($text, 'electric') || str_contains($text, 'water') || str_contains($text, 'gas')
        || str_contains($text, 'internet') || str_contains($text, 'wifi') || str_contains($text, 'phone')
        || str_contains($text, 'utility')) {
        return 'Utilities';
    }
    if (str_contains($text, 'rent') || str_contains($text, 'mortgage')) {
        return 'Housing';
    }
    if (str_contains($text, 'insurance')) {
        return 'Insurance';
    }
    if (str_contains($text, 'school') || str_contains($text, 'tuition') || str_contains($text, 'course')) {
        return 'Education';
    }

    return $amount >= 0 ? 'Income' : 'Other';
}

