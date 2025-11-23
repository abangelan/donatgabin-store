<?php
require_once 'config/database.php';

$db = new Database();
$pdo = $db->connect();

// Get settings
$settings = [];
$stmt = $pdo->query("SELECT setting_key, setting_value FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row['setting_value'];
}

$page = $_GET['page'] ?? 'about';
$pageTitle = 'Halaman Tidak Ditemukan';
$content = '<p class="text-center text-gray-500">Maaf, halaman yang Anda cari tidak ditemukan.</p>';

// Fetch page from database
$stmt = $pdo->prepare("SELECT title, content FROM pages WHERE slug = ?");
$stmt->execute([$page]);
$pageData = $stmt->fetch();

if ($pageData) {
    $pageTitle = $pageData['title'];
    $content = $pageData['content'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?> - <?php echo $settings['store_name'] ?? 'Donat Gabin Smart'; ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Poppins', 'sans-serif'],
                        heading: ['Outfit', 'sans-serif'],
                    },
                    colors: {
                        'brand-primary': '#8B4513',
                        'brand-secondary': '#D2691E',
                        'brand-accent': '#FFA500',
                        'brand-light': '#FDF5E6',
                        'brand-dark': '#3E2723',
                    }
                }
            }
        }
    </script>
</head>
<body class="bg-gray-50 font-sans text-gray-800">
    <!-- Navbar -->
    <nav class="fixed w-full z-50 transition-all duration-300 bg-white/90 backdrop-blur-md shadow-sm">
        <div class="container mx-auto px-4 py-3">
            <div class="flex justify-between items-center">
                <!-- Logo -->
                <a href="index.php" class="flex items-center gap-2 group">
                    <div class="w-10 h-10 bg-brand-primary text-white rounded-full flex items-center justify-center text-xl shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-cookie-bite"></i>
                    </div>
                    <span class="text-xl font-heading font-bold text-brand-dark group-hover:text-brand-primary transition-colors">
                        <?php echo $settings['store_name'] ?? 'Donat Gabin'; ?>
                    </span>
                </a>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center gap-8">
                    <a href="info.php?page=about" class="text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'about' ? 'text-brand-primary font-bold' : ''; ?>">Tentang Kami</a>
                    <a href="info.php?page=order" class="text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'order' ? 'text-brand-primary font-bold' : ''; ?>">Cara Pemesanan</a>
                    <a href="info.php?page=shipping" class="text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'shipping' ? 'text-brand-primary font-bold' : ''; ?>">Info Pengiriman</a>
                    <a href="info.php?page=faq" class="text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'faq' ? 'text-brand-primary font-bold' : ''; ?>">FAQ</a>
                </div>
                
                <!-- Right Side -->
                <div class="flex items-center gap-4">
                    <a href="index.php" class="hidden md:inline-flex px-4 py-2 rounded-full bg-gray-100 hover:bg-gray-200 text-gray-700 font-medium transition-colors text-sm items-center">
                        <i class="fas fa-arrow-left mr-2"></i> Kembali ke Menu
                    </a>

                    <!-- Mobile Menu Button -->
                    <button id="mobile-menu-btn" class="md:hidden w-10 h-10 bg-white border border-gray-200 rounded-full flex items-center justify-center text-brand-primary shadow-sm hover:bg-gray-50 transition-colors">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden mt-4 pb-4 border-t border-gray-100 animate-fade-in">
                <div class="flex flex-col gap-2 pt-4">
                    <a href="info.php?page=about" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'about' ? 'bg-brand-light text-brand-primary' : ''; ?>">
                        <i class="fas fa-info-circle w-6"></i> Tentang Kami
                    </a>
                    <a href="info.php?page=order" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'order' ? 'bg-brand-light text-brand-primary' : ''; ?>">
                        <i class="fas fa-shopping-cart w-6"></i> Cara Pemesanan
                    </a>
                    <a href="info.php?page=shipping" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'shipping' ? 'bg-brand-light text-brand-primary' : ''; ?>">
                        <i class="fas fa-truck w-6"></i> Info Pengiriman
                    </a>
                    <a href="info.php?page=faq" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors <?php echo $page === 'faq' ? 'bg-brand-light text-brand-primary' : ''; ?>">
                        <i class="fas fa-question-circle w-6"></i> FAQ
                    </a>
                    <div class="border-t border-gray-100 my-2"></div>
                    <a href="index.php" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors">
                        <i class="fas fa-arrow-left w-6"></i> Kembali ke Menu
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Content -->
    <div class="pt-24 pb-16 min-h-screen">
        <div class="container mx-auto px-4 max-w-4xl">
            <div class="bg-white rounded-3xl shadow-xl overflow-hidden">
                <!-- Header Banner -->
                <div class="bg-brand-primary p-8 md:p-12 text-center text-white relative overflow-hidden">
                    <div class="absolute top-0 left-0 w-full h-full opacity-10">
                        <i class="fas fa-cookie text-9xl absolute -top-10 -left-10 transform rotate-45"></i>
                        <i class="fas fa-cookie-bite text-9xl absolute -bottom-10 -right-10 transform -rotate-12"></i>
                    </div>
                    <h1 class="text-3xl md:text-4xl font-heading font-bold relative z-10"><?php echo $pageTitle; ?></h1>
                    <div class="w-16 h-1 bg-brand-accent mx-auto mt-4 rounded-full relative z-10"></div>
                </div>

                <!-- Main Content -->
                <div class="p-8 md:p-12">
                    <?php echo $content; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-brand-dark text-white py-8 text-center">
        <div class="container mx-auto px-4">
            <p class="text-gray-400 text-sm">&copy; <?php echo date('Y'); ?> <?php echo $settings['store_name'] ?? 'Donat Gabin Smart'; ?>. All rights reserved.</p>
        </div>
    </footer>

    <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
</body>
</html>
