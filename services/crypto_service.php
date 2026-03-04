<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

function crypto_add_asset(int $userId, string $symbol, float $amount, float $price): array
{
    $pdo = get_db_connection();
    $symbol = strtoupper(trim($symbol));
    if ($symbol === '' || $amount <= 0 || $price <= 0) {
        return ['success' => false, 'errors' => ['Symbol, amount, and price are required.']];
    }

    $currentValue = $amount * $price;
    $stmt = $pdo->prepare('INSERT INTO crypto_holdings (user_id, symbol, amount, purchase_price, current_value, created_at) VALUES (:uid, :symbol, :amount, :price, :value, NOW())');
    $stmt->execute([
        'uid' => $userId,
        'symbol' => $symbol,
        'amount' => $amount,
        'price' => $price,
        'value' => $currentValue,
    ]);

    return ['success' => true];
}

function crypto_update_quantity(int $userId, string $symbol, float $deltaAmount, float $price): array
{
    $pdo = get_db_connection();
    $symbol = strtoupper(trim($symbol));
    if ($symbol === '' || $deltaAmount == 0 || $price <= 0) {
        return ['success' => false, 'errors' => ['Parameters are invalid.']];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('SELECT id, amount, purchase_price FROM crypto_holdings WHERE user_id = :uid AND symbol = :symbol ORDER BY created_at DESC LIMIT 1 FOR UPDATE');
        $stmt->execute(['uid' => $userId, 'symbol' => $symbol]);
        $row = $stmt->fetch();

        if (!$row) {
            if ($deltaAmount < 0) {
                $pdo->rollBack();
                return ['success' => false, 'errors' => ['No holdings to reduce.']];
            }
            crypto_add_asset($userId, $symbol, $deltaAmount, $price);
            $pdo->commit();
            return ['success' => true];
        }

        $newAmount = $row['amount'] + $deltaAmount;
        if ($newAmount < 0) {
            $pdo->rollBack();
            return ['success' => false, 'errors' => ['Cannot reduce below zero.']];
        }

        $avgPrice = $row['purchase_price'];
        if ($deltaAmount > 0) {
            $totalCostOld = $row['amount'] * $row['purchase_price'];
            $totalCostNew = $deltaAmount * $price;
            $avgPrice = ($totalCostOld + $totalCostNew) / max($newAmount, 0.00000001);
        }

        $stmt = $pdo->prepare('UPDATE crypto_holdings SET amount = :amount, purchase_price = :price, current_value = :value WHERE id = :id');
        $stmt->execute([
            'amount' => $newAmount,
            'price' => $avgPrice,
            'value' => $newAmount * $price,
            'id' => $row['id'],
        ]);

        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['Could not update holdings.']];
    }
}

function crypto_get_portfolio(int $userId): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT symbol, amount, purchase_price, current_value FROM crypto_holdings WHERE user_id = :uid');
    $stmt->execute(['uid' => $userId]);
    $rows = $stmt->fetchAll() ?: [];

    $prices = crypto_simulated_prices();
    $totalValue = 0.0;
    $totalCost = 0.0;
    foreach ($rows as &$row) {
        $sym = strtoupper($row['symbol']);
        $price = $prices[$sym] ?? $row['purchase_price'];
        $row['market_price'] = $price;
        $row['market_value'] = $price * $row['amount'];
        $row['cost'] = $row['purchase_price'] * $row['amount'];
        $row['pnl'] = $row['market_value'] - $row['cost'];
        $totalValue += $row['market_value'];
        $totalCost += $row['cost'];
    }

    $allocation = [];
    if ($totalValue > 0) {
        foreach ($rows as $row) {
            $allocation[$row['symbol']] = round($row['market_value'] / $totalValue * 100, 1);
        }
    }

    return [
        'assets' => $rows,
        'total_value' => $totalValue,
        'total_cost' => $totalCost,
        'total_pnl' => $totalValue - $totalCost,
        'allocation' => $allocation,
    ];
}

function crypto_simulated_prices(): array
{
    return [
        'BTC' => 65000,
        'ETH' => 3400,
        'BNB' => 410,
        'SOL' => 120,
        'USDT' => 1.0,
    ];
}

