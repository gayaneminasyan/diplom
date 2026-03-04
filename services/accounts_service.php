<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/expense_service.php';

function accounts_create(int $userId, string $name, string $type, string $currency, float $balance): array
{
    $pdo = get_db_connection();
    $name = trim($name);
    $type = trim($type);
    $currency = trim($currency) ?: 'USD';

    if ($name === '' || $type === '') {
        return ['success' => false, 'errors' => ['Account name and type are required.']];
    }

    $stmt = $pdo->prepare('INSERT INTO accounts (user_id, account_name, type, currency, balance, created_at) VALUES (:uid, :name, :type, :currency, :balance, NOW())');
    $stmt->execute([
        'uid' => $userId,
        'name' => $name,
        'type' => $type,
        'currency' => $currency,
        'balance' => $balance,
    ]);

    return ['success' => true, 'account_id' => (int)$pdo->lastInsertId()];
}

function accounts_get_all(int $userId): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT * FROM accounts WHERE user_id = :uid ORDER BY created_at DESC');
    $stmt->execute(['uid' => $userId]);
    return $stmt->fetchAll() ?: [];
}

function accounts_update(int $userId, int $accountId, array $fields): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('SELECT id FROM accounts WHERE id = :id AND user_id = :uid');
    $stmt->execute(['id' => $accountId, 'uid' => $userId]);
    if (!$stmt->fetch()) {
        return ['success' => false, 'errors' => ['Account not found.']];
    }

    $sets = [];
    $params = ['id' => $accountId];
    foreach (['account_name', 'type', 'currency'] as $field) {
        if (isset($fields[$field])) {
            $sets[] = "$field = :$field";
            $params[$field] = $fields[$field];
        }
    }
    if (!$sets) {
        return ['success' => false, 'errors' => ['No changes provided.']];
    }

    $sql = 'UPDATE accounts SET ' . implode(', ', $sets) . ' WHERE id = :id';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);

    return ['success' => true];
}

/**
 * Process a transaction on an account. Types: deposit, withdrawal, transfer.
 * For transfer, provide targetAccountId.
 */
function accounts_process_transaction(
    int $userId,
    int $accountId,
    string $type,
    float $amount,
    string $description,
    ?int $targetAccountId = null
): array {
    $pdo = get_db_connection();
    if ($amount <= 0) {
        return ['success' => false, 'errors' => ['Amount must be positive.']];
    }

    $stmt = $pdo->prepare('SELECT id, balance FROM accounts WHERE id = :id AND user_id = :uid FOR UPDATE');
    $stmt->execute(['id' => $accountId, 'uid' => $userId]);
    $source = $stmt->fetch();
    if (!$source) {
        return ['success' => false, 'errors' => ['Source account not found.']];
    }

    $category = expense_auto_categorize($description, $amount, $type);
    $pdo->beginTransaction();

    try {
        if ($type === 'deposit') {
            $newBalance = $source['balance'] + $amount;
            $stmt = $pdo->prepare('UPDATE accounts SET balance = :balance WHERE id = :id');
            $stmt->execute(['balance' => $newBalance, 'id' => $accountId]);

            insert_transaction($pdo, $userId, $accountId, $category, $description, $amount);
        } elseif ($type === 'withdrawal') {
            if ($source['balance'] < $amount) {
                $pdo->rollBack();
                return ['success' => false, 'errors' => ['Insufficient funds.']];
            }
            $newBalance = $source['balance'] - $amount;
            $stmt = $pdo->prepare('UPDATE accounts SET balance = :balance WHERE id = :id');
            $stmt->execute(['balance' => $newBalance, 'id' => $accountId]);

            insert_transaction($pdo, $userId, $accountId, $category, $description, -$amount);
        } elseif ($type === 'transfer') {
            if ($source['balance'] < $amount) {
                $pdo->rollBack();
                return ['success' => false, 'errors' => ['Insufficient funds for transfer.']];
            }
            if (!$targetAccountId || $targetAccountId === $accountId) {
                $pdo->rollBack();
                return ['success' => false, 'errors' => ['Target account is invalid.']];
            }

            $stmt = $pdo->prepare('SELECT id, balance FROM accounts WHERE id = :id AND user_id = :uid FOR UPDATE');
            $stmt->execute(['id' => $targetAccountId, 'uid' => $userId]);
            $target = $stmt->fetch();
            if (!$target) {
                $pdo->rollBack();
                return ['success' => false, 'errors' => ['Target account not found.']];
            }

            $stmt = $pdo->prepare('UPDATE accounts SET balance = :balance WHERE id = :id');
            $stmt->execute(['balance' => $source['balance'] - $amount, 'id' => $accountId]);
            $stmt->execute(['balance' => $target['balance'] + $amount, 'id' => $targetAccountId]);

            insert_transaction($pdo, $userId, $accountId, $category, $description . ' (transfer out)', -$amount);
            insert_transaction($pdo, $userId, $targetAccountId, $category, $description . ' (transfer in)', $amount);
        } else {
            $pdo->rollBack();
            return ['success' => false, 'errors' => ['Unknown transaction type.']];
        }

        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['Transaction failed.']];
    }
}

function insert_transaction(PDO $pdo, int $userId, int $accountId, string $category, string $description, float $amount): void
{
    $stmt = $pdo->prepare('
        INSERT INTO transactions (user_id, account_id, date, category, description, amount, created_at)
        VALUES (:uid, :account, CURDATE(), :category, :description, :amount, NOW())
    ');
    $stmt->execute([
        'uid' => $userId,
        'account' => $accountId,
        'category' => $category,
        'description' => $description,
        'amount' => $amount,
    ]);
}

function accounts_get_transactions(int $userId, array $filters = []): array
{
    $pdo = get_db_connection();
    $where = ['user_id = :uid'];
    $params = ['uid' => $userId];

    if (!empty($filters['from'])) {
        $where[] = 'date >= :from';
        $params['from'] = $filters['from'];
    }
    if (!empty($filters['to'])) {
        $where[] = 'date <= :to';
        $params['to'] = $filters['to'];
    }
    if (!empty($filters['type'])) {
        if ($filters['type'] === 'income') {
            $where[] = 'amount >= 0';
        } elseif ($filters['type'] === 'expense') {
            $where[] = 'amount < 0';
        }
    }
    if (!empty($filters['category'])) {
        $where[] = 'category = :category';
        $params['category'] = $filters['category'];
    }

    $sql = 'SELECT * FROM transactions WHERE ' . implode(' AND ', $where) . ' ORDER BY date DESC, created_at DESC';
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll() ?: [];
}

