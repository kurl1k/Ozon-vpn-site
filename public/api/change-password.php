<?php
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$telegramId = $data['telegramId'] ?? '';
$oldPassword = $data['oldPassword'] ?? '';
$newPassword = $data['newPassword'] ?? '';

if (!$telegramId || !$oldPassword || !$newPassword) {
    http_response_code(400);
    echo json_encode(['error' => 'all fields required']);
    exit;
}

// Получаем текущий хеш пароля
$stmt = $pdo->prepare("SELECT password_hash FROM user_auth WHERE user_id = ?");
$stmt->execute([$telegramId]);
$auth = $stmt->fetch();

if (!$auth) {
    echo json_encode(['error' => 'user_not_registered']);
    exit;
}

// Проверяем старый пароль
if (!password_verify($oldPassword, $auth['password_hash'])) {
    echo json_encode(['error' => 'wrong_password']);
    exit;
}

// Хешируем новый пароль
$newHash = password_hash($newPassword, PASSWORD_DEFAULT);

// Обновляем пароль
$stmt = $pdo->prepare("UPDATE user_auth SET password_hash = ?, updated_at = datetime('now') WHERE user_id = ?");
$stmt->execute([$newHash, $telegramId]);

echo json_encode(['success' => true]);
?>
