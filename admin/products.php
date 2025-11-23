<?php
// Include security middleware
require_once 'includes/security.php';
require_once '../config/database.php';

$db = new Database();
$pdo = $db->connect();

$message = '';
$messageType = '';

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add' || $action === 'edit') {
        $id = $_POST['id'] ?? null;
        $category_id = $_POST['category_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $price = $_POST['price'];
        $is_available = isset($_POST['is_available']) ? 1 : 0;
        $is_preorder = isset($_POST['is_preorder']) ? 1 : 0;
        $ai_tags = $_POST['ai_tags'] ?? '';
        
        // Handle image (URL or upload)
        $image_url = '';
        
        try {
            if (!empty($_POST['image_url'])) {
                // Use URL image
                $imageUrl = trim($_POST['image_url']);
                
                // Validate URL
                if (filter_var($imageUrl, FILTER_VALIDATE_URL)) {
                    $image_url = $imageUrl;
                } else {
                    throw new Exception('URL gambar tidak valid.');
                }
            } elseif (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
                // Use uploaded file (fallback)
                $uploadDir = '../uploads/';
                
                if (!file_exists($uploadDir)) {
                    mkdir($uploadDir, 0755, true);
                }
                
                // Check if directory is writable
                if (is_writable($uploadDir)) {
                    $allowedTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
                    $fileType = mime_content_type($_FILES['image']['tmp_name']);
                    
                    if (!in_array($fileType, $allowedTypes)) {
                        throw new Exception('Format file tidak didukung. Gunakan JPG, PNG, WEBP, atau GIF.');
                    }

                    if ($_FILES['image']['size'] > 2 * 1024 * 1024) { // 2MB limit
                        throw new Exception('Ukuran file terlalu besar. Maksimal 2MB.');
                    }

                    $fileExtension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
                    $fileName = uniqid() . '.' . $fileExtension;
                    $uploadPath = $uploadDir . $fileName;
                    
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $uploadPath)) {
                        $image_url = $fileName;
                    } else {
                        throw new Exception('Gagal upload file. Gunakan URL gambar saja.');
                    }
                } else {
                    throw new Exception('Folder uploads tidak dapat ditulis. Gunakan URL gambar saja.');
                }
            }
            
            if ($action === 'add') {
                $stmt = $pdo->prepare("
                    INSERT INTO products (category_id, name, description, price, image_url, is_available, is_preorder, ai_tags) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ");
                $stmt->execute([$category_id, $name, $description, $price, $image_url, $is_available, $is_preorder, $ai_tags]);
                $productId = $pdo->lastInsertId();
                
                // Handle Gallery Images
                if (isset($_FILES['gallery_images'])) {
                    $files = $_FILES['gallery_images'];
                    $count = count($files['name']);
                    
                    for ($i = 0; $i < $count; $i++) {
                        if ($files['error'][$i] === 0) {
                            $tmpName = $files['tmp_name'][$i];
                            $fileName = uniqid() . '_' . $files['name'][$i];
                            $uploadPath = '../uploads/' . $fileName;
                            
                            if (move_uploaded_file($tmpName, $uploadPath)) {
                                $stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                                $stmtImg->execute([$productId, $fileName]);
                            }
                        }
                    }
                }

                $message = 'Produk berhasil ditambahkan!';
                $messageType = 'success';
            } else {
                // For edit, only update image if new one is uploaded
                if ($image_url) {
                    $stmt = $pdo->prepare("
                        UPDATE products 
                        SET category_id = ?, name = ?, description = ?, price = ?, image_url = ?, 
                            is_available = ?, is_preorder = ?, ai_tags = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$category_id, $name, $description, $price, $image_url, $is_available, $is_preorder, $ai_tags, $id]);
                } else {
                    $stmt = $pdo->prepare("
                        UPDATE products 
                        SET category_id = ?, name = ?, description = ?, price = ?, 
                            is_available = ?, is_preorder = ?, ai_tags = ?
                        WHERE id = ?
                    ");
                    $stmt->execute([$category_id, $name, $description, $price, $is_available, $is_preorder, $ai_tags, $id]);
                }

                // Handle Gallery Images for Edit
                if (isset($_FILES['gallery_images'])) {
                    $files = $_FILES['gallery_images'];
                    $count = count($files['name']);
                    
                    for ($i = 0; $i < $count; $i++) {
                        if ($files['error'][$i] === 0) {
                            $tmpName = $files['tmp_name'][$i];
                            $fileName = uniqid() . '_' . $files['name'][$i];
                            $uploadPath = '../uploads/' . $fileName;
                            
                            if (move_uploaded_file($tmpName, $uploadPath)) {
                                $stmtImg = $pdo->prepare("INSERT INTO product_images (product_id, image_url) VALUES (?, ?)");
                                $stmtImg->execute([$id, $fileName]);
                            }
                        }
                    }
                }

                $message = 'Produk berhasil diupdate!';
                $messageType = 'success';
            }
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    if ($action === 'delete_image') {
        $imageId = $_POST['image_id'];
        try {
            // Get image filename to delete file
            $stmt = $pdo->prepare("SELECT image_url FROM product_images WHERE id = ?");
            $stmt->execute([$imageId]);
            $image = $stmt->fetch();
            
            if ($image) {
                $filePath = '../uploads/' . $image['image_url'];
                if (file_exists($filePath)) {
                    unlink($filePath);
                }
                
                $stmt = $pdo->prepare("DELETE FROM product_images WHERE id = ?");
                $stmt->execute([$imageId]);
                
                echo json_encode(['success' => true]);
                exit;
            }
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'error' => $e->getMessage()]);
            exit;
        }
    }
    
    if ($action === 'delete') {
        $id = $_POST['id'];
        try {
            $stmt = $pdo->prepare("DELETE FROM products WHERE id = ?");
            $stmt->execute([$id]);
            $message = 'Produk berhasil dihapus!';
            $messageType = 'success';
        } catch (Exception $e) {
            $message = 'Error: ' . $e->getMessage();
            $messageType = 'error';
        }
    }
    
    if ($action === 'generate_description') {
        $productName = $_POST['product_name'] ?? '';
        // Call AI API to generate description
        include 'ai_generator.php';
        $aiGenerator = new AIGenerator();
        $generatedDescription = $aiGenerator->generateProductDescription($productName);
        
        echo json_encode(['description' => $generatedDescription]);
        exit;
    }
}

// Get categories for dropdown
$categories = $pdo->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get filter parameters
$searchQuery = $_GET['search'] ?? '';
$categoryFilter = $_GET['category'] ?? 'all';
$statusFilter = $_GET['status'] ?? 'all';

// Build query with search and filters
$whereClause = "WHERE 1=1";
$params = [];

if (!empty($searchQuery)) {
    $whereClause .= " AND (p.name LIKE ? OR p.description LIKE ?)";
    $params[] = "%$searchQuery%";
    $params[] = "%$searchQuery%";
}

if ($categoryFilter !== 'all') {
    $whereClause .= " AND p.category_id = ?";
    $params[] = $categoryFilter;
}

if ($statusFilter === 'available') {
    $whereClause .= " AND p.is_available = 1";
} elseif ($statusFilter === 'unavailable') {
    $whereClause .= " AND p.is_available = 0";
} elseif ($statusFilter === 'preorder') {
    $whereClause .= " AND p.is_preorder = 1";
}

// Pagination
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 10; // 10 products per page
$offset = ($page - 1) * $limit;

// Get total count for pagination
$totalStmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    $whereClause
");
$totalStmt->execute($params);
$totalProducts = $totalStmt->fetchColumn();
$totalPages = ceil($totalProducts / $limit);

// Get products with pagination and gallery images
$productsStmt = $pdo->prepare("
    SELECT p.*, c.name as category_name,
           GROUP_CONCAT(pi.id) as gallery_ids,
           GROUP_CONCAT(pi.image_url) as gallery_urls
    FROM products p 
    LEFT JOIN categories c ON p.category_id = c.id 
    LEFT JOIN product_images pi ON p.id = pi.product_id
    $whereClause
    GROUP BY p.id
    ORDER BY p.created_at DESC 
    LIMIT $limit OFFSET $offset
");
$productsStmt->execute($params);
$products = $productsStmt->fetchAll();

// Get product for editing if edit action
$editProduct = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $stmt = $pdo->prepare("SELECT * FROM products WHERE id = ?");
    $stmt->execute([$_GET['id']]);
    $editProduct = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - Admin Dashboard</title>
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
                <a href="products.php" class="block px-4 py-2 bg-donat-orange">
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
                    <h2 class="text-2xl font-bold text-gray-800">Kelola Produk</h2>
                    <button id="addProductBtn" class="bg-donat-orange hover:bg-orange-600 text-white px-4 py-2 rounded-lg">
                        <i class="fas fa-plus mr-2"></i> Tambah Produk
                    </button>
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
                
                <!-- Search and Filters -->
                <div class="bg-white rounded-lg shadow p-6 mb-6">
                    <form method="GET" class="flex flex-wrap gap-4 items-end">
                        <!-- Search -->
                        <div class="flex-1 min-w-64">
                            <label class="block text-sm font-medium text-gray-700 mb-2">Pencarian</label>
                            <div class="relative">
                                <input type="text" name="search" value="<?php echo htmlspecialchars($searchQuery); ?>" 
                                       placeholder="Cari nama atau deskripsi produk..."
                                       class="w-full border border-gray-300 rounded-lg pl-10 pr-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none">
                                    <i class="fas fa-search text-gray-400"></i>
                                </div>
                            </div>
                        </div>
                        
                        <!-- Category Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                            <select name="category" class="border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                <option value="all" <?php echo $categoryFilter === 'all' ? 'selected' : ''; ?>>Semua Kategori</option>
                                <?php foreach($categories as $category): ?>
                                <option value="<?php echo $category['id']; ?>" <?php echo $categoryFilter == $category['id'] ? 'selected' : ''; ?>>
                                    <?php echo htmlspecialchars($category['name']); ?>
                                </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <!-- Status Filter -->
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                            <select name="status" class="border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                <option value="all" <?php echo $statusFilter === 'all' ? 'selected' : ''; ?>>Semua Status</option>
                                <option value="available" <?php echo $statusFilter === 'available' ? 'selected' : ''; ?>>Tersedia</option>
                                <option value="unavailable" <?php echo $statusFilter === 'unavailable' ? 'selected' : ''; ?>>Habis</option>
                                <option value="preorder" <?php echo $statusFilter === 'preorder' ? 'selected' : ''; ?>>Pre-Order</option>
                            </select>
                        </div>
                        
                        <!-- Buttons -->
                        <div class="flex space-x-2">
                            <button type="submit" class="bg-blue-500 hover:bg-blue-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-filter mr-2"></i> Filter
                            </button>
                            <a href="products.php" class="bg-gray-500 hover:bg-gray-600 text-white px-4 py-2 rounded-lg">
                                <i class="fas fa-times mr-2"></i> Reset
                            </a>
                        </div>
                    </form>
                </div>
                
                <!-- Products Table -->
                <div class="bg-white rounded-lg shadow overflow-hidden">
                    <div class="p-6 border-b">
                        <h3 class="text-xl font-bold text-gray-800">Daftar Produk</h3>
                    </div>
                    
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Produk</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Kategori</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Harga</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Status</th>
                                    <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                <?php foreach($products as $product): ?>
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex items-center">
                                            <div class="flex-shrink-0 h-12 w-12">
                                                <?php if($product['image_url']): ?>
                                                    <img class="h-12 w-12 rounded-lg object-cover" 
                                                         src="<?php 
                                                             $imageUrl = $product['image_url'];
                                                             echo strpos($imageUrl, 'http') === 0 ? $imageUrl : '../uploads/' . $imageUrl;
                                                         ?>" 
                                                         alt=""
                                                         onerror="this.style.display='none'; this.nextElementSibling.style.display='flex';">
                                                    <div class="h-12 w-12 rounded-lg bg-gray-200 flex items-center justify-center" style="display:none;">
                                                        <i class="fas fa-cookie-bite text-donat-orange"></i>
                                                    </div>
                                                <?php else: ?>
                                                    <div class="h-12 w-12 rounded-lg bg-gray-200 flex items-center justify-center">
                                                        <i class="fas fa-cookie-bite text-donat-orange"></i>
                                                    </div>
                                                <?php endif; ?>
                                            </div>
                                            <div class="ml-4">
                                                <div class="text-sm font-medium text-gray-900"><?php echo htmlspecialchars($product['name']); ?></div>
                                                <div class="text-sm text-gray-500"><?php echo substr(htmlspecialchars($product['description']), 0, 50) . '...'; ?></div>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        <?php echo htmlspecialchars($product['category_name'] ?? 'Tanpa Kategori'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900">
                                        Rp <?php echo number_format($product['price'], 0, ',', '.'); ?>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap">
                                        <div class="flex flex-col space-y-1">
                                            <span class="inline-flex px-2 text-xs font-semibold rounded-full <?php echo $product['is_available'] ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800'; ?>">
                                                <?php echo $product['is_available'] ? 'Tersedia' : 'Habis'; ?>
                                            </span>
                                            <?php if($product['is_preorder']): ?>
                                            <span class="inline-flex px-2 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">
                                                Pre-Order
                                            </span>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium">
                                        <button class="edit-btn text-indigo-600 hover:text-indigo-900 mr-3" 
                                                data-product='<?php echo json_encode($product); ?>'>
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <form method="POST" class="inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?')">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                            <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                                            <button type="submit" class="text-red-600 hover:text-red-900">
                                                <i class="fas fa-trash"></i> Hapus
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <!-- Pagination -->
                    <?php if ($totalPages > 1): ?>
                    <div class="bg-gray-50 px-6 py-3 border-t">
                        <div class="flex items-center justify-between">
                            <div class="text-sm text-gray-500">
                                Menampilkan <?php echo ($page - 1) * $limit + 1; ?> sampai <?php echo min($page * $limit, $totalProducts); ?> dari <?php echo $totalProducts; ?> produk
                            </div>
                            <div class="flex space-x-1">
                                <?php if ($page > 1): ?>
                                    <a href="?page=<?php echo $page - 1; ?>&search=<?php echo urlencode($searchQuery); ?>&category=<?php echo $categoryFilter; ?>&status=<?php echo $statusFilter; ?>"
                                       class="px-3 py-1 text-sm bg-white text-gray-700 hover:bg-gray-100 border rounded">
                                        « Previous
                                    </a>
                                <?php endif; ?>
                                
                                <?php for($i = max(1, $page - 2); $i <= min($totalPages, $page + 2); $i++): ?>
                                    <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($searchQuery); ?>&category=<?php echo $categoryFilter; ?>&status=<?php echo $statusFilter; ?>"
                                       class="px-3 py-1 text-sm <?php echo $i === $page ? 'bg-donat-orange text-white' : 'bg-white text-gray-700 hover:bg-gray-100'; ?> border rounded">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($page < $totalPages): ?>
                                    <a href="?page=<?php echo $page + 1; ?>&search=<?php echo urlencode($searchQuery); ?>&category=<?php echo $categoryFilter; ?>&status=<?php echo $statusFilter; ?>"
                                       class="px-3 py-1 text-sm bg-white text-gray-700 hover:bg-gray-100 border rounded">
                                        Next »
                                    </a>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                    <?php endif; ?>
                </div>
            </main>
        </div>
    </div>

    <!-- Product Modal -->
    <div id="productModal" class="fixed inset-0 bg-black bg-opacity-50 z-50 hidden">
        <div class="flex items-center justify-center min-h-screen p-4">
            <div class="bg-white rounded-lg max-w-2xl w-full max-h-screen overflow-y-auto">
                <div class="p-6">
                    <div class="flex items-center justify-between mb-6">
                        <h3 id="modalTitle" class="text-xl font-bold text-gray-800">Tambah Produk</h3>
                        <button id="closeModal" class="text-gray-500 hover:text-gray-700">
                            <i class="fas fa-times text-xl"></i>
                        </button>
                    </div>
                    
                    <form id="productForm" method="POST" enctype="multipart/form-data">
                        <input type="hidden" id="action" name="action" value="add">
                        <input type="hidden" id="productId" name="id" value="">
                        <input type="hidden" name="csrf_token" value="<?php echo AdminSecurity::getCSRFToken(); ?>">
                        
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                            <!-- Left Column -->
                            <div>
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Nama Produk</label>
                                    <input type="text" id="productName" name="name" required
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                           placeholder="Contoh: Donat Coklat Kentang">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Kategori</label>
                                    <select id="productCategory" name="category_id" required
                                            class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                        <option value="">Pilih Kategori</option>
                                        <?php foreach($categories as $category): ?>
                                        <option value="<?php echo $category['id']; ?>"><?php echo htmlspecialchars($category['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Harga (Rp)</label>
                                    <input type="number" id="productPrice" name="price" required min="0"
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                           placeholder="8000">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Gambar Produk</label>
                                    
                                    <div class="space-y-3">
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">URL Gambar (Recommended)</label>
                                            <input type="text" id="productImageUrl" name="image_url" 
                                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                                   placeholder="https://example.com/donat.jpg">
                                            <p class="text-xs text-gray-500 mt-1">Pakai URL dari internet (lebih mudah dan cepat)</p>
                                        </div>
                                        
                                        <div class="text-center text-gray-500">
                                            <span class="text-xs">-- ATAU --</span>
                                        </div>
                                        
                                        <div>
                                            <label class="block text-xs font-medium text-gray-600 mb-1">Upload File (jika mau upload sendiri)</label>
                                            <input type="file" id="productImage" name="image" accept="image/*"
                                                   class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                            <p class="text-xs text-gray-500 mt-1">Upload foto sendiri. Format: JPG, PNG (maks 2MB)</p>
                                        </div>
                                    </div>
                                    
                                    <div class="mt-3 p-3 bg-blue-50 rounded-lg">
                                        <p class="text-xs text-blue-800">
                                            <i class="fas fa-lightbulb mr-1"></i>
                                            <strong>Tips:</strong> Gunakan URL dari:
                                        </p>
                                        <div class="mt-2 space-y-1 text-xs text-blue-700">
                                            <div>• <a href="https://unsplash.com/s/photos/donut" target="_blank" class="underline">unsplash.com</a> - Free donut photos</div>
                                            <div>• Google Images - Klik kanan → "Copy image address"</div>
                                            <div>• <a href="https://picsum.photos" target="_blank" class="underline">picsum.photos</a> - Random images</div>
                                        </div>
                                    </div>
                                </div>

                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Galeri Foto Tambahan</label>
                                    <input type="file" id="productGallery" name="gallery_images[]" multiple accept="image/*"
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 text-sm focus:outline-none focus:ring-donat-orange focus:border-donat-orange">
                                    <p class="text-xs text-gray-500 mt-1">Bisa pilih banyak foto sekaligus. Format: JPG, PNG (maks 2MB/foto)</p>
                                    
                                    <!-- Gallery Preview Container -->
                                    <div id="galleryPreview" class="mt-3 grid grid-cols-4 gap-2">
                                        <!-- Images will be populated here via JS -->
                                    </div>
                                </div>
                            </div>
                            
                            <!-- Right Column -->
                            <div>
                                <div class="mb-4">
                                    <div class="flex items-center justify-between mb-2">
                                        <label class="block text-sm font-medium text-gray-700">Deskripsi Produk</label>
                                        <button type="button" id="generateDescBtn" 
                                                class="bg-purple-500 hover:bg-purple-600 text-white text-xs px-2 py-1 rounded">
                                            <i class="fas fa-magic mr-1"></i> AI Generate
                                        </button>
                                    </div>
                                    <textarea id="productDescription" name="description" rows="4"
                                              class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                              placeholder="Deskripsi produk yang menarik..."></textarea>
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">AI Tags (untuk rekomendasi)</label>
                                    <input type="text" id="productTags" name="ai_tags"
                                           class="w-full border border-gray-300 rounded-lg px-3 py-2 focus:outline-none focus:ring-donat-orange focus:border-donat-orange"
                                           placeholder="coklat, manis, anak-anak">
                                </div>
                                
                                <div class="mb-4">
                                    <label class="block text-sm font-medium text-gray-700 mb-2">Status</label>
                                    <div class="space-y-2">
                                        <label class="flex items-center">
                                            <input type="checkbox" id="productAvailable" name="is_available" class="mr-2">
                                            <span class="text-sm">Tersedia</span>
                                        </label>
                                        <label class="flex items-center">
                                            <input type="checkbox" id="productPreorder" name="is_preorder" class="mr-2">
                                            <span class="text-sm">Pre-Order</span>
                                        </label>
                                    </div>
                                </div>
                            </div>
                        </div>
                        
                        <div class="flex justify-end space-x-4 mt-6">
                            <button type="button" id="cancelBtn" class="px-6 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">
                                Batal
                            </button>
                            <button type="submit" class="px-6 py-2 bg-donat-orange hover:bg-orange-600 text-white rounded-lg">
                                <i class="fas fa-save mr-2"></i> Simpan
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script src="js/products.js"></script>
</body>
</html>