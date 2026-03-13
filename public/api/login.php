<?php
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$telegramId = $data['telegramId'] ?? '';
$password = $data['password'] ?? '';

header('Content-Type: application/json');

if (!$telegramId) {
    http_response_code(400);
    echo json_encode(['error' => 'telegramId required']);
    exit;
}

// Проверяем существует ли пользователь
try {
    $stmt = $pdo->prepare("SELECT telegram_id FROM users WHERE telegram_id = ?");
    $stmt->execute([$telegramId]);
    $user = $stmt->fetch();
} catch (PDOException $e) {
    echo json_encode(['error' => 'database_error', 'message' => $e->getMessage()]);
    exit;
}

if (!$user) {
    echo json_encode(['error' => 'user_not_found']);
    exit;
}

// Проверяем пароль (если есть таблица user_auth)
$passwordValid = true;
try {
    $stmt = $pdo->prepare("SELECT password_hash FROM user_auth WHERE user_id = ?");
    $stmt->execute([$telegramId]);
    $auth = $stmt->fetch();
    
    if ($auth) {
        // Если пароль есть в БД - проверяем
        $passwordValid = password_verify($password, $auth['password_hash']);
    }
    // Если пароля нет - пропускаем (для старых пользователей)
} catch (PDOException $e) {
    // Таблицы нет - пропускаем
}

if (!$passwordValid) {
    echo json_encode(['error' => 'wrong_password']);
    exit;
}

// Генерируем session token
$token = bin2hex(random_bytes(32));
$expires = date('Y-m-d H:i:s', strtotime('+30 days'));

// Удаляем старые сессии этого пользователя
try {
    $stmt = $pdo->prepare("DELETE FROM sessions WHERE user_id = ?");
    $stmt->execute([$telegramId]);
} catch (PDOException $e) {
    // Таблицы нет - игнорируем
}

// Создаём новую сессию
try {
    $stmt = $pdo->prepare("INSERT INTO sessions (user_id, token, ip_address, user_agent, expires_at) VALUES (?, ?, ?, ?, ?)");
    $stmt->execute([$telegramId, $token, $_SERVER['REMOTE_ADDR'] ?? '', $_SERVER['HTTP_USER_AGENT'] ?? '', $expires]);
} catch (PDOException $e) {
    // Таблицы нет - просто возвращаем токен
}

echo json_encode([
    'success' => true,
    'token' => $token
]);
?>
