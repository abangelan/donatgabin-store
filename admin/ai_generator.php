<?php
class AIGenerator {
    private $apiKey;
    private $apiUrl = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-pro:generateContent';
    
    public function __construct() {
        // Load API key from database settings
        require_once '../config/database.php';
        $db = new Database();
        $pdo = $db->connect();
        
        $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = 'gemini_api_key'");
        $stmt->execute();
        $result = $stmt->fetch();
        
        $this->apiKey = $result['setting_value'] ?? '';
    }
    
    public function generateProductDescription($productName) {
        // If no API key, use fallback template
        if (empty($this->apiKey)) {
            return $this->generateTemplateDescription($productName);
        }
        
        $prompt = "Buatkan deskripsi produk makanan yang menarik dan menggugah selera untuk '{$productName}'. 
                   Deskripsi harus dalam bahasa Indonesia yang santai dan friendly, maksimal 2-3 kalimat. 
                   Target pasar adalah ibu-ibu rumah tangga dan anak muda. 
                   Fokus pada rasa, tekstur, dan momen yang tepat untuk menikmatinya.
                   Jangan gunakan kata-kata berlebihan seperti 'sangat lezat sekali' tapi gunakan kata yang natural dan mengundang.";
        
        try {
            $response = $this->callGeminiAPI($prompt);
            if ($response) {
                return $response;
            }
        } catch (Exception $e) {
            error_log("Gemini API Error: " . $e->getMessage());
        }
        
        // Fallback to template if API fails
        return $this->generateTemplateDescription($productName);
    }
    
    private function callGeminiAPI($prompt) {
        $data = [
            'contents' => [
                [
                    'parts' => [
                        ['text' => $prompt]
                    ]
                ]
            ],
            'generationConfig' => [
                'temperature' => 0.7,
                'topK' => 40,
                'topP' => 0.95,
                'maxOutputTokens' => 200
            ]
        ];
        
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $this->apiUrl . '?key=' . $this->apiKey);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json'
        ]);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        
        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error = curl_error($ch);
        curl_close($ch);
        
        if ($error) {
            throw new Exception("cURL Error: " . $error);
        }
        
        if ($httpCode !== 200) {
            throw new Exception("HTTP Error: " . $httpCode);
        }
        
        $responseData = json_decode($response, true);
        
        if (isset($responseData['candidates'][0]['content']['parts'][0]['text'])) {
            return trim($responseData['candidates'][0]['content']['parts'][0]['text']);
        }
        
        return null;
    }
    
    private function generateTemplateDescription($productName) {
        // Smart template system based on product name keywords
        $templates = [];
        $lowerName = strtolower($productName);
        
        if (strpos($lowerName, 'donat') !== false) {
            if (strpos($lowerName, 'coklat') !== false) {
                $templates[] = "Donat kentang lembut dengan lapisan coklat yang kaya, cocok dinikmati saat santai bersama keluarga atau teman-teman.";
                $templates[] = "Perpaduan sempurna donat kentang empuk dengan topping coklat manis yang meleleh di lidah, perfect untuk menemani waktu istirahat.";
            } elseif (strpos($lowerName, 'keju') !== false) {
                $templates[] = "Donat kentang dengan taburan keju melimpah yang gurih, memberikan sensasi rasa yang unik dan memanjakan lidah.";
                $templates[] = "Kelembutan donat kentang berpadu dengan kelezatan keju yang creamy, cocok untuk cemilan di berbagai suasana.";
            } elseif (strpos($lowerName, 'strawberry') !== false) {
                $templates[] = "Donat kentang dengan glaze strawberry yang segar dan manis, memberikan warna dan rasa yang ceria untuk hari-hari Anda.";
                $templates[] = "Kombinasi donat kentang empuk dengan rasa strawberry yang menyegarkan, perfect untuk brightening your day.";
            } else {
                $templates[] = "Donat kentang tradisional dengan tekstur lembut dan rasa autentik yang dibuat dengan resep turun temurun.";
                $templates[] = "Kelezatan donat kentang yang empuk dan manis, cocok dinikmati kapan saja sebagai cemilan favorit keluarga.";
            }
        } elseif (strpos($lowerName, 'gabin') !== false) {
            if (strpos($lowerName, 'vanilla') !== false) {
                $templates[] = "Kue gabin lembut dengan isian fla vanilla yang creamy, memberikan pengalaman rasa premium di setiap gigitan.";
                $templates[] = "Tekstur gabin yang soft berpadu dengan kelezatan fla vanilla yang smooth, perfect untuk special moments.";
            } elseif (strpos($lowerName, 'coklat') !== false) {
                $templates[] = "Gabin dengan perpaduan coklat dan keju yang rich, memberikan sensasi rasa indulgent yang tak terlupakan.";
                $templates[] = "Kue gabin premium dengan kombinasi coklat dan keju yang melting in your mouth, cocok untuk celebrating little moments.";
            } else {
                $templates[] = "Kue gabin tradisional dengan tekstur lembut dan rasa autentik yang dibuat dengan teknik khusus.";
                $templates[] = "Kelembutan gabin yang melt in your mouth dengan rasa yang pas, perfect untuk afternoon treats.";
            }
        } elseif (strpos($lowerName, 'paket') !== false) {
            $templates[] = "Paket hemat yang memberikan variety rasa dalam satu pembelian, cocok untuk sharing moments bersama orang tersayang.";
            $templates[] = "Kombinasi pilihan terbaik dalam satu paket ekonomis, perfect untuk gathering atau family time yang memorable.";
        } else {
            // Generic templates
            $templates[] = "{$productName} yang dibuat dengan bahan-bahan berkualitas, memberikan cita rasa autentik yang memanjakan lidah.";
            $templates[] = "Nikmati kelezatan {$productName} dengan tekstur yang perfect dan rasa yang pas di hati, cocok untuk berbagai momen spesial.";
            $templates[] = "{$productName} premium dengan kualitas terbaik, perfect untuk menemani waktu santai atau as a special treat.";
        }
        
        return $templates[array_rand($templates)];
    }
    
    public function generateProductTags($productName) {
        $tags = [];
        $lowerName = strtolower($productName);
        
        // Basic categorization
        if (strpos($lowerName, 'donat') !== false) {
            $tags[] = 'kentang';
            $tags[] = 'empuk';
        }
        
        if (strpos($lowerName, 'gabin') !== false) {
            $tags[] = 'premium';
            $tags[] = 'lembut';
        }
        
        // Flavor tags
        if (strpos($lowerName, 'coklat') !== false) {
            $tags[] = 'coklat';
            $tags[] = 'manis';
        }
        
        if (strpos($lowerName, 'keju') !== false) {
            $tags[] = 'keju';
            $tags[] = 'gurih';
        }
        
        if (strpos($lowerName, 'strawberry') !== false) {
            $tags[] = 'strawberry';
            $tags[] = 'segar';
        }
        
        if (strpos($lowerName, 'vanilla') !== false) {
            $tags[] = 'vanilla';
            $tags[] = 'creamy';
        }
        
        // Target audience tags
        if (strpos($lowerName, 'paket') !== false) {
            $tags[] = 'hemat';
            $tags[] = 'keluarga';
        }
        
        // Default tags if none found
        if (empty($tags)) {
            $tags = ['lezat', 'berkualitas', 'favorit'];
        }
        
        return array_unique(array_slice($tags, 0, 4));
    }
}

// Handle AJAX requests
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    header('Content-Type: application/json');
    
    $action = $_POST['action'];
    $generator = new AIGenerator();
    
    try {
        if ($action === 'generate_description') {
            $productName = $_POST['product_name'] ?? '';
            if (empty($productName)) {
                throw new Exception('Product name is required');
            }
            
            $description = $generator->generateProductDescription($productName);
            echo json_encode(['success' => true, 'description' => $description]);
        } else {
            throw new Exception('Invalid action');
        }
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'error' => $e->getMessage()]);
    }
    exit;
}
?>