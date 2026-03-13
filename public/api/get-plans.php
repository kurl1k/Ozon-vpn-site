<?php
require_once 'db.php';

header('Content-Type: application/json');

try {
    // Проверим какие таблицы есть в БД
    $stmt = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' ORDER BY name");
    $tables = $stmt->fetchAll();
    
    // Проверим есть ли таблица plans
    $hasPlans = false;
    foreach ($tables as $table) {
        if ($table['name'] === 'plans') {
            $hasPlans = true;
            break;
        }
    }
    
    if (!$hasPlans) {
        echo json_encode([
            'status' => 'error',
            'message' => 'Table "plans" not found in database',
            'available_tables' => array_column($tables, 'name')
        ]);
        exit;
    }
    
    // Получаем планы
    $stmt = $pdo->query("SELECT plan_id, plan_name, months, price FROM plans ORDER BY price");
    $plans = $stmt->fetchAll();
    
    if (empty($plans)) {
        echo json_encode([
            'status' => 'empty',
            'message' => 'No plans found in table',
            'tables' => array_column($tables, 'name')
        ]);
    } else {
        echo json_encode($plans);
    }
    
} catch(PDOException $e) {
    echo json_encode([
        'error' => 'Query failed',
        'message' => $e->getMessage()
    ]);
}
?>
