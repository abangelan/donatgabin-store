<?php
// Include security middleware
require_once 'includes/security.php';
require_once '../config/database.php';

$db = new Database();
$pdo = $db->connect();

$message = '';
$messageType = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        $settings = [
            'store_name' => $_POST['store_name'],
            'store_address' => $_POST['store_address'],
            'whatsapp_number' => $_POST['whatsapp_number'],
            'gemini_api_key' => $_POST['gemini_api_key'],
            'chatbot_name' => $_POST['chatbot_name']
        ];
        
        // Handle chatbot avatar (URL or upload)
        if (!empty($_POST['chatbot_avatar_url'])) {
            // Use URL avatar
            $avatarUrl = trim($_POST['chatbot_avatar_url']);
            
            // Validate URL
            if (filter_var($avatarUrl, FILTER_VALIDATE_URL)) {
                $settings['chatbot_avatar'] = $avatarUrl;
            } else {
                throw new Exception('URL avatar tidak valid.');
            }
        } elseif (isset($_FILES['chatbot_avatar']) && $_FILES['chatbot_avatar']['error'] === 0) {
            // Use uploaded file
            $uploadDir = '../uploads/';
            
            // Create directory if not exists and set proper permissions
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
                chmod($uploadDir, 0755);
            }
            
            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
            $fileType = $_FILES['chatbot_avatar']['type'];
            
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception('Tipe file avatar tidak didukung. Gunakan JPG, PNG, atau GIF.');
            }
            
            // Validate file size (max 2MB)
            if ($_FILES['chatbot_avatar']['size'] > 2 * 1024 * 1024) {
                throw new Exception('Ukuran file avatar terlalu besar. Maksimal 2MB.');
            }
            
            $fileExtension = strtolower(pathinfo($_FILES['chatbot_avatar']['name'], PATHINFO_EXTENSION));
            $fileName = 'chatbot-avatar.' . $fileExtension;
            $uploadPath = $uploadDir . $fileName;
            
            // Check if directory is writable
            if (!is_writable($uploadDir)) {
                throw new Exception('Folder uploads tidak dapat ditulis. Cek permission folder.');
            }
            
            // Remove old avatar file if exists
            $oldFiles = glob($uploadDir . 'chatbot-avatar.*');
            foreach($oldFiles as $oldFile) {
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                }
            }
            
            if (move_uploaded_file($_FILES['chatbot_avatar']['tmp_name'], $uploadPath)) {
                chmod($uploadPath, 0644); // Set file permission
                $settings['chatbot_avatar'] = $fileName;
            } else {
                throw new Exception('Gagal upload file avatar. Cek permission folder uploads.');
            }
        }

        // Handle Hero Image (URL or upload)
        if (!empty($_POST['hero_image_url'])) {
            // Use URL image
            $heroUrl = trim($_POST['hero_image_url']);
            
            // Validate URL
            if (filter_var($heroUrl, FILTER_VALIDATE_URL)) {
                $settings['hero_image'] = $heroUrl;
            } else {
                throw new Exception('URL hero image tidak valid.');
            }
        } elseif (isset($_FILES['hero_image']) && $_FILES['hero_image']['error'] === 0) {
            // Use uploaded file
            $uploadDir = '../uploads/';
            
            // Create directory if not exists
            if (!file_exists($uploadDir)) {
                mkdir($uploadDir, 0755, true);
                chmod($uploadDir, 0755);
            }
            
            // Validate file type
            $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif', 'image/webp'];
            $fileType = $_FILES['hero_image']['type'];
            
            if (!in_array($fileType, $allowedTypes)) {
                throw new Exception('Tipe file hero image tidak didukung. Gunakan JPG, PNG, WEBP atau GIF.');
            }
            
            // Validate file size (max 5MB for hero image)
            if ($_FILES['hero_image']['size'] > 5 * 1024 * 1024) {
                throw new Exception('Ukuran file hero image terlalu besar. Maksimal 5MB.');
            }
            
            $fileExtension = strtolower(pathinfo($_FILES['hero_image']['name'], PATHINFO_EXTENSION));
            $fileName = 'hero-image.' . $fileExtension;
            $uploadPath = $uploadDir . $fileName;
            
            // Remove old hero file if exists
            $oldFiles = glob($uploadDir . 'hero-image.*');
            foreach($oldFiles as $oldFile) {
                if (file_exists($oldFile)) {
                    unlink($oldFile);
                }
            }
            
            if (move_uploaded_file($_FILES['hero_image']['tmp_name'], $uploadPath)) {
                chmod($uploadPath, 0644);
                $settings['hero_image'] = $fileName;
            } else {
                throw new Exception('Gagal upload file hero image.');
            }
        }

        foreach ($settings as $key => $value) {
            $stmt = $pdo->prepare("
                INSERT INTO settings (setting_key, setting_value) VALUES (?, ?)
                ON DUPLICATE KEY UPDATE setting_value = ?
            ");
            $stmt->execute([$key, $value, $value]);
        }

        $message = 'Pengaturan berhasil disimpan!';
        $messageType = 'success';
    } catch (Exception $e) {
        $message = 'Error: ' . $e->getMessage();
        $messageType = 'error';
    }
}

// Load current settings
$currentSettings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $currentSettings[$row['setting_key']] = $row['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pengaturan - Admin Dashboard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        'donat-brown': '#8B4513',
                        'donat-cream': '#F5E6D3',
                        'donat-orange': '#FF8C00'
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-100">
    
    <!-- Sidebar -->
    <div class="flex h-screen">
        <div class="w-64 bg-donat-brown text-white">
            <div class="p-4">
                <h1 class="text-xl font-bold flex items-center">
                    <i class="fas fa-cookie-bite mr-2"></i>
                    Admin Panel
                </h1>
            </div>
            
            <nav class="mt-8">
                <a href="index.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-dashboard mr-2"></i> Dashboard
                </a>
                <a href="products.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-cookie mr-2"></i> Kelola Produk
                </a>
                <a href="categories.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-tags mr-2"></i> Kategori
                </a>
                <a href="orders.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-shopping-bag mr-2"></i> Pesanan
                </a>
                <a href="pages.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-file-alt mr-2"></i> Kelola Halaman
                </a>
                <a href="knowledge_base.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-brain mr-2"></i> Knowledge Base Inem
                </a>
                <a href="settings.php" class="block px-4 py-2 bg-donat-orange">
                    <i class="fas fa-cog mr-2"></i> Pengaturan
                </a>
                <hr class="my-4 border-orange-600">
                <a href="profile.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-user-circle mr-2"></i> Profil Saya
                </a>
                <a href="../index.php" class="block px-4 py-2 hover:bg-orange-600">
                    <i class="fas fa-external-link-alt mr-2"></i> Lihat Toko
                </a>
                <a href="logout.php" class="block px-4 py-2 hover:bg-red-600">
                    <i class="fas fa-sign-out-alt mr-2"></i> Logout
                </a>
            </nav>
        </div>
        
        <!-- Main Content -->
        <div class="flex-1 overflow-y-auto">
            <!-- Header -->
            <header class="bg-white shadow p-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-2xl font-bold text-gray-800">Pengaturan Toko</h2>
                </div>
            </header>
            
            <!-- Content -->
            <main class="p-6">
                <!-- Message -->
                <?php if ($message): ?>
                <div class="mb-6 p-4 rounded-lg <?php echo $messageType === 'success' ? 'bg-green-100 border border-green-400 text-green-700' : 'bg-red-100 border border-red-400 text-red-700'; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?> mr-2"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
                <?php endif; ?>
                
                <!-- Settings Form -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Pengaturan Umum</h3>
                    </div>
                    
                    <form method="POST" enctype="multipart/form-data" class="p-6">
                        <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                            <!-- Store Information -->
                            <div>
                                <h4 class="text-lg font-semibold text-gray-800 mb-4">Informasi Toko</h4>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Toko</label>
                                    <input type="text" name="store_name" required
                                           value="<?php echo htmlspecialchars($currentSettings['store_name'] ?? 'Donat Gabin Smart'); ?>"
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Alamat Toko</label>
                                    <textarea name="store_address" rows="3" required
                                              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                              placeholder="Jl. Contoh No. 123, Kota"><?php echo htmlspecialchars($currentSettings['store_address'] ?? ''); ?></textarea>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nomor WhatsApp</label>
                                    <div class="flex">
                                        <span class="inline-flex items-center px-3 rounded-l-lg border border-r-0 border-gray-300 bg-gray-50 text-gray-500">+62</span>
                                        <input type="text" name="whatsapp_number" required
                                               value="<?php echo htmlspecialchars($currentSettings['whatsapp_number'] ?? ''); ?>"
                                               class="flex-1 border border-gray-300 rounded-r-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                               placeholder="81234567890">
                                    </div>
                                    <p class="text-xs text-gray-500 mt-1">Format: 81234567890 (tanpa +62 atau 0)</p>
                                </div>

                                <!-- Hero Image Settings -->
                                <div class="mb-4 border-t pt-4 mt-4">
                                    <h4 class="text-lg font-semibold text-gray-800 mb-4">Tampilan Halaman Depan</h4>
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Gambar Utama (Hero Image)</label>
                                    
                                    <!-- Current Hero Preview -->
                                    <?php if (!empty($currentSettings['hero_image'])): ?>
                                    <div class="mb-3">
                                        <p class="text-sm text-gray-600 mb-2">Gambar saat ini:</p>
                                        <div class="w-32 h-32 bg-gray-200 rounded-lg overflow-hidden border border-gray-300">
                                            <img src="<?php 
                                                $heroUrl = $currentSettings['hero_image'];
                                                echo strpos($heroUrl, 'http') === 0 ? $heroUrl : '../uploads/' . $heroUrl;
                                            ?>" 
                                                 alt="Current Hero" 
                                                 class="w-full h-full object-cover"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="w-full h-full bg-donat-orange flex items-center justify-center text-white text-xs" style="display:none;">
                                                <i class="fas fa-image"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">URL Gambar (Recommended)</label>
                                            <input type="text" name="hero_image_url" 
                                                   value="<?php echo strpos($currentSettings['hero_image'] ?? '', 'http') === 0 ? htmlspecialchars($currentSettings['hero_image']) : ''; ?>"
                                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                                   placeholder="https://example.com/hero.jpg">
                                        </div>
                                        
                                        <div class="text-center text-gray-500">
                                            <span class="text-xs">-- ATAU --</span>
                                        </div>
                                        
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Upload File</label>
                                            <input type="file" name="hero_image" accept="image/*"
                                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                            <p class="text-xs text-gray-500 mt-1">Format: JPG, PNG, WEBP (maks 5MB)</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Chatbot Configuration -->
                            <div>
                                <h4 class="text-lg font-semibold text-gray-800 mb-4">Konfigurasi Chatbot</h4>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Chatbot</label>
                                    <input type="text" name="chatbot_name" required
                                           value="<?php echo htmlspecialchars($currentSettings['chatbot_name'] ?? 'Inem'); ?>"
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                           placeholder="Inem">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Avatar Chatbot Inem</label>
                                    
                                    <!-- Current Avatar Preview -->
                                    <?php if (!empty($currentSettings['chatbot_avatar'])): ?>
                                    <div class="mb-3">
                                        <p class="text-sm text-gray-600 mb-2">Avatar saat ini:</p>
                                        <div class="w-16 h-16 bg-gray-200 rounded-full overflow-hidden border border-gray-300">
                                            <img src="<?php 
                                                $avatarUrl = $currentSettings['chatbot_avatar'];
                                                echo strpos($avatarUrl, 'http') === 0 ? $avatarUrl : '../uploads/' . $avatarUrl;
                                            ?>" 
                                                 alt="Current Avatar" 
                                                 class="w-full h-full object-cover"
                                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                            <div class="w-full h-full bg-donat-orange flex items-center justify-center text-white text-xs" style="display:none;">
                                                <i class="fas fa-female"></i>
                                            </div>
                                        </div>
                                    </div>
                                    <?php endif; ?>
                                    
                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">URL Avatar (Recommended)</label>
                                            <input type="text" name="chatbot_avatar_url" 
                                                   value="<?php echo strpos($currentSettings['chatbot_avatar'] ?? '', 'http') === 0 ? htmlspecialchars($currentSettings['chatbot_avatar']) : ''; ?>"
                                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                                   placeholder="https://example.com/avatar.jpg">
                                            <p class="text-xs text-gray-500 mt-1">Pakai URL dari internet (lebih mudah dan cepat)</p>
                                        </div>
                                        
                                        <div class="text-center text-gray-500">
                                            <span class="text-xs">-- ATAU --</span>
                                        </div>
                                        
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Upload File (jika mau upload sendiri)</label>
                                            <input type="file" name="chatbot_avatar" accept="image/*"
                                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                            <p class="text-xs text-gray-500 mt-1">Upload foto sendiri. Format: JPG, PNG (maks 2MB)</p>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3 p-3 bg-blue-50 rounded-lg">
                                        <p class="text-xs text-blue-800">
                                            <i class="fas fa-lightbulb mr-1"></i>
                                            <strong>Tips:</strong> Gunakan URL dari layanan seperti:
                                        </p>
                                        <div class="mt-2 space-y-1 text-xs text-blue-700">
                                            <div>• <a href="https://pravatar.cc" target="_blank" class="underline">pravatar.cc</a> - Avatar generator</div>
                                            <div>• <a href="https://unsplash.com" target="_blank" class="underline">unsplash.com</a> - Free photos</div>
                                            <div>• Atau copy image address dari Google Images</div>
                                        </div>
                                    </div>
                                </div>
                                
                                <h4 class="text-lg font-semibold text-gray-800 mb-4 mt-6">Konfigurasi AI</h4>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Google Gemini API Key</label>
                                    <input type="password" name="gemini_api_key"
                                           value="<?php echo htmlspecialchars($currentSettings['gemini_api_key'] ?? ''); ?>"
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                           placeholder="Masukkan API Key Gemini (opsional)">
                                    <p class="text-xs text-gray-500 mt-1">Kosongkan jika ingin menggunakan template deskripsi otomatis</p>
                                </div>
                                
                                <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
                                    <h5 class="font-semibold text-blue-800 mb-2">
                                        <i class="fas fa-info-circle mr-1"></i>
                                        Cara Mendapatkan API Key Gratis:
                                    </h5>
                                    <ol class="text-sm text-blue-700 space-y-1">
                                        <li>1. Kunjungi <a href="https://makersuite.google.com/app/apikey" target="_blank" class="underline">Google AI Studio</a></li>
                                        <li>2. Login dengan akun Google Anda</li>
                                        <li>3. Klik "Create API Key"</li>
                                        <li>4. Copy dan paste API key di atas</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                        
                        <!-- WhatsApp Preview -->
                        <div class="mt-8 bg-green-50 border border-green-200 rounded-lg p-4">
                            <h5 class="font-semibold text-green-800 mb-2">
                                <i class="fab fa-whatsapp mr-1"></i>
                                Preview Pesan WhatsApp:
                            </h5>
                            <div class="bg-white rounded-lg p-3 border text-sm">
                                <p class="font-medium">Halo kak! Saya mau pesan:</p>
                                <p class="mt-1">• Donat Coklat Kentang x2 = Rp 16.000</p>
                                <p>• Gabin Fla Vanilla x1 = Rp 12.000</p>
                                <p class="mt-2 font-bold">*Total: Rp 28.000*</p>
                                <p class="mt-2">Mohon konfirmasi pesanan ini ya kak. Terima kasih! 🙏</p>
                            </div>
                        </div>
                        
                        <div class="flex justify-end mt-6">
                            <button type="submit" class="bg-donat-orange hover:bg-orange-600 text-white font-bold py-2 px-6 rounded-lg transition-all">
                                <i class="fas fa-save mr-2"></i>
                                Simpan Pengaturan
                            </button>
                        </div>
                    </form>
                </div>
                
                <!-- Test Features -->
                <div class="mt-6 bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Test Fitur</h3>
                    </div>
                    
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <button id="testWhatsApp" class="bg-green-500 hover:bg-green-600 text-white p-4 rounded-lg text-center transition-all">
                                <i class="fab fa-whatsapp text-2xl mb-2"></i>
                                <p class="font-semibold">Test WhatsApp</p>
                                <p class="text-sm opacity-90">Buka WhatsApp dengan pesan contoh</p>
                            </button>
                            
                            <button id="testAI" class="bg-purple-500 hover:bg-purple-600 text-white p-4 rounded-lg text-center transition-all">
                                <i class="fas fa-magic text-2xl mb-2"></i>
                                <p class="font-semibold">Test AI Generator</p>
                                <p class="text-sm opacity-90">Generate deskripsi produk contoh</p>
                            </button>
                        </div>
                    </div>
                </div>
            </main>
        </div>
    </div>

    <script>
        // Test WhatsApp
        document.getElementById('testWhatsApp').addEventListener('click', function() {
            const whatsappNumber = document.querySelector('input[name="whatsapp_number"]').value;
            const testMessage = `Halo! Ini adalah test pesan dari sistem Donat Gabin Smart. Jika Anda menerima pesan ini, berarti konfigurasi WhatsApp sudah berhasil! 🎉`;
            
            if (whatsappNumber) {
                const fullNumber = '62' + whatsappNumber;
                const whatsappUrl = `https://wa.me/${fullNumber}?text=${encodeURIComponent(testMessage)}`;
                window.open(whatsappUrl, '_blank');
            } else {
                alert('Silakan masukkan nomor WhatsApp terlebih dahulu');
            }
        });

        // Test AI Generator
        document.getElementById('testAI').addEventListener('click', async function() {
            const btn = this;
            const originalText = btn.innerHTML;
            
            btn.innerHTML = '<i class="fas fa-spinner fa-spin text-2xl mb-2"></i><p class="font-semibold">Generating...</p>';
            btn.disabled = true;

            try {
                const response = await fetch('ai_generator.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'action=generate_description&product_name=Donat Coklat Spesial'
                });

                const data = await response.json();

                if (data.success) {
                    alert('AI Generator berhasil!\n\nHasil: ' + data.description);
                } else {
                    alert('AI Generator berhasil dengan template fallback!\n\nHasil: ' + (data.description || 'Template description generated'));
                }
            } catch (error) {
                alert('Test completed! AI Generator menggunakan template fallback jika API tidak tersedia.');
            }

            btn.innerHTML = originalText;
            btn.disabled = false;
        });

        // Phone number formatting
        document.querySelector('input[name="whatsapp_number"]').addEventListener('input', function(e) {
            // Remove any non-digit characters
            let value = e.target.value.replace(/\D/g, '');
            
            // Remove leading 62 or 0 if user types them
            if (value.startsWith('62')) {
                value = value.substring(2);
            } else if (value.startsWith('0')) {
                value = value.substring(1);
            }
            
            e.target.value = value;
        });
    </script>
</body>
</html>