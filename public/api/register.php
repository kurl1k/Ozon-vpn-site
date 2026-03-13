<?php
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$telegramId = $data['telegramId'] ?? '';
$password = $data['password'] ?? '';

if (!$telegramId || !$password) {
    http_response_code(400);
    echo json_encode(['error' => 'telegramId and password required']);
    exit;
}

// Проверяем существует ли пользователь
$stmt = $pdo->prepare("SELECT telegram_id FROM users WHERE telegram_id = ?");
$stmt->execute([$telegramId]);
$user = $stmt->fetch();

if (!$user) {
    echo json_encode(['error' => 'user_not_found']);
    exit;
}

// Хешируем пароль
$passwordHash = password_hash($password, PASSWORD_DEFAULT);

// Сохраняем пароль (создаём таблицу если нет)
$pdo->exec("
    CREATE TABLE IF NOT EXISTS user_auth (
        user_id INTEGER PRIMARY KEY,
        password_hash TEXT NOT NULL,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(telegram_id)
    )
");

// Проверяем есть ли уже пароль
$stmt = $pdo->prepare("SELECT user_id FROM user_auth WHERE user_id = ?");
$stmt->execute([$telegramId]);
$exists = $stmt->fetch();

if ($exists) {
    echo json_encode(['error' => 'user_already_registered']);
    exit;
}

// Сохраняем пароль
$stmt = $pdo->prepare("INSERT INTO user_auth (user_id, password_hash) VALUES (?, ?)");
$stmt->execute([$telegramId, $passwordHash]);

echo json_encode(['success' => true]);
?>
