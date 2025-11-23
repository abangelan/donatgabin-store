<?php
// Include security middleware
require_once 'includes/security.php';
require_once '../config/database.php';

$db = new Database();
$pdo = $db->connect();

// Get statistics
$totalProducts = $pdo->query("SELECT COUNT(*) as count FROM products")->fetch()['count'];
$totalCategories = $pdo->query("SELECT COUNT(*) as count FROM categories")->fetch()['count'];
$totalOrders = $pdo->query("SELECT COUNT(*) as count FROM orders")->fetch()['count'];
$totalRevenue = $pdo->query("SELECT COALESCE(SUM(total_amount), 0) as total FROM orders WHERE status = 'completed'")->fetch()['total'];

// Get recent products
$recentProducts = $pdo->query("
    SELECT p.*, c.name as category_name 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    ORDER BY p.created_at DESC 
    LIMIT 5
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Donat Gabin Smart</title>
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
                <a href="index.php" class="block px-4 py-2 bg-donat-orange">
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
                <a href="settings.php" class="block px-4 py-2 hover:bg-orange-600">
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
                    <h2 class="text-2xl font-bold text-gray-800">Dashboard</h2>
                    <div class="flex items-center space-x-4">
                        <span class="text-gray-600">Selamat datang, Admin!</span>
                        <i class="fas fa-user-circle text-2xl text-gray-600"></i>
                    </div>
                </div>
            </header>
            
            <!-- Dashboard Content -->
            <main class="p-6">
                <!-- Statistics Cards -->
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-6 mb-8">
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-blue-100 text-blue-600">
                                <i class="fas fa-cookie text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Total Produk</h3>
                                <p class="text-3xl font-bold text-gray-900"><?php echo $totalProducts; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-green-100 text-green-600">
                                <i class="fas fa-tags text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Kategori</h3>
                                <p class="text-3xl font-bold text-gray-900"><?php echo $totalCategories; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-yellow-100 text-yellow-600">
                                <i class="fas fa-shopping-bag text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Total Pesanan</h3>
                                <p class="text-3xl font-bold text-gray-900"><?php echo $totalOrders; ?></p>
                            </div>
                        </div>
                    </div>
                    
                    <div class="bg-white rounded-lg shadow p-6">
                        <div class="flex items-center">
                            <div class="p-3 rounded-full bg-purple-100 text-purple-600">
                                <i class="fas fa-money-bill-wave text-2xl"></i>
                            </div>
                            <div class="ml-4">
                                <h3 class="text-lg font-semibold text-gray-700">Total Pendapatan</h3>
                                <p class="text-2xl font-bold text-gray-900">Rp <?php echo number_format($totalRevenue, 0, ',', '.'); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Quick Actions -->
                <div class="bg-white rounded-lg shadow mb-8">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Aksi Cepat</h3>
                    </div>
                    <div class="p-6">
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <a href="products.php?action=add" class="bg-donat-orange hover:bg-orange-600 text-white p-4 rounded-lg text-center transition-all">
                                <i class="fas fa-plus text-2xl mb-2"></i>
                                <p class="font-semibold">Tambah Produk Baru</p>
                            </a>
                            <a href="categories.php?action=add" class="bg-blue-500 hover:bg-blue-600 text-white p-4 rounded-lg text-center transition-all">
                                <i class="fas fa-tag text-2xl mb-2"></i>
                                <p class="font-semibold">Tambah Kategori</p>
                            </a>
                            <a href="settings.php" class="bg-green-500 hover:bg-green-600 text-white p-4 rounded-lg text-center transition-all">
                                <i class="fas fa-cog text-2xl mb-2"></i>
                                <p class="font-semibold">Pengaturan Toko</p>
                            </a>
                        </div>
                    </div>
                </div>
                
                <!-- Recent Products -->
                <div class="bg-white rounded-lg shadow">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Produk Terbaru</h3>
                    </div>
                    <div class="p-6">
                        <?php if (empty($recentProducts)): ?>
                            <p class="text-gray-500 text-center py-4">Belum ada produk</p>
                        <?php else: ?>
                            <div class="space-y-4">
                                <?php foreach($recentProducts as $product): ?>
                                <div class="flex items-center justify-between p-4 border rounded-lg">
                                    <div class="flex items-center">
                                        <div class="w-12 h-12 bg-gray-200 rounded-lg flex items-center justify-center">
                                            <?php if($product['image_url']): ?>
                                                <img src="../uploads/<?php echo $product['image_url']; ?>" 
                                                     alt="<?php echo htmlspecialchars($product['name']); ?>"
                                                     class="w-full h-full object-cover rounded-lg">
                                            <?php else: ?>
                                                <i class="fas fa-cookie-bite text-donat-orange"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="ml-4">
                                            <h4 class="font-semibold"><?php echo htmlspecialchars($product['name']); ?></h4>
                                            <p class="text-gray-600 text-sm"><?php echo htmlspecialchars($product['category_name']); ?></p>
                                        </div>
                                    </div>
                                    <div class="text-right">
                                        <p class="font-bold text-donat-orange">Rp <?php echo number_format($product['price'], 0, ',', '.'); ?></p>
                                        <p class="text-sm <?php echo $product['is_available'] ? 'text-green-600' : 'text-red-600'; ?>">
                                            <?php echo $product['is_available'] ? 'Tersedia' : 'Habis'; ?>
                                        </p>
                                    </div>
                                </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </main>
        </div>
    </div>
</body>
</html>