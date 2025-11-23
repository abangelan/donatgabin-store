<?php
header('Content-Type: application/json');
require_once '../config/database.php';

try {
    $db = new Database();
    $pdo = $db->connect();
    
    // Get products with category info
    $products = $pdo->query("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.created_at DESC
    ")->fetchAll();
    
    // Get categories
    $categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
    
    // Get settings
    $settingsData = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
    $settings = [];
    foreach($settingsData as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }
    
    echo json_encode([
        'products' => $products,
        'categories' => $categories,
        'settings' => $settings,
        'status' => 'success'
    ]);
    
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Failed to load chatbot data',
        'message' => $e->getMessage(),
        'status' => 'error'
    ]);
}
?>