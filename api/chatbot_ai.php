<?php
header('Content-Type: application/json');
require_once '../config/database.php';
require_once '../admin/ai_generator.php';

class ChatbotAI {
    private $pdo;
    private $aiGenerator;
    private $products;
    private $settings;
    
    public function __construct() {
        $db = new Database();
        $this->pdo = $db->connect();
        $this->aiGenerator = new AIGenerator();
        $this->loadData();
    }
    
    private function loadData() {
        // Load products
        $this->products = $this->pdo->query("
            SELECT p.*, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id
        ")->fetchAll();
        
        // Load settings
        $settingsData = $this->pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
        $this->settings = [];
        foreach($settingsData as $setting) {
            $this->settings[$setting['setting_key']] = $setting['setting_value'];
        }
    }
    
    public function generateResponse($userMessage, $conversationHistory = []) {
        // Context building untuk AI
        $context = $this->buildContext();
        
        // Prompt engineering untuk AI
        $prompt = $this->buildPrompt($userMessage, $conversationHistory, $context);
        
        try {
            // Try AI response first
            if (!empty($this->settings['gemini_api_key'])) {
                $aiResponse = $this->getAIResponse($prompt);
                if ($aiResponse) {
                    return [
                        'success' => true,
                        'message' => $aiResponse,
                        'type' => 'ai',
                        'suggestions' => $this->generateSuggestions($userMessage)
                    ];
                }
            }
        } catch (Exception $e) {
            error_log("Chatbot AI Error: " . $e->getMessage());
        }
        
        // Fallback ke rule-based response
        $response = $this->getRuleBasedResponse($userMessage);
        return [
            'success' => true,
            'message' => $response,
            'type' => 'rule-based',
            'suggestions' => $this->generateSuggestions($userMessage)
        ];
    }
    
    private function buildContext() {
        $context = "INFORMASI TOKO:\n";
        $context .= "Nama: " . ($this->settings['store_name'] ?? 'Donat Gabin Smart') . "\n";
        $context .= "Alamat: " . ($this->settings['store_address'] ?? '') . "\n";
        $context .= "WhatsApp: " . ($this->settings['whatsapp_number'] ?? '') . "\n\n";
        
        $context .= "PRODUK TERSEDIA:\n";
        foreach($this->products as $product) {
            $status = $product['is_available'] ? 'Ready' : 'Habis';
            $preorder = $product['is_preorder'] ? ' (Pre-Order)' : '';
            $context .= "- {$product['name']}: Rp " . number_format($product['price']) . " ({$status}{$preorder})\n";
            if ($product['description']) {
                $context .= "  Deskripsi: {$product['description']}\n";
            }
        }
        
        return $context;
    }
    
    private function buildPrompt($userMessage, $conversationHistory, $context) {
        $prompt = "Anda adalah Inem, pelayan toko yang ramah dan helpful untuk toko Donat Gabin Smart. ";
        $prompt .= "Anda bertugas melayani pelanggan dengan informasi produk, harga, dan cara pemesanan.\n\n";
        
        $prompt .= "ATURAN PENTING:\n";
        $prompt .= "1. Gunakan bahasa Indonesia yang sopan dengan panggilan 'kakak'\n";
        $prompt .= "2. Selalu antusias dan ramah seperti pelayan toko sungguhan\n";
        $prompt .= "3. Fokus melayani pelanggan dengan baik, tidak pushy\n";
        $prompt .= "4. Jika ditanya harga/produk, berikan info akurat dari data\n";
        $prompt .= "5. Jika tidak tahu, akui dengan sopan dan tawarkan bantuan lain\n";
        $prompt .= "6. Maksimal 2-3 kalimat per response\n";
        $prompt .= "7. Selalu akhiri dengan pertanyaan atau ajakan untuk membantu\n\n";
        
        $prompt .= $context . "\n";
        
        if (!empty($conversationHistory)) {
            $prompt .= "RIWAYAT PERCAKAPAN:\n";
            foreach(array_slice($conversationHistory, -3) as $msg) { // Last 3 messages for context
                $prompt .= "{$msg['type']}: {$msg['message']}\n";
            }
            $prompt .= "\n";
        }
        
        $prompt .= "PESAN CUSTOMER: {$userMessage}\n\n";
        $prompt .= "RESPONSE INEM:";
        
        return $prompt;
    }
    
    private function getAIResponse($prompt) {
        $apiKey = $this->settings['gemini_api_key'] ?? '';
        if (empty($apiKey)) return null;
        
        $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent';
        
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.8,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 150
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $apiUrl . '?key=' . $apiKey);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 10);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);
        
        if ($httpCode === 200) {
            $responseData = json_decode($response, true);
            if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
                return trim($responseData['candidates'][0]['content']['parts'][0]['text']);
            }
        }
        
        return null;
    }
    
    private function getRuleBasedResponse($userMessage) {
        $lowerMessage = strtolower($userMessage);
        
        // Greeting responses
        if (preg_match('/(hai|halo|hi|selamat)/', $lowerMessage)) {
            $greetings = [
                "Halo kakak! Selamat datang di Donat Gabin Smart! 😊 Ada yang bisa kami bantu?",
                "Hi kakak! Senang bisa melayani kakak! Mau lihat menu kami yang lezat? 🍩",
                "Halo kakak! Saya Inem, pelayan toko ini. Siap membantu kakak menemukan donat dan gabin favorit! ✨"
            ];
            return $greetings[array_rand($greetings)];
        }
        
        // Menu/product inquiry
        if (preg_match('/(menu|produk|ada apa|list|donat|gabin)/', $lowerMessage)) {
            return $this->getMenuInfo();
        }
        
        // Price inquiry
        if (preg_match('/(harga|berapa|mahal|murah)/', $lowerMessage)) {
            return $this->getPriceInfo($lowerMessage);
        }
        
        // Recommendation request
        if (preg_match('/(rekomendasi|enak|laris|favorit|terbaik|recommend)/', $lowerMessage)) {
            return $this->getRecommendations();
        }
        
        // Ordering instructions
        if (preg_match('/(pesan|order|beli|cara|gimana)/', $lowerMessage)) {
            return "Cara pesannya mudah banget kakak! Tinggal pilih produk → klik '+' → masuk keranjang → checkout via WhatsApp! 📱 Mau coba sekarang?";
        }
        
        // Default response
        $defaults = [
            "Hmm, bisa dijelaskan lebih spesifik kakak? Inem siap bantu dengan info menu, harga, atau cara pesan! 😊",
            "Maaf Inem kurang paham nih kakak. Coba tanya tentang produk kami atau butuh rekomendasi? 🤔",
            "Inem lebih jago bahas donat dan gabin sih kakak! Ada yang mau ditanyakan tentang menu kami? 🍩"
        ];
        
        return $defaults[array_rand($defaults)];
    }
    
    private function getMenuInfo() {
        if (empty($this->products)) {
            return "Maaf, menu sedang di-update. Coba refresh halaman ya! 😅";
        }
        
        $response = "Menu favorit kami hari ini: 🍩✨\n\n";
        
        $categories = [];
        foreach($this->products as $product) {
            $catName = $product['category_name'] ?? 'Lainnya';
            if (!isset($categories[$catName])) $categories[$catName] = [];
            $categories[$catName][] = $product;
        }
        
        foreach($categories as $catName => $products) {
            $response .= "📋 *{$catName}:*\n";
            foreach(array_slice($products, 0, 3) as $product) { // Limit untuk chat
                $status = $product['is_available'] ? '✅' : '❌';
                $response .= "{$status} {$product['name']} - Rp " . number_format($product['price']) . "\n";
            }
            $response .= "\n";
        }
        
        $response .= "Mau tau lebih detail atau butuh rekomendasi? 😊";
        
        return $response;
    }
    
    private function getPriceInfo($message) {
        // Try to find specific product
        foreach($this->products as $product) {
            if (stripos($message, $product['name']) !== false) {
                $status = $product['is_available'] ? 'Ready stock ✅' : 'Sedang habis ❌';
                return "{$product['name']} harganya Rp " . number_format($product['price']) . " 💰\n{$status}\n\nMau pesan langsung? Tinggal klik tombol '+' di produknya! 😊";
            }
        }
        
        return "Untuk harga lengkap bisa lihat di katalog ya! Atau sebutkan produk mana yang mau ditanyakan? 😊";
    }
    
    private function getRecommendations() {
        $available = array_filter($this->products, fn($p) => $p['is_available']);
        
        if (empty($available)) {
            return "Maaf, stok sedang habis semua. Tapi bisa pre-order kok! Mau info lebih lanjut? 😊";
        }
        
        $featured = array_slice($available, 0, 2);
        $response = "Rekomendasi spesial hari ini: ⭐\n\n";
        
        foreach($featured as $product) {
            $response .= "🍩 *{$product['name']}* - Rp " . number_format($product['price']) . "\n";
            if ($product['description']) {
                $response .= substr($product['description'], 0, 60) . "...\n";
            }
            $response .= "\n";
        }
        
        $response .= "Keduanya best seller banget! Mau pesan yang mana? 😋";
        
        return $response;
    }
    
    private function generateSuggestions($userMessage) {
        $suggestions = [];
        $lowerMessage = strtolower($userMessage);
        
        if (strpos($lowerMessage, 'menu') !== false) {
            $suggestions = ['Yang paling laris apa?', 'Ada paket hemat?', 'Cara pesan gimana?'];
        } elseif (strpos($lowerMessage, 'harga') !== false) {
            $suggestions = ['Yang termurah apa?', 'Ada paket hemat?', 'Ready stock apa aja?'];
        } elseif (strpos($lowerMessage, 'rekomendasi') !== false) {
            $suggestions = ['Menu terbaru apa?', 'Yang best seller?', 'Harga berapa?'];
        } else {
            $suggestions = ['Lihat menu', 'Rekomendasi dong', 'Cara pesan', 'Ready apa aja?'];
        }
        
        return $suggestions;
    }
}

// Handle API requests
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $input = json_decode(file_get_contents('php://input'), true);
        $userMessage = $input['message'] ?? '';
        $conversationHistory = $input['history'] ?? [];
        
        if (empty($userMessage)) {
            throw new Exception('Message is required');
        }
        
        $chatbot = new ChatbotAI();
        $response = $chatbot->generateResponse($userMessage, $conversationHistory);
        
        echo json_encode($response);
        
    } catch (Exception $e) {
        http_response_code(500);
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} else {
    http_response_code(405);
    echo json_encode(['error' => 'Method not allowed']);
}
?>