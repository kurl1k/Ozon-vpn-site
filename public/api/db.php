<?php
// Включаем отображение ошибок для диагностики
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

$dbPath = '/home/user1/3xui-shopbot/data/users.db';

// Проверяем существует ли файл
if (!file_exists($dbPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database file not found at: ' . $dbPath]);
    exit;
}

// Проверяем читается ли файл
if (!is_readable($dbPath)) {
    http_response_code(500);
    echo json_encode(['error' => 'Database file not readable. Check permissions']);
    exit;
}

try {
    $pdo = new PDO("sqlite:$dbPath");
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    
    // Проверяем подключение простым запросом
    $pdo->query("SELECT 1");
    
} catch(PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Database connection failed',
        'message' => $e->getMessage(),
        'file' => $dbPath,
        'exists' => file_exists($dbPath) ? 'yes' : 'no',
        'readable' => is_readable($dbPath) ? 'yes' : 'no'
    ]);
    exit;
}
?>
