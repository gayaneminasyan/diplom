<?php
declare(strict_types=1);

require __DIR__ . '/../config.php';
require __DIR__ . '/assistant_service.php';
require_login();

header('Content-Type: application/json');

$raw = file_get_contents('php://input');
$data = json_decode($raw, true);
$message = isset($data['message']) ? trim((string)$data['message']) : '';

if ($message === '') {
    echo json_encode(['reply' => 'Please tell me something about your income, expenses, savings, or loans so I can help.']);
    exit;
}

echo json_encode([
    'reply' => assistant_generate_reply((int)$_SESSION['user_id'], $message),
]);

