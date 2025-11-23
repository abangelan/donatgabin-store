<?php
session_start();
require_once 'config/database.php';

$db = new Database();
$pdo = $db->connect();

// Ambil data kategori dan produk
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();
$products = $pdo->query("
    SELECT p.*, c.name as category_name,
           GROUP_CONCAT(pi.image_url) as gallery_urls
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN product_images pi ON p.id = pi.product_id
    WHERE p.is_available = 1
    GROUP BY p.id
    ORDER BY p.created_at DESC
")->fetchAll();

// Ambil setting toko
$settings = [];
$settingsData = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll();
foreach($settingsData as $setting) {
    $settings[$setting['setting_key']] = $setting['setting_value'];
}
?>
<!DOCTYPE html>
<html lang="id" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $settings['store_name'] ?? 'Donat Gabin Smart'; ?> - Toko Online</title>
    
    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    
    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    
    <!-- Font Awesome untuk icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Colors & Config -->
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Outfit', 'sans-serif'],
                        heading: ['Poppins', 'sans-serif'],
                    },
                    colors: {
                        'brand-primary': '#8B4513',   /* Saddle Brown */
                        'brand-secondary': '#D2691E', /* Chocolate */
                        'brand-accent': '#FFA500',    /* Orange */
                        'brand-light': '#FFF8DC',     /* Cornsilk */
                        'brand-dark': '#3E2723',      /* Dark Brown */
                    },
                    boxShadow: {
                        'soft': '0 4px 20px -2px rgba(0, 0, 0, 0.1)',
                        'glow': '0 0 15px rgba(255, 165, 0, 0.3)',
                    }
                }
            }
        }
    </script>
    <style>
        /* Advanced Hero Animations */
        @keyframes gradient-shift {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        @keyframes float-slow {
            0%, 100% { transform: translate(0, 0px) scale(1); }
            50% { transform: translate(20px, -20px) scale(1.05); }
        }
        
        @keyframes float-slower {
            0%, 100% { transform: translate(0, 0px) scale(1); }
            50% { transform: translate(-30px, 30px) scale(1.1); }
        }
        
        @keyframes pulse-slow {
            0%, 100% { opacity: 0.3; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(1.1); }
        }
        
        @keyframes slide-in-left {
            from {
                opacity: 0;
                transform: translateX(-50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes slide-in-right {
            from {
                opacity: 0;
                transform: translateX(50px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes gradient-text {
            0%, 100% { background-position: 0% 50%; }
            50% { background-position: 100% 50%; }
        }
        
        .animate-gradient-shift {
            background-size: 200% 200%;
            animation: gradient-shift 15s ease infinite;
        }
        
        .animate-float-slow {
            animation: float-slow 8s ease-in-out infinite;
        }
        
        .animate-float-slower {
            animation: float-slower 12s ease-in-out infinite;
        }
        
        .animate-pulse-slow {
            animation: pulse-slow 4s ease-in-out infinite;
        }
        
        .animate-slide-in-left {
            animation: slide-in-left 0.8s ease-out forwards;
        }
        
        .animate-slide-in-right {
            animation: slide-in-right 0.8s ease-out forwards;
        }
        
        .animate-gradient-text {
            background-size: 200% 200%;
            animation: gradient-text 3s ease infinite;
        }
        
        .animation-delay-200 {
            animation-delay: 0.2s;
            opacity: 0;
        }
        
        .animation-delay-400 {
            animation-delay: 0.4s;
            opacity: 0;
        }
        
        .animation-delay-600 {
            animation-delay: 0.6s;
            opacity: 0;
        }
        
        @keyframes bounce-cart {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }
        
        .animate-bounce-cart {
            animation: bounce-cart 0.5s ease-in-out;
        }
        
        .glass-nav {
            background: rgba(255, 255, 255, 0.9);
            backdrop-filter: blur(10px);
            -webkit-backdrop-filter: blur(10px);
        }
        .hero-pattern {
            background-color: #FFF8DC;
            background-image: url("data:image/svg+xml,%3Csvg width='60' height='60' viewBox='0 0 60 60' xmlns='http://www.w3.org/2000/svg'%3E%3Cg fill='none' fill-rule='evenodd'%3E%3Cg fill='%238b4513' fill-opacity='0.05'%3E%3Cpath d='M36 34v-4h-2v4h-4v2h4v4h2v-4h4v-2h-4zm0-30V0h-2v4h-4v2h4v4h2V6h4V4h-4zM6 34v-4H4v4H0v2h4v4h2v-4h4v-2H6zM6 4V0H4v4H0v2h4v4h2V6h4V4H6z'/%3E%3C/g%3E%3C/g%3E%3C/svg%3E");
        }
        .scrollbar-hide::-webkit-scrollbar {
            display: none;
        }
        .scrollbar-hide {
            -ms-overflow-style: none;
            scrollbar-width: none;
        }
    </style>
</head>
<body class="bg-gray-50 text-gray-800 font-sans antialiased">
    
    <!-- Navbar -->
    <nav class="glass-nav fixed w-full z-50 transition-all duration-300 border-b border-gray-100 shadow-sm">
        <div class="container mx-auto px-4 py-3">
            <div class="flex items-center justify-between">
                <!-- Logo -->
                <div class="flex items-center gap-3 group cursor-pointer" onclick="window.location.href='index.php'">
                    <div class="w-10 h-10 bg-brand-primary rounded-full flex items-center justify-center text-white shadow-lg group-hover:scale-110 transition-transform">
                        <i class="fas fa-cookie-bite text-xl"></i>
                    </div>
                    <div>
                        <h1 class="text-xl font-heading font-bold text-brand-dark leading-tight">
                            <?php echo $settings['store_name'] ?? 'Donat Gabin'; ?>
                        </h1>
                        <p class="text-xs text-brand-secondary font-medium tracking-wide">PREMIUM TASTE</p>
                    </div>
                </div>

                <!-- Desktop Menu -->
                <div class="hidden md:flex items-center gap-8">
                    <a href="info.php?page=about" class="text-gray-600 hover:text-brand-primary font-medium transition-colors">Tentang Kami</a>
                    <a href="info.php?page=order" class="text-gray-600 hover:text-brand-primary font-medium transition-colors">Cara Pemesanan</a>
                    <a href="info.php?page=shipping" class="text-gray-600 hover:text-brand-primary font-medium transition-colors">Info Pengiriman</a>
                    <a href="info.php?page=faq" class="text-gray-600 hover:text-brand-primary font-medium transition-colors">FAQ</a>
                </div>
                
                <!-- Right Side -->
                <div class="flex items-center gap-4">
                    <!-- Cart Button -->
                    <button id="cartBtn" class="relative group">
                        <div class="flex items-center gap-2 px-4 py-2 bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 rounded-full shadow-lg hover:shadow-xl transition-all duration-300 hover:-translate-y-0.5">
                            <div class="relative">
                                <i class="fas fa-shopping-cart text-white text-xl group-hover:scale-110 transition-transform duration-300"></i>
                                <span id="cartCount" class="absolute -top-2 -right-2 bg-red-500 text-white text-[10px] font-bold rounded-full h-5 w-5 flex items-center justify-center shadow-md transform scale-0 transition-transform duration-300 animate-bounce-cart">0</span>
                            </div>
                            <span class="text-white font-semibold text-sm hidden sm:inline">Keranjang</span>
                        </div>
                    </button>

                    <!-- Mobile Menu Button -->
                    <button id="mobile-menu-btn" class="md:hidden w-10 h-10 bg-white border border-gray-200 rounded-full flex items-center justify-center text-brand-primary shadow-sm hover:bg-gray-50 transition-colors">
                        <i class="fas fa-bars text-lg"></i>
                    </button>
                </div>
            </div>

            <!-- Mobile Menu -->
            <div id="mobile-menu" class="hidden md:hidden mt-4 pb-4 border-t border-gray-100 animate-fade-in">
                <div class="flex flex-col gap-2 pt-4">
                    <a href="info.php?page=about" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors">
                        <i class="fas fa-info-circle w-6"></i> Tentang Kami
                    </a>
                    <a href="info.php?page=order" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors">
                        <i class="fas fa-shopping-cart w-6"></i> Cara Pemesanan
                    </a>
                    <a href="info.php?page=shipping" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors">
                        <i class="fas fa-truck w-6"></i> Info Pengiriman
                    </a>
                    <a href="info.php?page=faq" class="px-4 py-2 rounded-lg hover:bg-brand-light text-gray-600 hover:text-brand-primary font-medium transition-colors">
                        <i class="fas fa-question-circle w-6"></i> FAQ
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="relative pt-32 pb-20 overflow-hidden">
        <!-- Animated Gradient Background -->
        <div class="absolute inset-0 bg-gradient-to-br from-orange-50 via-pink-50 to-purple-50 animate-gradient-shift"></div>
        
        <!-- Floating Orbs -->
        <div class="absolute top-20 right-10 w-72 h-72 bg-gradient-to-br from-orange-400/20 to-pink-400/20 rounded-full blur-3xl animate-float-slow"></div>
        <div class="absolute bottom-20 left-10 w-96 h-96 bg-gradient-to-br from-purple-400/20 to-blue-400/20 rounded-full blur-3xl animate-float-slower"></div>
        <div class="absolute top-1/2 left-1/2 w-64 h-64 bg-gradient-to-br from-yellow-400/10 to-orange-400/10 rounded-full blur-3xl animate-pulse-slow"></div>
        
        <!-- Particles Container -->
        <div id="particles-hero" class="absolute inset-0"></div>
        
        <div class="container mx-auto px-4 relative z-10">
            <div class="flex flex-col md:flex-row items-center gap-12">
                <div class="w-full md:w-1/2 text-center md:text-left space-y-6">
                    <div class="inline-flex items-center gap-2 px-4 py-2 bg-white/80 backdrop-blur-sm rounded-full shadow-lg border border-orange-100 animate-slide-in-left">
                        <span class="w-2 h-2 bg-green-500 rounded-full animate-ping"></span>
                        <span class="w-2 h-2 bg-green-500 rounded-full absolute"></span>
                        <span class="text-sm font-medium text-gray-700">Buka Setiap Hari • Fresh Made</span>
                    </div>
                    
                    <h2 class="text-4xl md:text-6xl font-heading font-bold text-brand-dark leading-tight animate-slide-in-left animation-delay-200">
                        Nikmati Kelezatan <br>
                        <span class="text-transparent bg-clip-text bg-gradient-to-r from-orange-500 via-pink-500 to-purple-500 animate-gradient-text">
                            Tiada Tara
                        </span>
                    </h2>
                    
                    <p class="text-lg text-gray-600 max-w-lg mx-auto md:mx-0 leading-relaxed animate-slide-in-left animation-delay-400">
                        Donat kentang lembut dan kue gabin premium dengan berbagai varian rasa. Dibuat dengan bahan berkualitas untuk kepuasan Anda.
                    </p>
                    
                    <div class="flex flex-col sm:flex-row items-center gap-4 justify-center md:justify-start pt-4 animate-slide-in-left animation-delay-600">
                        <a href="#products" class="group px-8 py-4 bg-gradient-to-r from-orange-500 to-pink-500 hover:from-orange-600 hover:to-pink-600 text-white font-bold rounded-full shadow-lg hover:shadow-2xl hover:-translate-y-1 transition-all duration-300 flex items-center gap-2">
                            <span>Pesan Sekarang</span>
                            <i class="fas fa-arrow-right group-hover:translate-x-1 transition-transform"></i>
                        </a>
                        <a href="https://wa.me/<?php echo $settings['whatsapp_number'] ?? ''; ?>" target="_blank" class="group px-8 py-4 bg-white/80 backdrop-blur-sm text-gray-700 font-bold rounded-full shadow-md hover:shadow-xl border border-gray-200 hover:-translate-y-1 transition-all duration-300 flex items-center gap-2">
                            <i class="fab fa-whatsapp text-xl text-green-500 group-hover:scale-110 transition-transform"></i>
                            <span>Chat Admin</span>
                        </a>
                    </div>
                </div>
                
                <div class="w-full md:w-1/2 relative animate-slide-in-right">
                    <div class="relative z-10">
                        <!-- Main Hero Image with 3D Effect -->
                        <div class="relative group">
                            <div class="absolute inset-0 bg-gradient-to-br from-orange-400 to-pink-400 rounded-full blur-2xl opacity-50 group-hover:opacity-70 transition-opacity duration-500 animate-pulse-slow"></div>
                            <div class="relative aspect-square rounded-full bg-gradient-to-br from-white to-orange-50 shadow-2xl border-8 border-white flex items-center justify-center overflow-hidden transform group-hover:scale-105 transition-transform duration-500">
                                 <img src="<?php 
                                     $heroImage = $settings['hero_image'] ?? 'https://images.unsplash.com/photo-1551024601-bec0273e8a99?q=80&w=1000&auto=format&fit=crop';
                                     echo strpos($heroImage, 'http') === 0 ? $heroImage : 'uploads/' . $heroImage;
                                 ?>" alt="Delicious Donuts" class="w-full h-full object-cover transform group-hover:scale-110 transition-transform duration-700">
                            </div>
                        </div>
                        
                        <!-- Floating Cards with Enhanced Animation -->
                        <div class="absolute -bottom-6 -left-6 bg-white p-4 rounded-2xl shadow-xl flex items-center gap-3 animate-bounce-slow">
                            <div class="w-10 h-10 bg-green-100 rounded-full flex items-center justify-center text-green-600">
                                <i class="fas fa-motorcycle"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Pengiriman</p>
                                <p class="text-sm font-bold text-brand-dark">Cepat & Aman</p>
                            </div>
                        </div>
                        
                        <div class="absolute top-10 -right-6 bg-white p-4 rounded-2xl shadow-xl flex items-center gap-3 animate-bounce-slow delay-700">
                            <div class="w-10 h-10 bg-yellow-100 rounded-full flex items-center justify-center text-yellow-600">
                                <i class="fas fa-star"></i>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Rating</p>
                                <p class="text-sm font-bold text-brand-dark">4.9/5.0</p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Category Filter -->
    <section class="py-8 sticky top-[70px] z-40 bg-gray-50/95 backdrop-blur-sm border-b border-gray-200">
        <div class="container mx-auto px-4">
            <div class="flex overflow-x-auto pb-2 scrollbar-hide gap-3 md:justify-center">
                <button class="category-filter whitespace-nowrap px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 active bg-brand-primary text-white shadow-md" data-category="all">
                    <i class="fas fa-th-large mr-2"></i>Semua Menu
                </button>
                <?php foreach($categories as $category): ?>
                <button class="category-filter whitespace-nowrap px-6 py-2 rounded-full text-sm font-medium transition-all duration-300 bg-white text-gray-600 hover:bg-gray-100 border border-gray-200" 
                        data-category="<?php echo $category['id']; ?>">
                    <?php echo htmlspecialchars($category['name']); ?>
                </button>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Products Section -->
    <section id="products" class="py-16 bg-gray-50">
        <div class="container mx-auto px-4">
            <div class="text-center mb-12">
                <h3 class="text-3xl font-heading font-bold text-brand-dark mb-3">Menu Favorit</h3>
                <p class="text-gray-500">Pilih menu kesukaanmu dan pesan sekarang</p>
            </div>
            
            <div class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-4 gap-6" id="productGrid">
                <?php foreach($products as $product): ?>
                <div class="product-card group bg-white rounded-2xl shadow-soft hover:shadow-xl transition-all duration-300 overflow-hidden border border-gray-100" 
                     data-category="<?php echo $product['category_id']; ?>">
                    
                    <!-- Product Image - Clickable -->
                    <div class="relative aspect-square overflow-hidden bg-gray-100 cursor-pointer view-detail"
                         data-product='<?php echo json_encode($product); ?>'>
                        <?php if($product['image_url']): ?>
                            <img src="<?php 
                                $imageUrl = $product['image_url'];
                                echo strpos($imageUrl, 'http') === 0 ? $imageUrl : 'uploads/' . $imageUrl;
                            ?>" 
                                 alt="<?php echo htmlspecialchars($product['name']); ?>"
                                 class="w-full h-full object-cover group-hover:scale-110 transition-transform duration-500"
                                 onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                            <div class="w-full h-full flex items-center justify-center bg-brand-light" style="display:none;">
                                <i class="fas fa-cookie-bite text-4xl text-brand-secondary/50"></i>
                            </div>
                        <?php else: ?>
                            <div class="w-full h-full flex items-center justify-center bg-brand-light">
                                <i class="fas fa-cookie-bite text-4xl text-brand-secondary/50"></i>
                            </div>
                        <?php endif; ?>
                        
                        <!-- Badges -->
                        <div class="absolute top-3 left-3 flex flex-col gap-2 z-10">
                            <?php if($product['is_preorder']): ?>
                                <span class="bg-yellow-400 text-yellow-900 text-[10px] font-bold px-2 py-1 rounded-lg shadow-sm">
                                    PRE-ORDER
                                </span>
                            <?php elseif(!$product['is_available']): ?>
                                <span class="bg-red-500 text-white text-[10px] font-bold px-2 py-1 rounded-lg shadow-sm">
                                    HABIS
                                </span>
                            <?php else: ?>
                                <span class="bg-green-500 text-white text-[10px] font-bold px-2 py-1 rounded-lg shadow-sm">
                                    READY
                                </span>
                            <?php endif; ?>
                        </div>

                        <!-- Quick Action -->
                        <div class="absolute bottom-3 right-3 transform translate-y-full group-hover:translate-y-0 transition-transform duration-300 z-10">
                            <button class="w-10 h-10 bg-white text-brand-primary rounded-full shadow-lg flex items-center justify-center hover:bg-brand-primary hover:text-white transition-colors">
                                <i class="fas fa-eye"></i>
                            </button>
                        </div>
                    </div>
                    
                    <!-- Product Info -->
                    <div class="p-5">
                        <div class="mb-2 flex items-center justify-between">
                            <span class="text-[10px] uppercase tracking-wider text-gray-400 font-semibold">
                                <?php echo htmlspecialchars($product['category_name'] ?? 'Umum'); ?>
                            </span>
                            
                            <!-- Status Text -->
                            <?php if($product['is_preorder']): ?>
                                <span class="text-[10px] font-bold text-yellow-600 flex items-center gap-1">
                                    <i class="fas fa-clock"></i> Pre-Order
                                </span>
                            <?php elseif(!$product['is_available']): ?>
                                <span class="text-[10px] font-bold text-red-500 flex items-center gap-1">
                                    <i class="fas fa-times-circle"></i> Habis
                                </span>
                            <?php else: ?>
                                <span class="text-[10px] font-bold text-green-600 flex items-center gap-1">
                                    <i class="fas fa-check-circle"></i> Tersedia
                                </span>
                            <?php endif; ?>
                        </div>
                        <!-- Name - Clickable -->
                        <h4 class="font-heading font-bold text-gray-800 mb-2 text-lg leading-tight group-hover:text-brand-primary transition-colors line-clamp-1 cursor-pointer view-detail" 
                            title="<?php echo htmlspecialchars($product['name']); ?>"
                            data-product='<?php echo json_encode($product); ?>'>
                            <?php echo htmlspecialchars($product['name']); ?>
                        </h4>
                        <p class="text-xs text-gray-500 mb-4 line-clamp-2 h-8 leading-relaxed">
                            <?php echo htmlspecialchars($product['description']); ?>
                        </p>
                        
                        <div class="flex items-center justify-between pt-3 border-t border-gray-50">
                            <span class="text-brand-secondary font-bold text-lg">
                                Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                            </span>
                            
                            <?php if($product['is_available']): ?>
                            <button class="add-to-cart w-8 h-8 bg-brand-primary/10 text-brand-primary rounded-full flex items-center justify-center hover:bg-brand-primary hover:text-white transition-all duration-300"
                                    data-id="<?php echo $product['id']; ?>"
                                    data-name="<?php echo htmlspecialchars($product['name']); ?>"
                                    data-price="<?php echo $product['price']; ?>">
                                <i class="fas fa-plus text-sm"></i>
                            </button>
                            <?php else: ?>
                            <button disabled class="w-8 h-8 bg-gray-100 text-gray-400 rounded-full flex items-center justify-center cursor-not-allowed">
                                <i class="fas fa-ban text-sm"></i>
                            </button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Shopping Cart Modal -->
    <div id="cartModal" class="fixed inset-0 z-[60] hidden" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <!-- Backdrop -->
        <div class="fixed inset-0 bg-gray-900/50 backdrop-blur-sm transition-opacity opacity-0" id="cartBackdrop"></div>

        <div class="fixed inset-0 overflow-hidden">
            <div class="absolute inset-0 overflow-hidden">
                <div class="pointer-events-none fixed inset-y-0 right-0 flex max-w-full pl-10">
                    <div class="pointer-events-auto w-screen max-w-md transform transition ease-in-out duration-500 translate-x-full" id="cartPanel">
                        <div class="flex h-full flex-col overflow-y-scroll bg-white shadow-2xl">
                            <div class="flex-1 overflow-y-auto px-4 py-6 sm:px-6">
                                <div class="flex items-start justify-between">
                                    <h2 class="text-lg font-heading font-bold text-gray-900" id="slide-over-title">Keranjang Belanja</h2>
                                    <div class="ml-3 flex h-7 items-center">
                                        <button type="button" id="closeCartModal" class="relative -m-2 p-2 text-gray-400 hover:text-gray-500">
                                            <span class="absolute -inset-0.5"></span>
                                            <span class="sr-only">Close panel</span>
                                            <i class="fas fa-times text-xl"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="mt-8">
                                    <div class="flow-root">
                                        <ul role="list" class="-my-6 divide-y divide-gray-200" id="cartItems">
                                            <!-- Items will be injected here -->
                                        </ul>
                                    </div>
                                </div>
                            </div>

                            <div class="border-t border-gray-200 px-4 py-6 sm:px-6 bg-gray-50">
                                <div class="flex justify-between text-base font-medium text-gray-900 mb-4">
                                    <p>Total Pesanan</p>
                                    <p id="cartTotal" class="text-brand-primary text-xl font-bold">Rp 0</p>
                                </div>
                                <p class="mt-0.5 text-sm text-gray-500 mb-6">Ongkir akan dihitung saat konfirmasi via WhatsApp.</p>
                                <div class="mt-6">
                                    <button id="checkoutBtn" class="flex w-full items-center justify-center rounded-xl border border-transparent bg-green-600 px-6 py-4 text-base font-medium text-white shadow-sm hover:bg-green-700 transition-all duration-300 hover:shadow-lg group">
                                        <i class="fab fa-whatsapp text-xl mr-2 group-hover:scale-110 transition-transform"></i>
                                        Checkout WhatsApp
                                    </button>
                                </div>
                                <div class="mt-6 flex justify-center text-center text-sm text-gray-500">
                                    <p>
                                        atau
                                        <button type="button" class="font-medium text-brand-primary hover:text-brand-secondary" onclick="document.getElementById('closeCartModal').click()">
                                            Lanjut Belanja
                                            <span aria-hidden="true"> &rarr;</span>
                                        </button>
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Product Detail Modal -->
    <div id="productDetailModal" class="fixed inset-0 z-[60] hidden overflow-y-auto" aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex min-h-screen items-center justify-center p-4 text-center sm:p-0">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-gray-900/75 backdrop-blur-sm transition-opacity opacity-0" id="detailBackdrop"></div>

            <div class="relative transform overflow-hidden rounded-2xl bg-white text-left shadow-xl transition-all sm:my-8 sm:w-full sm:max-w-lg opacity-0 scale-95" id="detailPanel">
                <div class="absolute right-0 top-0 hidden pr-4 pt-4 sm:block z-10">
                    <button type="button" id="closeProductDetail" class="rounded-full bg-white/80 text-gray-400 hover:text-gray-500 focus:outline-none w-8 h-8 flex items-center justify-center backdrop-blur-sm">
                        <span class="sr-only">Close</span>
                        <i class="fas fa-times"></i>
                    </button>
                </div>
                
                <div id="productDetailContent">
                    <!-- Content injected via JS -->
                </div>
            </div>
        </div>
    </div>

    <!-- Footer -->
    <footer class="bg-brand-dark text-white pt-16 pb-8">
        <div class="container mx-auto px-4">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-12 mb-12">
                <div>
                    <div class="flex items-center gap-3 mb-6">
                        <div class="w-10 h-10 bg-brand-primary rounded-full flex items-center justify-center text-white">
                            <i class="fas fa-cookie-bite text-xl"></i>
                        </div>
                        <h4 class="text-xl font-heading font-bold"><?php echo $settings['store_name'] ?? 'Donat Gabin'; ?></h4>
                    </div>
                    <p class="text-gray-400 leading-relaxed mb-6">
                        Menyajikan donat kentang dan kue gabin terbaik dengan bahan premium. Dibuat dengan cinta untuk menemani momen spesialmu.
                    </p>
                    <div class="flex gap-4">
                        <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-brand-primary transition-colors">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-brand-primary transition-colors">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="#" class="w-10 h-10 rounded-full bg-white/10 flex items-center justify-center hover:bg-brand-primary transition-colors">
                            <i class="fab fa-tiktok"></i>
                        </a>
                    </div>
                </div>
                
                <div>
                    <h5 class="text-lg font-bold mb-6 border-b border-gray-700 pb-2 inline-block">Informasi</h5>
                    <ul class="space-y-3 text-gray-400">
                        <li><a href="info.php?page=about" class="hover:text-brand-accent transition-colors">Tentang Kami</a></li>
                        <li><a href="info.php?page=order" class="hover:text-brand-accent transition-colors">Cara Pemesanan</a></li>
                        <li><a href="info.php?page=shipping" class="hover:text-brand-accent transition-colors">Info Pengiriman</a></li>
                        <li><a href="info.php?page=faq" class="hover:text-brand-accent transition-colors">FAQ</a></li>
                    </ul>
                </div>
                
                <div>
                    <h5 class="text-lg font-bold mb-6 border-b border-gray-700 pb-2 inline-block">Kontak Kami</h5>
                    <ul class="space-y-4 text-gray-400">
                        <li class="flex items-start gap-3">
                            <i class="fas fa-map-marker-alt mt-1 text-brand-primary"></i>
                            <span><?php echo $settings['store_address'] ?? 'Jl. Contoh No. 123, Kota, Indonesia'; ?></span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i class="fab fa-whatsapp text-brand-primary"></i>
                            <span><?php echo $settings['whatsapp_number'] ?? '08123456789'; ?></span>
                        </li>
                        <li class="flex items-center gap-3">
                            <i class="fas fa-envelope text-brand-primary"></i>
                            <span>info@donatgabin.com</span>
                        </li>
                    </ul>
                </div>
            </div>
            
            <div class="border-t border-gray-800 pt-8 text-center text-gray-500 text-sm">
                <p>&copy; <?php echo date('Y'); ?> <?php echo $settings['store_name'] ?? 'Donat Gabin Smart'; ?>. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <script src="assets/js/app.js?v=<?php echo time(); ?>"></script>
    <script src="assets/js/chatbot.js?v=<?php echo time(); ?>"></script>
    
    <!-- Animation Scripts -->
    <style>
        @keyframes float {
            0% { transform: translateY(0px); }
            50% { transform: translateY(-20px); }
            100% { transform: translateY(0px); }
        }
        .animate-float {
            animation: float 6s ease-in-out infinite;
        }
        .animate-bounce-slow {
            animation: bounce 3s infinite;
        }
    </style>
</body>
</html>