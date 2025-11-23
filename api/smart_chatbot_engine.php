<?php
require_once '../config/database.php';

header('Content-Type: application/json');

// Get JSON input
$input = json_decode(file_get_contents('php://input'), true);
$message = $input['message'] ?? '';
$history = $input['history'] ?? [];

if (empty($message)) {
    echo json_encode(['success' => false, 'error' => 'Message is required']);
    exit;
}

try {
    $db = new Database();
    $pdo = $db->connect();

    // 1. Preprocess message
    $keywords = preprocessMessage($message);
    
    // 2. Search Knowledge Base
    // We'll score results based on keyword matches
    $stmt = $pdo->prepare("SELECT * FROM knowledge_base WHERE is_active = 1");
    $stmt->execute();
    $kbEntries = $stmt->fetchAll();
    
    $bestMatch = null;
    $highestScore = 0;
    
    foreach ($kbEntries as $entry) {
        $score = calculateScore($entry, $keywords, $message);
        
        if ($score > $highestScore) {
            $highestScore = $score;
            $bestMatch = $entry;
        }
    }
    
    // Threshold for acceptance
    if ($highestScore > 0.3) { // Adjustable threshold
        echo json_encode([
            'success' => true,
            'message' => $bestMatch['answer'],
            'score' => $highestScore,
            'suggestions' => getSuggestions($pdo, $bestMatch['category'])
        ]);
    } else {
        // Fallback if no good match found
        echo json_encode([
            'success' => false,
            'message' => "Maaf, Inem kurang paham maksudnya. 🤔 Coba tanya yang lain ya, misalnya tentang menu atau cara pesan!",
            'suggestions' => ['Menu apa aja?', 'Cara pesan?', 'Lokasi dimana?']
        ]);
    }

} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function preprocessMessage($text) {
    // Convert to lowercase
    $text = strtolower($text);
    // Remove punctuation
    $text = preg_replace('/[^\w\s]/', '', $text);
    // Split into words
    $words = explode(' ', $text);
    // Remove common stop words (optional, simple list for now)
    $stopWords = ['yang', 'di', 'ke', 'dari', 'ini', 'itu', 'dan', 'atau', 'saya', 'aku', 'mau', 'ingin', 'tanya'];
    return array_diff($words, $stopWords);
}

function calculateScore($entry, $userKeywords, $rawMessage) {
    $score = 0;
    
    // Check for exact phrase match in question (High weight)
    if (stripos($entry['question'], $rawMessage) !== false) {
        $score += 2.0;
    }
    
    // Check keywords match
    $entryKeywords = explode(',', strtolower($entry['keywords']));
    $entryKeywords = array_map('trim', $entryKeywords);
    
    foreach ($userKeywords as $word) {
        // Match against entry keywords
        foreach ($entryKeywords as $k) {
            if (stripos($k, $word) !== false) {
                $score += 0.5;
            }
        }
        
        // Match against question words
        if (stripos($entry['question'], $word) !== false) {
            $score += 0.3;
        }
        
        // Match against answer words (Lower weight)
        if (stripos($entry['answer'], $word) !== false) {
            $score += 0.1;
        }
    }
    
    // Priority boost
    $score += ($entry['priority'] * 0.1);
    
    return $score;
}

function getSuggestions($pdo, $category) {
    // Get other questions from the same category or high priority ones
    $stmt = $pdo->prepare("
        SELECT question FROM knowledge_base 
        WHERE category = ? AND is_active = 1 
        ORDER BY RAND() LIMIT 3
    ");
    $stmt->execute([$category]);
    return $stmt->fetchAll(PDO::FETCH_COLUMN);
}
?>