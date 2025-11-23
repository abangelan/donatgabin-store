<?php
header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $db = new Database();
    $pdo = $db->connect();
    
    $stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
    $settings = [];
    
    while ($row = $stmt->fetch()) {
        $settings[$row['setting_key']] = $row['setting_value'];
    }
    
    echo json_encode($settings);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Failed to load settings']);
}
?>