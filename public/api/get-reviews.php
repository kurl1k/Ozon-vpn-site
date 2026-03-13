<?php
require_once 'db.php';

header('Content-Type: application/json');

try {
    // Создаём таблицу для отзывов если её нет
    $pdo->exec("
        CREATE TABLE IF NOT EXISTS site_reviews (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            rating INTEGER CHECK (rating >= 1 AND rating <= 5),
            text TEXT NOT NULL,
            user_id INTEGER,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
            is_approved BOOLEAN DEFAULT 1
        )
    ");
    
    // Получаем одобренные отзывы
    $stmt = $pdo->query("
        SELECT id, name, rating, text, created_at 
        FROM site_reviews 
        WHERE is_approved = 1
        ORDER BY created_at DESC
        LIMIT 20
    ");
    $reviews = $stmt->fetchAll();
    
    echo json_encode($reviews);
    
} catch(PDOException $e) {
    echo json_encode([
        'error' => 'Failed to load reviews',
        'message' => $e->getMessage()
    ]);
}
?>
