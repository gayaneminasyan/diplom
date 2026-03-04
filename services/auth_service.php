<?php
declare(strict_types=1);

require_once __DIR__ . '/../config.php';

/**
 * Register a new user with validation and default profile.
 *
 * @param array $input [name, email, password, confirm_password]
 * @return array {success: bool, errors?: string[], user_id?: int}
 */
function auth_register_user(array $input): array
{
    $pdo = get_db_connection();

    $name = trim($input['name'] ?? '');
    $email = filter_var($input['email'] ?? '', FILTER_VALIDATE_EMAIL) ?: null;
    $password = (string)($input['password'] ?? '');
    $confirm = (string)($input['confirm_password'] ?? '');

    $errors = [];
    if ($name === '') {
        $errors[] = 'Name is required.';
    }
    if (!$email) {
        $errors[] = 'Valid email is required.';
    }
    if ($password === '' || strlen($password) < 8) {
        $errors[] = 'Password must be at least 8 characters.';
    }
    if ($password !== $confirm) {
        $errors[] = 'Passwords do not match.';
    }

    if ($errors) {
        return ['success' => false, 'errors' => $errors];
    }

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
    $stmt->execute(['email' => $email]);
    if ($stmt->fetchColumn() > 0) {
        return ['success' => false, 'errors' => ['An account with this email already exists.']];
    }

    $hash = password_hash($password, PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('INSERT INTO users (name, email, password_hash, role, created_at) VALUES (:name, :email, :hash, :role, NOW())');
        $stmt->execute([
            'name' => $name,
            'email' => $email,
            'hash' => $hash,
            'role' => 'user',
        ]);
        $userId = (int)$pdo->lastInsertId();

        // Default profile and security settings
        $stmt = $pdo->prepare('INSERT INTO user_profiles (user_id, currency, locale, created_at) VALUES (:uid, :currency, :locale, NOW())');
        $stmt->execute([
            'uid' => $userId,
            'currency' => 'USD',
            'locale' => 'en-US',
        ]);

        $stmt = $pdo->prepare('INSERT INTO user_security_settings (user_id, two_factor_enabled, alerts_enabled, created_at) VALUES (:uid, :two_factor, :alerts, NOW())');
        $stmt->execute([
            'uid' => $userId,
            'two_factor' => 0,
            'alerts' => 1,
        ]);

        $pdo->commit();

        $_SESSION['user_id'] = $userId;
        $_SESSION['user_name'] = $name;
        $_SESSION['role'] = 'user';

        return ['success' => true, 'user_id' => $userId];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['Registration failed. Please try again.']];
    }
}

/**
 * Authenticate user credentials and create a session.
 *
 * @return array {success: bool, errors?: string[]}
 */
function auth_login(string $email, string $password): array
{
    $pdo = get_db_connection();
    $email = filter_var($email, FILTER_VALIDATE_EMAIL) ?: null;
    if (!$email || $password === '') {
        return ['success' => false, 'errors' => ['Please provide a valid email and password.']];
    }

    $stmt = $pdo->prepare('SELECT id, name, email, password_hash, role FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return ['success' => false, 'errors' => ['Incorrect email or password.']];
    }

    $_SESSION['user_id'] = (int)$user['id'];
    $_SESSION['user_name'] = $user['name'];
    $_SESSION['role'] = $user['role'];

    return ['success' => true];
}

function auth_logout(): void
{
    $_SESSION = [];
    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
    }
    session_destroy();
}

/**
 * Initiate a password reset by generating a token.
 *
 * @return array {success: bool, errors?: string[], token?: string}
 */
function auth_initiate_password_reset(string $email): array
{
    $pdo = get_db_connection();
    $email = filter_var($email, FILTER_VALIDATE_EMAIL) ?: null;
    if (!$email) {
        return ['success' => false, 'errors' => ['Valid email is required.']];
    }

    $stmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();
    if (!$user) {
        return ['success' => false, 'errors' => ['No account found for this email.']];
    }

    $token = bin2hex(random_bytes(32));
    $hash = hash('sha256', $token);

    $stmt = $pdo->prepare('INSERT INTO password_resets (user_id, token_hash, expires_at, created_at) VALUES (:uid, :hash, DATE_ADD(NOW(), INTERVAL 1 HOUR), NOW())');
    $stmt->execute([
        'uid' => (int)$user['id'],
        'hash' => $hash,
    ]);

    // In a real system you would email the raw $token.
    return ['success' => true, 'token' => $token];
}

/**
 * Complete a password reset.
 */
function auth_reset_password(string $token, string $newPassword): array
{
    $pdo = get_db_connection();
    if (strlen($newPassword) < 8) {
        return ['success' => false, 'errors' => ['Password must be at least 8 characters.']];
    }

    $hash = hash('sha256', $token);
    $stmt = $pdo->prepare('SELECT user_id FROM password_resets WHERE token_hash = :hash AND expires_at > NOW() ORDER BY created_at DESC LIMIT 1');
    $stmt->execute(['hash' => $hash]);
    $row = $stmt->fetch();
    if (!$row) {
        return ['success' => false, 'errors' => ['Invalid or expired reset token.']];
    }

    $userId = (int)$row['user_id'];
    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $stmt->execute(['hash' => $passwordHash, 'id' => $userId]);

        $stmt = $pdo->prepare('DELETE FROM password_resets WHERE user_id = :id');
        $stmt->execute(['id' => $userId]);

        $pdo->commit();
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['Could not reset password.']];
    }
}

function auth_get_profile(int $userId): ?array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('
        SELECT u.id, u.name, u.email, u.role,
               p.currency, p.locale
        FROM users u
        LEFT JOIN user_profiles p ON p.user_id = u.id
        WHERE u.id = :id
        LIMIT 1
    ');
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function auth_update_profile(int $userId, array $data): array
{
    $pdo = get_db_connection();
    $name = trim($data['name'] ?? '');
    $currency = trim($data['currency'] ?? 'USD');
    $locale = trim($data['locale'] ?? 'en-US');

    if ($name === '') {
        return ['success' => false, 'errors' => ['Name is required.']];
    }

    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare('UPDATE users SET name = :name WHERE id = :id');
        $stmt->execute(['name' => $name, 'id' => $userId]);

        $stmt = $pdo->prepare('
            INSERT INTO user_profiles (user_id, currency, locale, created_at)
            VALUES (:id, :currency, :locale, NOW())
            ON DUPLICATE KEY UPDATE currency = VALUES(currency), locale = VALUES(locale)
        ');
        $stmt->execute([
            'id' => $userId,
            'currency' => $currency,
            'locale' => $locale,
        ]);

        $pdo->commit();
        $_SESSION['user_name'] = $name;
        return ['success' => true];
    } catch (Throwable $e) {
        $pdo->rollBack();
        return ['success' => false, 'errors' => ['Could not update profile.']];
    }
}

function auth_change_password(int $userId, string $current, string $newPassword): array
{
    $pdo = get_db_connection();
    if (strlen($newPassword) < 8) {
        return ['success' => false, 'errors' => ['New password must be at least 8 characters.']];
    }

    $stmt = $pdo->prepare('SELECT password_hash FROM users WHERE id = :id');
    $stmt->execute(['id' => $userId]);
    $row = $stmt->fetch();
    if (!$row || !password_verify($current, $row['password_hash'])) {
        return ['success' => false, 'errors' => ['Current password is incorrect.']];
    }

    $hash = password_hash($newPassword, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
    $stmt->execute(['hash' => $hash, 'id' => $userId]);

    return ['success' => true];
}

function auth_update_security_settings(int $userId, bool $twoFactor, bool $alerts): array
{
    $pdo = get_db_connection();
    $stmt = $pdo->prepare('
        INSERT INTO user_security_settings (user_id, two_factor_enabled, alerts_enabled, created_at)
        VALUES (:id, :two_factor, :alerts, NOW())
        ON DUPLICATE KEY UPDATE two_factor_enabled = VALUES(two_factor_enabled), alerts_enabled = VALUES(alerts_enabled)
    ');
    $stmt->execute([
        'id' => $userId,
        'two_factor' => $twoFactor ? 1 : 0,
        'alerts' => $alerts ? 1 : 0,
    ]);

    return ['success' => true];
}

