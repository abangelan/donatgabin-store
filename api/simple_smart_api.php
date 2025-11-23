<?php
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $_POST['action'] === 'smart_response') {
    try {
        require_once '../config/database.php';
        
        $message = $_POST['message'] ?? '';
        if (empty($message)) {
            throw new Exception('Message is required');
        }
        
        $db = new Database();
        $pdo = $db->connect();
        
        // Load knowledge base
        $kbQuery = $pdo->query("SELECT * FROM knowledge_base WHERE is_active = 1 ORDER BY priority DESC")->fetchAll();
        
        // Improved knowledge base search to avoid false positives
        $lowerMessage = strtolower($message);
        $kbResponse = null;
        $bestMatch = null;
        $bestScore = 0;
        
        foreach ($kbQuery as $kb) {
            $keywords = explode(',', strtolower($kb['keywords']));
            $score = 0;
            
            // Count how many keywords match
            $matches = 0;
            foreach ($keywords as $keyword) {
                $keyword = trim($keyword);
                if (empty($keyword)) continue;
                
                // Use word boundary to avoid partial matches in words
                if (preg_match('/\b' . preg_quote($keyword, '/') . '\b/i', $lowerMessage)) {
                    $matches++;
                }
            }
            
            // Only consider as match if at least 1 keyword matches well
            // and calculate score based on multiple factors
            if ($matches > 0) {
                // Score based on matches and priority
                $score += $matches * 10;
                $score += $kb['priority'] * 5;
                
                // Additional score if question is similar to user message
                similar_text($lowerMessage, strtolower($kb['question']), $percent);
                if ($percent > 75) {
                    $score += 20; // Higher weight for question similarity
                } else if ($percent > 50) {
                    $score += 10;
                }
                
                // Update best match if this is better
                if ($score > $bestScore) {
                    $bestScore = $score;
                    $bestMatch = $kb;
                }
            }
        }
        
        if ($bestMatch && $bestScore > 15) { // Only return if score is high enough
            $kbResponse = $bestMatch['answer'];
        }
        
        if ($kbResponse) {
            echo json_encode([
                'success' => true,
                'message' => $kbResponse,
                'type' => 'knowledge_base',
                'suggestions' => generateSuggestions($lowerMessage)
            ]);
            exit;
        }
        
        // Fallback to intent-based responses (same as test)
        $intent = detectIntent($lowerMessage);
        $response = generateIntentResponse($intent, $lowerMessage);
        
        echo json_encode([
            'success' => true,
            'message' => $response,
            'type' => 'intent_based',
            'suggestions' => generateSuggestions($lowerMessage)
        ]);
        
    } catch (Exception $e) {
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
} else {
    echo json_encode(['error' => 'Invalid request']);
}

function detectIntent($message) {
    if (strpos($message, 'bahan') !== false || strpos($message, 'ingredients') !== false) {
        return 'product_ingredients';
    } elseif (strpos($message, 'gabin') !== false && strpos($message, 'apa') !== false) {
        return 'gabin_explanation';  
    } elseif (strpos($message, 'alergi') !== false || strpos($message, 'aman') !== false) {
        return 'product_allergen';
    } elseif (strpos($message, 'jam') !== false && strpos($message, 'buka') !== false) {
        return 'business_hours';
    } elseif (strpos($message, 'harga') !== false || strpos($message, 'berapa') !== false) {
        return 'price_inquiry';
    } elseif (strpos($message, 'recommend') !== false || strpos($message, 'enak') !== false) {
        return 'recommendation';
    } elseif (strpos($message, 'pesan') !== false || strpos($message, 'order') !== false) {
        return 'order_inquiry';
    } elseif (strpos($message, 'hai') !== false || strpos($message, 'halo') !== false) {
        return 'greeting';
    }
    
    return 'general';
}

function generateIntentResponse($intent, $message) {
    switch ($intent) {
        case 'product_ingredients':
            return "🍩 Donat kami menggunakan bahan-bahan premium kakak: kentang segar (bukan instan!), tepung terigu berkualitas tinggi, telur kampung, ragi aktif, gula pasir, dan minyak sayur. Semua bahan halal, higienis, dan fresh made daily! No pengawet artificial ya 👨‍🍳✨";
            
        case 'gabin_explanation':
            return "🧁 Gabin itu kue tradisional Indonesia yang super lembut kakak! Bentuknya seperti cupcake tapi isiannya ada fla vanilla atau coklat yang creamy banget. Teksturnya empuk, manis pas di lidah, dan nggak bikin eneg. Beda sama donat yang pakai kentang, gabin ini pakai adonan khusus dengan teknik traditional. Must try banget! ✨";
            
        case 'product_allergen':
            return "⚠️ Untuk keamanan kakak, produk kami mengandung: Telur, Susu, dan Gluten. Kalau ada alergi khusus seperti kacang, seafood, dll, mohon inform sebelum pesan ya! Kami bisa carikan alternatif atau modify resep yang aman untuk kakak 🙏";
            
        case 'business_hours':
            return "🕐 Toko kami buka setiap hari: Senin-Jumat: 07:00-21:00 WIB, Weekend: 07:00-22:00 WIB. Kalau weekend biasanya lebih ramai, jadi mungkin perlu antri dikit ya kakak! Atau bisa pre-order untuk avoid antrian 😊";
            
        case 'price_inquiry':
            return "💰 Harga produk kami sangat terjangkau kakak! Donat mulai dari Rp 8.000, Gabin mulai dari Rp 12.000. Ada juga paket hemat yang lebih ekonomis! Mau lihat menu lengkap dengan harga? 😊";
            
        case 'recommendation':
            return "⭐ Rekomendasi Inem hari ini: Donat Coklat Kentang (best seller!), Gabin Fla Vanilla (premium choice), atau Paket Hemat (value for money). Semuanya fresh made dan enak banget! Mau yang mana kakak? 😋";
            
        case 'order_inquiry':
            return "📱 Cara pesan super mudah kakak! Pilih produk di website → klik '+' → masuk keranjang → checkout via WhatsApp. Otomatis ke nomor kami dengan format pesanan yang rapi! Atau mau Inem bantu pilihkan menu? 😊";
            
        case 'greeting':
            $hour = (int)date('H');
            $timeGreeting = $hour < 12 ? 'pagi' : ($hour < 15 ? 'siang' : ($hour < 18 ? 'sore' : 'malam'));
            return "Selamat $timeGreeting kakak! 😊 Saya Inem, pelayan virtual Donat Gabin Smart. Senang bisa bantu kakak hari ini! Ada yang bisa Inem bantu? Mau lihat menu atau ada pertanyaan lain? 🍩✨";
            
        default:
            return "Hmm, Inem masih belajar untuk pertanyaan ini nih kakak 🤔 Bisa dijelaskan lebih detail? Atau mau tanya tentang menu, cara pesan, atau info toko kami? Inem siap bantu! 😊";
    }
}

function generateSuggestions($message) {
    if (strpos($message, 'bahan') !== false || strpos($message, 'ingredients') !== false) {
        return ['Aman untuk alergi?', 'Berapa kalorinya?', 'Cara penyimpanannya?'];
    } elseif (strpos($message, 'gabin') !== false) {
        return ['Rasa gabin apa saja?', 'Beda gabin vs donat?', 'Harga gabin berapa?'];
    } elseif (strpos($message, 'harga') !== false) {
        return ['Ada paket hemat?', 'Menu terlaris apa?', 'Cara pesan gimana?'];
    } else {
        return ['Lihat menu lengkap', 'Rekomendasi dong', 'Cara pesan', 'Info promo'];
    }
}
?>