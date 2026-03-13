<?php
require_once 'db.php';

$data = json_decode(file_get_contents('php://input'), true);
$name = $data['name'] ?? '';
$rating = $data['rating'] ?? 5;
$text = $data['text'] ?? '';
$telegramId = $data['telegramId'] ?? null;

// Убедимся что таблица существует
$pdo->exec("
    CREATE TABLE IF NOT EXISTS site_reviews (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        name TEXT NOT NULL,
        rating INTEGER CHECK (rating >= 1 AND rating <= 5),
        text TEXT NOT NULL,
        user_id INTEGER,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        is_approved BOOLEAN DEFAULT 0
    )
");

// Если есть telegramId, проверим существует ли пользователь
$userId = null;
if ($telegramId) {
    $stmt = $pdo->prepare("SELECT telegram_id FROM users WHERE telegram_id = ?");
    $stmt->execute([$telegramId]);
    if ($stmt->fetch()) {
        $userId = $telegramId;
    }
}

$stmt = $pdo->prepare("
    INSERT INTO site_reviews (name, rating, text, user_id) 
    VALUES (?, ?, ?, ?)
");
$stmt->execute([$name, $rating, $text, $userId]);

header('Content-Type: application/json');
echo json_encode(['success' => true]);
?>
